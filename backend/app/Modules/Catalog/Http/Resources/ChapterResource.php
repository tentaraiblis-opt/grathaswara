<?php

namespace App\Modules\Catalog\Http\Resources;

use App\Enums\AudioStatus;
use App\Modules\Catalog\Models\Chapter;
use App\Modules\Catalog\Models\ChapterAudio;
use App\Support\MediaUrl;
use App\Support\ReadPosition;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Full chapter payload. Only returned after the access check passed.
 *
 * @mixin Chapter
 */
class ChapterResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $audio = $this->readyAudioOrNull();

        return [
            'id' => $this->id,
            'book_id' => $this->book_id,
            'chapter_number' => $this->chapter_number,
            'title' => $this->title,
            'content_html' => $this->content_html,
            'word_count' => $this->word_count,
            'is_free' => (bool) $this->is_free,
            'status' => $this->status?->value,
            'published_at' => $this->published_at?->toIso8601String(),
            'book' => $this->whenLoaded('book', fn () => [
                'id' => $this->book->id,
                'title' => $this->book->title,
                'slug' => $this->book->slug,
                'cover_url' => MediaUrl::public($this->book->cover_path),
                'chapter_count' => $this->bookChapterCount ?? $this->book->publishedChapters()->count(),
            ]),
            'audio' => $audio === null ? null : [
                'id' => $audio->id,
                'duration_seconds' => $audio->duration_seconds,
                'source_type' => $audio->source_type?->value,
                'status' => $audio->status?->value,
            ],
            'navigation' => [
                'previous' => $this->previousChapter?->only(['id', 'chapter_number', 'title']),
                'next' => $this->nextChapter?->only(['id', 'chapter_number', 'title']),
            ],
            'progress' => [
                'read_position' => $this->readPosition ?? null,
                'read_position_parts' => $this->readPosition !== null ? ReadPosition::decode((int) $this->readPosition) : null,
            ],
            'bookmarks' => $this->whenLoaded('bookmarks', fn () => BookmarkResource::collection($this->bookmarks)),
        ];
    }

    private function readyAudioOrNull(): ?ChapterAudio
    {
        $audio = $this->audio;

        return $audio && $audio->status === AudioStatus::Ready ? $audio : null;
    }
}
