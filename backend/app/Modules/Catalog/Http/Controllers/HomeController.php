<?php

namespace App\Modules\Catalog\Http\Controllers;

use App\Modules\Catalog\Http\Resources\BookResource;
use App\Modules\Catalog\Http\Resources\GenreResource;
use App\Modules\Catalog\Models\Book;
use App\Modules\Catalog\Models\Genre;
use App\Modules\Progress\Http\Resources\ProgressResource;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class HomeController
{
    public function __invoke(Request $request): JsonResponse
    {
        // Cache plain arrays, never Eloquent models or resource collections: a
        // serialized collection comes back from Redis without usable data.
        $catalog = Cache::remember('catalog:home', now()->addMinutes(5), function () {
            return [
                'featured' => BookResource::collection($this->baseQuery()
                    ->orderByDesc('popularity')->limit(6)->get())->resolve(),
                'newest' => BookResource::collection($this->baseQuery()
                    ->orderByDesc('published_at')->limit(10)->get())->resolve(),
                'popular' => BookResource::collection($this->baseQuery()
                    ->orderByDesc('popularity')->limit(10)->get())->resolve(),
                'genres' => GenreResource::collection(
                    Genre::query()
                        ->withCount(['books' => fn ($q) => $q->published()])
                        ->orderByDesc('books_count')
                        ->limit(10)->get()
                )->resolve(),
            ];
        });

        $continue = [];

        if ($user = $request->user()) {
            $continue = ProgressResource::collection(
                $user->progress()
                    ->with(['book', 'chapter'])
                    ->whereHas('book', fn ($q) => $q->published())
                    ->latest('updated_at')
                    ->limit(6)
                    ->get()
            );
        }

        return ApiResponse::ok(array_merge($catalog, [
            'continue' => $continue,
        ]));
    }

    private function baseQuery()
    {
        return Book::query()
            ->published()
            ->with(['author', 'genres', 'chapters' => fn ($q) => $q->published()->with('audio')]);
    }
}
