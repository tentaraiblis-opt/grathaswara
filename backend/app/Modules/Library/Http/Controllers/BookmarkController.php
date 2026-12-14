<?php

namespace App\Modules\Library\Http\Controllers;

use App\Modules\Catalog\Models\Chapter;
use App\Modules\Commerce\Services\EntitlementService;
use App\Modules\Library\Http\Requests\StoreBookmarkRequest;
use App\Modules\Library\Http\Resources\BookmarkResource;
use App\Modules\Library\Models\Bookmark;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookmarkController
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'chapter_id' => ['nullable', 'integer'],
            'book_id' => ['nullable', 'integer'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $bookmarks = Bookmark::query()
            ->where('user_id', $request->user()->id)
            ->when($filters['chapter_id'] ?? null, fn ($q, $chapterId) => $q->where('chapter_id', $chapterId))
            ->when($filters['book_id'] ?? null, fn ($q, $bookId) => $q->whereHas(
                'chapter', fn ($c) => $c->where('book_id', $bookId)
            ))
            ->with('chapter.book')
            ->latest()
            ->paginate($filters['per_page'] ?? 50);

        return ApiResponse::paginated(BookmarkResource::collection($bookmarks));
    }

    public function store(StoreBookmarkRequest $request): JsonResponse
    {
        $data = $request->validated();
        $chapter = Chapter::query()->with('book')->findOrFail($data['chapter_id']);

        // No access, no bookmark.
        if (! app(EntitlementService::class)
            ->canAccessChapter($request->user(), $chapter)) {
            return ApiResponse::error('Bab ini terkunci.', 'CHAPTER_LOCKED', 403);
        }

        $bookmark = Bookmark::query()->firstOrCreate(
            [
                'user_id' => $request->user()->id,
                'chapter_id' => $chapter->id,
                'position_value' => $data['position_value'],
            ],
            ['note' => $data['note'] ?? null],
        );

        return ApiResponse::created(
            new BookmarkResource($bookmark->load('chapter.book')),
            'Bookmark disimpan.'
        );
    }

    public function destroy(Request $request, Bookmark $bookmark): JsonResponse
    {
        abort_unless($bookmark->user_id === $request->user()->id, 403);

        $bookmark->delete();

        return ApiResponse::ok(null, 'Bookmark dihapus.');
    }
}
