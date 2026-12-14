<?php

namespace App\Modules\Admin\Http\Controllers;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Modules\Admin\Http\Requests\ChapterRequest;
use App\Modules\Catalog\Models\Book;
use App\Modules\Catalog\Models\Chapter;
use App\Modules\System\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ChapterAdminController extends Controller
{
    public function index(Book $book): Response
    {
        $this->authorize('viewAny', Chapter::class);

        return Inertia::render('Admin/Chapters/Index', [
            'book' => $book->only(['id', 'title', 'slug', 'status']),
            'chapters' => $book->chapters()
                ->with('audio:id,chapter_id,status,duration_seconds,source_type,error_message')
                ->orderBy('chapter_number')
                ->get(['id', 'book_id', 'chapter_number', 'title', 'status', 'is_free', 'word_count', 'published_at', 'updated_at']),
        ]);
    }

    public function create(Book $book): Response
    {
        $this->authorize('create', Chapter::class);

        return Inertia::render('Admin/Chapters/Form', [
            'book' => $book->only(['id', 'title']),
            'chapter' => null,
            'nextNumber' => (int) $book->chapters()->max('chapter_number') + 1,
        ]);
    }

    public function store(ChapterRequest $request, Book $book)
    {
        $this->authorize('create', Chapter::class);
        $data = $request->validated();

        $chapter = $book->chapters()->create([
            'chapter_number' => $data['chapter_number'] ?? ((int) $book->chapters()->max('chapter_number') + 1),
            'title' => $data['title'],
            'content_html' => $data['content_html'] ?? null,
            'status' => ContentStatus::Draft,
            'is_free' => (bool) ($data['is_free'] ?? true),
        ]);

        AuditLogger::log('chapter.created', $chapter, ['book_id' => $book->id, 'chapter_number' => $chapter->chapter_number]);

        return redirect()->route('admin.chapters.edit', $chapter)
            ->with('success', 'Bab dibuat. Unggah audio atau terbitkan.');
    }

    public function edit(Chapter $chapter): Response
    {
        $this->authorize('update', $chapter);

        return Inertia::render('Admin/Chapters/Form', [
            'book' => $chapter->book->only(['id', 'title']),
            'chapter' => $chapter->only([
                'id', 'book_id', 'chapter_number', 'title', 'content_html', 'status', 'is_free', 'word_count', 'published_at',
            ]) + ['audio' => $chapter->audio],
            'nextNumber' => $chapter->chapter_number,
        ]);
    }

    public function update(ChapterRequest $request, Chapter $chapter)
    {
        $this->authorize('update', $chapter);
        $data = $request->validated();

        $chapter->fill([
            'title' => $data['title'],
            'chapter_number' => $data['chapter_number'] ?? $chapter->chapter_number,
            'content_html' => $data['content_html'] ?? null,
            'is_free' => (bool) ($data['is_free'] ?? $chapter->is_free),
        ])->save();

        AuditLogger::log('chapter.updated', $chapter, ['chapter_number' => $chapter->chapter_number]);

        return back()->with('success', 'Bab disimpan.');
    }

    public function destroy(Chapter $chapter)
    {
        $this->authorize('delete', $chapter);

        $bookId = $chapter->book_id;
        $chapter->delete();

        AuditLogger::log('chapter.deleted', $chapter, ['book_id' => $bookId]);

        return redirect()->route('admin.chapters.index', $bookId)->with('success', 'Bab dihapus.');
    }

    /**
     * Persist a new chapter order. Numbers are shifted through a temporary
     * negative range first so the (book_id, chapter_number) unique index never
     * collides mid-transaction.
     */
    public function reorder(Request $request, Book $book)
    {
        $this->authorize('update', $book);

        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:chapters,id'],
        ]);

        DB::transaction(function () use ($book, $data) {
            $chapters = $book->chapters()->whereIn('id', $data['ids'])->get()->keyBy('id');

            foreach ($data['ids'] as $index => $id) {
                if ($chapters->has($id)) {
                    $chapters[$id]->update(['chapter_number' => -1 * ($index + 1)]);
                }
            }

            foreach ($data['ids'] as $index => $id) {
                if ($chapters->has($id)) {
                    $chapters[$id]->update(['chapter_number' => $index + 1]);
                }
            }
        });

        AuditLogger::log('chapters.reordered', $book, ['ids' => implode(',', $data['ids'])]);

        return back()->with('success', 'Urutan bab diperbarui.');
    }
}
