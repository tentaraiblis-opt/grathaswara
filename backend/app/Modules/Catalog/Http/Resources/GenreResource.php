<?php

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Catalog\Models\Genre;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Genre */
class GenreResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'books_count' => $this->whenCounted('books'),
        ];
    }
}
