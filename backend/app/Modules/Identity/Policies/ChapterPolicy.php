<?php

namespace App\Modules\Identity\Policies;

use App\Models\User;
use App\Modules\Catalog\Models\Chapter;

class ChapterPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('chapters.view');
    }

    public function view(User $user, Chapter $chapter): bool
    {
        return $user->hasPermission('chapters.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('chapters.manage');
    }

    public function update(User $user, Chapter $chapter): bool
    {
        return $user->hasPermission('chapters.manage');
    }

    public function delete(User $user, Chapter $chapter): bool
    {
        return $user->hasPermission('chapters.manage');
    }

    public function publish(User $user, Chapter $chapter): bool
    {
        return $user->hasPermission('chapters.publish');
    }
}
