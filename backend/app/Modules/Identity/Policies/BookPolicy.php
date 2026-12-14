<?php

namespace App\Modules\Identity\Policies;

use App\Models\User;
use App\Modules\Catalog\Models\Book;

class BookPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('books.view');
    }

    public function view(User $user, Book $book): bool
    {
        return $user->hasPermission('books.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('books.create');
    }

    public function update(User $user, Book $book): bool
    {
        return $user->hasPermission('books.update');
    }

    public function delete(User $user, Book $book): bool
    {
        return $user->hasPermission('books.delete');
    }

    public function publish(User $user, Book $book): bool
    {
        return $user->hasPermission('books.publish');
    }

    public function archive(User $user, Book $book): bool
    {
        return $user->hasPermission('books.archive');
    }
}
