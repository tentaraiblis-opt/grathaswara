<?php

namespace Database\Factories;

use App\Enums\ProgressMode;
use App\Models\User;
use App\Modules\Catalog\Models\Book;
use App\Modules\Catalog\Models\Chapter;
use App\Modules\Progress\Models\UserProgress;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<UserProgress> */
class UserProgressFactory extends Factory
{
    protected $model = UserProgress::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'book_id' => Book::factory(),
            'chapter_id' => Chapter::factory(),
            'mode' => ProgressMode::Read,
            'position_value' => 3000,
            'progress_percent' => 20,
            'device_id' => 'web-test',
            'client_updated_at' => now(),
        ];
    }
}
