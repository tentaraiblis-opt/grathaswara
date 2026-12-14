<?php

namespace Database\Factories;

use App\Enums\ContentStatus;
use App\Modules\Catalog\Models\Author;
use App\Modules\Catalog\Models\Book;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Book> */
class BookFactory extends Factory
{
    protected $model = Book::class;

    public function definition(): array
    {
        $title = fake()->unique()->sentence(3);

        return [
            'author_id' => Author::factory(),
            'title' => $title,
            'slug' => Str::slug($title).'-'.fake()->unique()->numberBetween(1, 99999),
            'synopsis' => '<p>'.fake()->paragraph(4).'</p>',
            'cover_path' => null,
            'language' => 'id',
            'status' => ContentStatus::Draft,
            'age_rating' => 13,
            'is_completed' => fake()->boolean(),
            'popularity' => fake()->numberBetween(0, 500),
        ];
    }

    public function published(): static
    {
        return $this->state(fn () => [
            'status' => ContentStatus::Published,
            'published_at' => now()->subDays(fake()->numberBetween(1, 60)),
        ]);
    }
}
