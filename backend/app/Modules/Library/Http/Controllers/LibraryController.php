<?php

namespace App\Modules\Library\Http\Controllers;

use App\Enums\LibraryStatus;
use App\Modules\Catalog\Models\Book;
use App\Modules\Library\Http\Requests\StoreLibraryRequest;
use App\Modules\Library\Http\Resources\LibraryEntryResource;
use App\Modules\Library\Models\UserLibrary;
use App\Modules\Progress\Models\UserProgress;
use App\Modules\System\Services\AnalyticsLogger;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LibraryController
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(['all', 'favorites', 'reading', 'listening', 'finished'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $status = $filters['status'] ?? 'all';
        $user = $request->user();

        $query = UserLibrary::query()
            ->where('user_id', $user->id)
            ->with(['book.author', 'book.genres', 'book.chapters' => fn ($q) => $q->published()->with('audio')])
            ->latest('last_opened_at')
            ->latest('updated_at');

        match ($status) {
            'favorites' => $query->where('is_favorite', true),
            'reading' => $query->where('library_status', LibraryStatus::Reading->value),
            'listening' => $query->where('library_status', LibraryStatus::Listening->value),
            'finished' => $query->where('library_status', LibraryStatus::Finished->value),
            default => null,
        };

        $entries = $query->paginate($filters['per_page'] ?? 20)->withQueryString();

        $progress = UserProgress::query()
            ->where('user_id', $user->id)
            ->whereIn('book_id', $entries->pluck('book_id'))
            ->get()
            ->groupBy('book_id');

        $entries->getCollection()->each(function (UserLibrary $entry) use ($progress) {
            $entry->progress = collect($progress->get($entry->book_id, []))
                ->map(fn (UserProgress $p) => [
                    'mode' => $p->mode->value,
                    'chapter_id' => $p->chapter_id,
                    'position_value' => $p->position_value,
                    'progress_percent' => (float) $p->progress_percent,
                    'updated_at' => $p->updated_at?->toIso8601String(),
                ])->values();
        });

        return ApiResponse::paginated(LibraryEntryResource::collection($entries), null, [
            'filter' => $status,
            'counts' => $this->counts($user->id),
        ]);
    }

    public function store(StoreLibraryRequest $request, AnalyticsLogger $analytics): JsonResponse
    {
        $data = $request->validated();
        $book = Book::query()->findOrFail($data['book_id']);

        $entry = UserLibrary::query()->updateOrCreate(
            ['user_id' => $request->user()->id, 'book_id' => $book->id],
            array_filter([
                'library_status' => $data['library_status'] ?? null,
                'is_favorite' => $data['is_favorite'] ?? null,
            ], fn ($value) => $value !== null) + ['last_opened_at' => now()],
        );

        $analytics->record('book_saved', $request->user(), $book, null, [
            'is_favorite' => (bool) $entry->is_favorite,
        ]);

        return ApiResponse::ok(
            new LibraryEntryResource($entry->load('book.author', 'book.genres')),
            'Buku disimpan ke perpustakaan.'
        );
    }

    public function destroy(Request $request, Book $book): JsonResponse
    {
        UserLibrary::query()
            ->where('user_id', $request->user()->id)
            ->where('book_id', $book->id)
            ->delete();

        return ApiResponse::ok(null, 'Buku dihapus dari perpustakaan.');
    }

    /** @return array<string, int> */
    private function counts(int $userId): array
    {
        $base = UserLibrary::query()->where('user_id', $userId);

        return [
            'all' => (clone $base)->count(),
            'favorites' => (clone $base)->where('is_favorite', true)->count(),
            'reading' => (clone $base)->where('library_status', LibraryStatus::Reading->value)->count(),
            'listening' => (clone $base)->where('library_status', LibraryStatus::Listening->value)->count(),
            'finished' => (clone $base)->where('library_status', LibraryStatus::Finished->value)->count(),
        ];
    }
}
