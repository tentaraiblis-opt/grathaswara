<?php

namespace Database\Factories;

use App\Enums\LibraryStatus;
use App\Models\User;
use App\Modules\Catalog\Models\Book;
use App\Modules\Library\Models\UserLibrary;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<UserLibrary> */
class UserLibraryFactory extends Factory
{
    protected $model = UserLibrary::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'book_id' => Book::factory(),
            'library_status' => LibraryStatus::Saved,
            'is_favorite' => false,
        ];
    }
}
