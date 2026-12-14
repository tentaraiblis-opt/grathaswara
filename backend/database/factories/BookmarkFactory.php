<?php

namespace Database\Factories;

use App\Models\User;
use App\Modules\Catalog\Models\Chapter;
use App\Modules\Library\Models\Bookmark;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Bookmark> */
class BookmarkFactory extends Factory
{
    protected $model = Bookmark::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'chapter_id' => Chapter::factory(),
            'position_value' => 2000,
            'note' => fake()->sentence(),
        ];
    }
}
