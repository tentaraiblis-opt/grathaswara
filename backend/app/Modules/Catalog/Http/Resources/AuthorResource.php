<?php

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Catalog\Models\Author;
use App\Support\MediaUrl;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Author */
class AuthorResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'bio' => $this->bio,
            'avatar_url' => MediaUrl::public($this->avatar_path),
            'books_count' => $this->whenCounted('books'),
        ];
    }
}
