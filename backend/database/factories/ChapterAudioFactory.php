<?php

namespace Database\Factories;

use App\Enums\AudioSourceType;
use App\Enums\AudioStatus;
use App\Modules\Catalog\Models\Chapter;
use App\Modules\Catalog\Models\ChapterAudio;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ChapterAudio> */
class ChapterAudioFactory extends Factory
{
    protected $model = ChapterAudio::class;

    public function definition(): array
    {
        return [
            'chapter_id' => Chapter::factory(),
            'storage_key' => 'books/1/chapters/1/audio-main.m4a',
            'source_type' => AudioSourceType::HumanNarration,
            'duration_seconds' => 420,
            'mime_type' => 'audio/mp4',
            'bitrate' => 96,
            'file_size' => 2_400_000,
            'checksum' => hash('sha256', 'demo'),
            'status' => AudioStatus::Ready,
        ];
    }

    public function ready(): static
    {
        return $this->state(fn () => ['status' => AudioStatus::Ready, 'processed_at' => now()]);
    }
}
