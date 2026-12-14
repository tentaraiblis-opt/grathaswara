<?php

namespace App\Modules\Library\Http\Resources;

use App\Modules\Library\Models\Bookmark;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Bookmark */
class BookmarkResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'chapter_id' => $this->chapter_id,
            'position_value' => $this->position_value,
            'note' => $this->note,
            'created_at' => $this->created_at?->toIso8601String(),
            'chapter' => $this->whenLoaded('chapter', fn () => [
                'id' => $this->chapter->id,
                'title' => $this->chapter->title,
                'chapter_number' => $this->chapter->chapter_number,
                'book' => $this->chapter->relationLoaded('book') && $this->chapter->book ? [
                    'id' => $this->chapter->book->id,
                    'title' => $this->chapter->book->title,
                    'slug' => $this->chapter->book->slug,
                ] : null,
            ]),
        ];
    }
}
