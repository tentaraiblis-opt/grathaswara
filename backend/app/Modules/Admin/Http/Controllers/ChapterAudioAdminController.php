<?php

namespace App\Modules\Admin\Http\Controllers;

use App\Enums\AudioStatus;
use App\Http\Controllers\Controller;
use App\Modules\Audio\Jobs\ProcessChapterAudio;
use App\Modules\Audio\Rules\ValidAudioUpload;
use App\Modules\Audio\Services\AudioStorage;
use App\Modules\Catalog\Models\Chapter;
use App\Modules\Catalog\Models\ChapterAudio;
use App\Modules\System\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ChapterAudioAdminController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', ChapterAudio::class);

        $filters = $request->validate([
            'status' => ['nullable', Rule::in(AudioStatus::values())],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $audio = ChapterAudio::query()
            ->with('chapter:id,book_id,chapter_number,title,status', 'chapter.book:id,title')
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->whereHas(
                'chapter',
                fn ($c) => $c->where('title', 'like', "%{$term}%")
            ))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Admin/Audio/Index', [
            'audio' => $audio,
            'filters' => $filters,
            'chaptersWithoutAudio' => Chapter::query()
                ->whereDoesntHave('audio')
                ->with('book:id,title')
                ->orderBy('book_id')
                ->limit(20)
                ->get(['id', 'book_id', 'chapter_number', 'title']),
        ]);
    }

    public function store(Request $request, Chapter $chapter, AudioStorage $storage)
    {
        $this->authorize('create', ChapterAudio::class);

        $request->validate([
            'audio' => ['required', 'file', new ValidAudioUpload],
            'source_type' => ['nullable', Rule::in(['human_narration', 'generated_tts'])],
            'tts_provider' => ['nullable', 'string', 'max:60'],
            'voice_id' => ['nullable', 'string', 'max:80'],
            'language' => ['nullable', 'string', 'max:8'],
            'model_version' => ['nullable', 'string', 'max:60'],
        ]);

        $audio = $storage->store($chapter, $request->file('audio'), [
            'source_type' => $request->input('source_type', 'human_narration'),
            'tts_provider' => $request->input('tts_provider'),
            'voice_id' => $request->input('voice_id'),
            'language' => $request->input('language'),
            'model_version' => $request->input('model_version'),
        ]);

        AuditLogger::log('audio.uploaded', $audio, [
            'chapter_id' => $chapter->id,
            'source_type' => $audio->source_type->value,
            'file_size' => $audio->file_size,
        ]);

        return back()->with('success', 'Audio diunggah. Status diproses di queue.');
    }

    public function retry(ChapterAudio $audio)
    {
        $this->authorize('retry', $audio);

        $audio->update(['status' => AudioStatus::Processing, 'error_message' => null]);
        ProcessChapterAudio::dispatch($audio->id);

        AuditLogger::log('audio.retry', $audio);

        return back()->with('success', 'Audio dikirim ulang ke queue.');
    }

    public function archive(ChapterAudio $audio, AudioStorage $storage)
    {
        $this->authorize('update', $audio);

        $storage->archive($audio);
        AuditLogger::log('audio.archived', $audio);

        return back()->with('success', 'Audio diarsipkan.');
    }

    public function destroy(ChapterAudio $audio, AudioStorage $storage)
    {
        $this->authorize('delete', $audio);

        $storage->deleteFile($audio);
        $audio->delete();

        AuditLogger::log('audio.deleted', $audio);

        return back()->with('success', 'Audio dihapus.');
    }
}
