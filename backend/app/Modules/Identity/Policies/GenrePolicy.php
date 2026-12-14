<?php

namespace App\Modules\Identity\Policies;

use App\Models\User;
use App\Modules\Catalog\Models\Genre;

class GenrePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('books.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('genres.manage');
    }

    public function update(User $user, Genre $genre): bool
    {
        return $user->hasPermission('genres.manage');
    }

    public function delete(User $user, Genre $genre): bool
    {
        return $user->hasPermission('genres.manage');
    }
}
