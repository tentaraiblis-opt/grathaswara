<?php

namespace App\Modules\Catalog\Http\Controllers;

use App\Enums\ContentStatus;
use App\Modules\Catalog\Http\Resources\BookDetailResource;
use App\Modules\Catalog\Http\Resources\BookResource;
use App\Modules\Catalog\Models\Book;
use App\Modules\Library\Models\UserLibrary;
use App\Modules\Progress\Models\UserProgress;
use App\Modules\System\Services\AnalyticsLogger;
use App\Support\ApiResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BookController
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'genre' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['completed', 'ongoing'])],
            'format' => ['nullable', Rule::in(['text', 'audio', 'both'])],
            'sort' => ['nullable', Rule::in(['popular', 'latest', 'title'])],
            'q' => ['nullable', 'string', 'min:2', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $query = $this->catalogQuery()
            ->when($filters['genre'] ?? null, fn (Builder $q, $genre) => $q->whereHas(
                'genres', fn (Builder $g) => $g->where('genres.slug', $genre)
            ))
            ->when($filters['status'] ?? null, fn (Builder $q, $status) => $q->where(
                'is_completed', $status === 'completed'
            ))
            ->when($filters['q'] ?? null, fn (Builder $q, $term) => $q->where(
                fn (Builder $w) => $w->where('title', 'like', "%{$term}%")
                    ->orWhereHas('author', fn (Builder $a) => $a->where('name', 'like', "%{$term}%"))
            ));

        match ($filters['format'] ?? null) {
            'audio' => $query->whereHas('chapters', fn (Builder $q) => $q
                ->where('status', ContentStatus::Published->value)
                ->whereHas('audio', fn (Builder $a) => $a->where('status', 'ready'))),
            'text' => $query->whereHas('chapters', fn (Builder $q) => $q
                ->where('status', ContentStatus::Published->value)
                ->whereNotNull('content_html')),
            'both' => $query
                ->whereHas('chapters', fn (Builder $q) => $q
                    ->where('status', ContentStatus::Published->value)
                    ->whereNotNull('content_html'))
                ->whereHas('chapters', fn (Builder $q) => $q
                    ->where('status', ContentStatus::Published->value)
                    ->whereHas('audio', fn (Builder $a) => $a->where('status', 'ready'))),
            default => null,
        };

        match ($filters['sort'] ?? 'popular') {
            'latest' => $query->orderByDesc('published_at'),
            'title' => $query->orderBy('title'),
            default => $query->orderByDesc('popularity')->orderByDesc('published_at'),
        };

        $books = $query->paginate($filters['per_page'] ?? 20)->withQueryString();

        return ApiResponse::paginated(BookResource::collection($books));
    }

    public function show(Request $request, string $slug, AnalyticsLogger $analytics): JsonResponse
    {
        $book = Book::query()
            ->where('slug', $slug)
            ->with([
                'author',
                'genres',
                'chapters' => fn ($q) => $q->published()->with('audio'),
            ])
            ->first();

        if (! $book || ($book->status !== ContentStatus::Published && ! ($request->user()?->canAccessAdmin()))) {
            return ApiResponse::error('Buku tidak ditemukan.', 'NOT_FOUND', 404);
        }

        $user = $request->user();

        if ($user) {
            $book->user_library = UserLibrary::query()
                ->where('user_id', $user->id)->where('book_id', $book->id)->first();
            $book->user_progress = UserProgress::query()
                ->where('user_id', $user->id)->where('book_id', $book->id)
                ->with('chapter')->get();
            $this->markCompletedChapters($book);
        }

        $book->similarBooks = Book::query()
            ->published()
            ->whereKeyNot($book->id)
            ->whereHas('genres', fn (Builder $q) => $q->whereIn('genres.id', $book->genres->pluck('id')))
            ->with(['author', 'genres', 'chapters' => fn ($q) => $q->published()->with('audio')])
            ->limit(6)
            ->get();

        $analytics->record('book_open', $user, $book);

        // Popularity is a cheap counter, sufficient for "urutkan populer".
        Book::query()->whereKey($book->id)->increment('popularity');

        return ApiResponse::ok(new BookDetailResource($book));
    }

    public function catalogQuery(): Builder
    {
        return Book::query()
            ->published()
            ->with([
                'author',
                'genres',
                'chapters' => fn ($q) => $q->published()->select('id', 'book_id', 'title', 'chapter_number', 'is_free', 'word_count', 'status', 'content_html')->with('audio'),
            ]);
    }

    /**
     * A chapter counts as completed when its read progress reached 100% or its
     * audio position reached the end.
     */
    private function markCompletedChapters(Book $book): void
    {
        if (! $book->relationLoaded('chapters') || ! $book->user_progress) {
            return;
        }

        $completed = collect($book->user_progress)
            ->filter(fn (UserProgress $p) => (float) $p->progress_percent >= 99)
            ->pluck('chapter_id')
            ->all();

        $book->user_progress = collect($book->user_progress)->map(fn (UserProgress $p) => [
            'mode' => $p->mode->value,
            'chapter_id' => $p->chapter_id,
            'position_value' => $p->position_value,
            'progress_percent' => (float) $p->progress_percent,
            'chapter' => $p->chapter?->only(['id', 'chapter_number', 'title']),
            'updated_at' => $p->updated_at?->toIso8601String(),
        ]);

        foreach ($book->chapters as $chapter) {
            $chapter->is_completed = in_array($chapter->id, $completed, true);
        }
    }
}
