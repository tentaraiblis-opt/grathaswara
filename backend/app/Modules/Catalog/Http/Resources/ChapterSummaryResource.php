<?php

namespace App\Modules\Catalog\Http\Resources;

use App\Enums\AudioStatus;
use App\Modules\Catalog\Models\Chapter;
use App\Modules\Catalog\Models\ChapterAudio;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Chapter row for the detail page / player queue. Contains no chapter body and
 * no audio URL.
 *
 * @mixin Chapter
 */
class ChapterSummaryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $audio = $this->whenLoaded('audio', fn () => $this->readyAudioOrNull());

        return [
            'id' => $this->id,
            'chapter_number' => $this->chapter_number,
            'title' => $this->title,
            'word_count' => $this->word_count,
            'is_free' => (bool) $this->is_free,
            'status' => $this->status?->value,
            'published_at' => $this->published_at?->toIso8601String(),
            'audio' => $audio === null ? null : [
                'id' => $audio->id,
                'duration_seconds' => $audio->duration_seconds,
                'source_type' => $audio->source_type?->value,
                'status' => $audio->status?->value,
            ],
            'is_completed' => (bool) ($this->is_completed ?? false),
        ];
    }

    private function readyAudioOrNull(): ?ChapterAudio
    {
        $audio = $this->audio;

        return $audio && $audio->status === AudioStatus::Ready ? $audio : null;
    }
}
