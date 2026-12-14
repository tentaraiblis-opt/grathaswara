<?php

namespace App\Modules\Catalog\Http\Controllers;

use App\Enums\ContentStatus;
use App\Modules\Audio\Services\AudioStorage;
use App\Modules\Catalog\Http\Resources\ChapterResource;
use App\Modules\Catalog\Http\Resources\ChapterSummaryResource;
use App\Modules\Catalog\Models\Book;
use App\Modules\Catalog\Models\Chapter;
use App\Modules\Commerce\Services\EntitlementService;
use App\Modules\Progress\Models\UserProgress;
use App\Modules\System\Services\AnalyticsLogger;
use App\Support\ApiResponse;
use App\Support\MediaUrl;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChapterController
{
    public function __construct(private EntitlementService $entitlements) {}

    public function index(Request $request, Book $book): JsonResponse
    {
        $isAdmin = (bool) $request->user()?->canAccessAdmin();

        if ($book->status !== ContentStatus::Published && ! $isAdmin) {
            return ApiResponse::error('Buku tidak ditemukan.', 'NOT_FOUND', 404);
        }

        $chapters = $book->chapters()
            ->when(! $isAdmin, fn ($q) => $q->published())
            ->with('audio')
            ->orderBy('chapter_number')
            ->get();

        $progressByChapter = [];

        if ($user = $request->user()) {
            $progressByChapter = UserProgress::query()
                ->where('user_id', $user->id)
                ->where('book_id', $book->id)
                ->where('progress_percent', '>=', 99)
                ->pluck('chapter_id')
                ->flip()
                ->all();
        }

        $chapters->each(function (Chapter $chapter) use ($progressByChapter, $request) {
            $chapter->is_completed = isset($progressByChapter[$chapter->id]);
            $chapter->can_access = $this->entitlements->canAccessChapter($request->user(), $chapter) || $chapter->is_free;
        });

        return ApiResponse::ok(ChapterSummaryResource::collection($chapters), null, [
            'book' => ['id' => $book->id, 'title' => $book->title, 'slug' => $book->slug],
        ]);
    }

    public function show(Request $request, Chapter $chapter, AnalyticsLogger $analytics): JsonResponse
    {
        // Access first, content later. Never the other way around.
        if (! $this->entitlements->canAccessChapter($request->user(), $chapter)) {
            return ApiResponse::error('Bab ini terkunci. Selesaikan akses untuk membacanya.', 'CHAPTER_LOCKED', 403);
        }

        $chapter->load(['book', 'audio']);
        $chapter->previousChapter = $chapter->previousPublishedChapter();
        $chapter->nextChapter = $chapter->nextPublishedChapter();
        $chapter->bookChapterCount = $chapter->book->publishedChapters()->count();

        if ($user = $request->user()) {
            $read = UserProgress::query()
                ->where('user_id', $user->id)
                ->where('book_id', $chapter->book_id)
                ->where('chapter_id', $chapter->id)
                ->where('mode', 'read')
                ->value('position_value');
            $chapter->readPosition = $read;

            $chapter->load(['bookmarks' => fn ($q) => $q->where('user_id', $user->id)]);
        }

        $analytics->record('chapter_open', $request->user(), $chapter->book, $chapter);

        return ApiResponse::ok(new ChapterResource($chapter));
    }

    /**
     * Ask for a short-lived signed URL. Checks publication, access and audio
     * readiness before anything is handed out.
     */
    public function audioAccess(Request $request, Chapter $chapter, AnalyticsLogger $analytics): JsonResponse
    {
        if (! $this->entitlements->canAccessChapter($request->user(), $chapter)) {
            return ApiResponse::error('Audio bab ini terkunci.', 'CHAPTER_LOCKED', 403);
        }

        $audio = $chapter->audios()->ready()->latest('id')->first();

        if (! $audio) {
            return ApiResponse::error('Audio untuk bab ini belum tersedia.', 'AUDIO_NOT_READY', 409);
        }

        $url = app(AudioStorage::class)->signedStreamUrl($audio);
        $ttl = (int) config('media.audio_url_ttl_minutes', 10);

        $analytics->record('audio_started', $request->user(), $chapter->book, $chapter, [
            'mode' => 'listen',
        ]);

        return ApiResponse::ok([
            'url' => $url,
            'expires_at' => now()->addMinutes($ttl)->toIso8601String(),
            'expires_in_seconds' => $ttl * 60,
            'mime_type' => $audio->mime_type,
            'duration_seconds' => $audio->duration_seconds,
            'bitrate' => $audio->bitrate,
            'source_type' => $audio->source_type->value,
            'chapter' => [
                'id' => $chapter->id,
                'title' => $chapter->title,
                'chapter_number' => $chapter->chapter_number,
                'book_title' => $chapter->book->title,
                'cover_url' => MediaUrl::public($chapter->book->cover_path),
            ],
        ]);
    }
}
