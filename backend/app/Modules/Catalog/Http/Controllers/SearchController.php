<?php

namespace App\Modules\Catalog\Http\Controllers;

use App\Modules\Catalog\Http\Resources\AuthorResource;
use App\Modules\Catalog\Http\Resources\BookResource;
use App\Modules\Catalog\Models\Author;
use App\Modules\Catalog\Models\Book;
use App\Modules\System\Services\AnalyticsLogger;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchController
{
    public function __invoke(Request $request, AnalyticsLogger $analytics): JsonResponse
    {
        $data = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:100'],
            'type' => ['nullable', 'in:all,books,authors'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $term = trim($data['q']);
        $type = $data['type'] ?? 'all';
        $perPage = $data['per_page'] ?? 20;

        $books = $type === 'authors' ? null : Book::query()
            ->published()
            ->where(function ($query) use ($term) {
                $query->where('title', 'like', "%{$term}%")
                    ->orWhere('synopsis', 'like', "%{$term}%")
                    ->orWhereHas('author', fn ($q) => $q->where('name', 'like', "%{$term}%"))
                    ->orWhereHas('genres', fn ($q) => $q->where('name', 'like', "%{$term}%"));
            })
            ->with(['author', 'genres', 'chapters' => fn ($q) => $q->published()->with('audio')])
            ->orderByDesc('popularity')
            ->paginate($perPage, ['*'], 'page');

        $authors = $type === 'books' ? null : Author::query()
            ->where('name', 'like', "%{$term}%")
            ->withCount(['books' => fn ($q) => $q->published()])
            ->orderBy('name')
            ->limit(10)
            ->get();

        $analytics->record('search_performed', $request->user(), null, null, [
            'result_count' => $books?->total() ?? 0,
        ]);

        return ApiResponse::ok([
            'books' => $books ? BookResource::collection($books->getCollection()) : [],
            'authors' => $authors ? AuthorResource::collection($authors) : [],
        ], null, [
            'query' => $term,
            'pagination' => $books ? [
                'current_page' => $books->currentPage(),
                'per_page' => $books->perPage(),
                'total' => $books->total(),
                'last_page' => $books->lastPage(),
            ] : null,
        ]);
    }
}
