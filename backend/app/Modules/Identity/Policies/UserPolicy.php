<?php

namespace App\Modules\Identity\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('users.manage');
    }

    public function update(User $user, User $target): bool
    {
        return $user->hasPermission('users.manage') && $user->id !== $target->id;
    }

    public function assignRoles(User $user): bool
    {
        return $user->hasPermission('users.manage');
    }

    public function viewAudit(User $user): bool
    {
        return $user->hasPermission('audit.view');
    }
}
