<?php

namespace App\Modules\Identity\Policies;

use App\Models\User;
use App\Modules\Catalog\Models\Author;

class AuthorPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('books.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('authors.manage');
    }

    public function update(User $user, Author $author): bool
    {
        return $user->hasPermission('authors.manage');
    }

    public function delete(User $user, Author $author): bool
    {
        return $user->hasPermission('authors.manage') && $author->books()->count() === 0;
    }
}
