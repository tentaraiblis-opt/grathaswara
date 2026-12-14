<?php

namespace App\Modules\Catalog\Http\Controllers;

use App\Modules\Catalog\Http\Resources\GenreResource;
use App\Modules\Catalog\Models\Genre;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class GenreController
{
    public function index(): JsonResponse
    {
        $genres = Cache::remember('catalog:genres', now()->addMinutes(10), function () {
            return Genre::query()
                ->withCount(['books' => fn ($q) => $q->published()])
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get();
        });

        return ApiResponse::ok(GenreResource::collection($genres));
    }
}
