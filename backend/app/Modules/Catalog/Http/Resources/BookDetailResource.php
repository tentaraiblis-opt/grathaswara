<?php

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Catalog\Models\Book;
use App\Support\HtmlSanitizer;
use App\Support\MediaUrl;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Book */
class BookDetailResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'synopsis' => $this->synopsis,
            'synopsis_excerpt' => mb_strimwidth(HtmlSanitizer::toText($this->synopsis), 0, 220, '…'),
            'cover_url' => MediaUrl::public($this->cover_path),
            'author' => $this->whenLoaded('author', fn () => new AuthorResource($this->author)),
            'genres' => GenreResource::collection($this->whenLoaded('genres')),
            'status' => $this->status?->value,
            'is_completed' => (bool) $this->is_completed,
            'age_rating' => $this->age_rating,
            'language' => $this->language,
            'chapters_count' => $this->when(isset($this->chapters), fn () => $this->chapters->count()),
            'formats' => [
                'text' => $this->hasTextContent(),
                'audio' => $this->hasReadyAudio(),
            ],
            'audio_duration_seconds' => $this->totalAudioDuration(),
            'published_at' => $this->published_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'library' => $this->when(isset($this->user_library), fn () => $this->user_library),
            'progress' => $this->when(isset($this->user_progress), fn () => $this->user_progress),
            'chapters' => ChapterSummaryResource::collection($this->whenLoaded('chapters')),
            'similar' => BookResource::collection($this->whenLoaded('similarBooks')),
        ];
    }
}
