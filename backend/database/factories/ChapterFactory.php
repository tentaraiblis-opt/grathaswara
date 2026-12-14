<?php

namespace Database\Factories;

use App\Enums\ContentStatus;
use App\Modules\Catalog\Models\Book;
use App\Modules\Catalog\Models\Chapter;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Chapter> */
class ChapterFactory extends Factory
{
    protected $model = Chapter::class;

    public function definition(): array
    {
        return [
            'book_id' => Book::factory(),
            'chapter_number' => 1,
            'title' => fake()->sentence(4),
            'content_html' => '<p>'.fake()->paragraph().'</p><p>'.fake()->paragraph().'</p>',
            'status' => ContentStatus::Draft,
            'is_free' => true,
        ];
    }

    public function published(): static
    {
        return $this->state(fn () => [
            'status' => ContentStatus::Published,
            'published_at' => now()->subDay(),
        ]);
    }
}
