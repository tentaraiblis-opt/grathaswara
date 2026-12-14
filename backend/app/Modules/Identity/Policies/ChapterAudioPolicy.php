<?php

namespace App\Modules\Identity\Policies;

use App\Models\User;
use App\Modules\Catalog\Models\ChapterAudio;

class ChapterAudioPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('chapters.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('audio.upload');
    }

    public function update(User $user, ChapterAudio $audio): bool
    {
        return $user->hasPermission('audio.manage');
    }

    public function delete(User $user, ChapterAudio $audio): bool
    {
        return $user->hasPermission('audio.manage');
    }

    public function retry(User $user, ChapterAudio $audio): bool
    {
        return $user->hasPermission('audio.manage');
    }
}
