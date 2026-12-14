<?php

namespace App\Modules\Progress\Http\Resources;

use App\Modules\Progress\Models\UserProgress;
use App\Support\MediaUrl;
use App\Support\ReadPosition;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin UserProgress */
class ProgressResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'book_id' => $this->book_id,
            'chapter_id' => $this->chapter_id,
            'mode' => $this->mode?->value,
            'position_value' => $this->position_value,
            'read_position_parts' => $this->mode?->value === 'read' ? ReadPosition::decode((int) $this->position_value) : null,
            'progress_percent' => (float) $this->progress_percent,
            'device_id' => $this->device_id,
            'updated_at' => $this->updated_at?->toIso8601String(),
            'client_updated_at' => $this->client_updated_at?->toIso8601String(),
            'chapter' => $this->whenLoaded('chapter', fn () => [
                'id' => $this->chapter->id,
                'chapter_number' => $this->chapter->chapter_number,
                'title' => $this->chapter->title,
            ]),
            'book' => $this->whenLoaded('book', fn () => [
                'id' => $this->book->id,
                'title' => $this->book->title,
                'slug' => $this->book->slug,
                'cover_url' => MediaUrl::public($this->book->cover_path),
            ]),
        ];
    }
}
