<?php

namespace App\Modules\Commerce\Services;

use App\Enums\ContentStatus;
use App\Models\User;
use App\Modules\Catalog\Models\Chapter;

/**
 * Single place that answers "may this user read/listen to this chapter?".
 * Every content endpoint and the audio stream endpoint must ask here first.
 *
 * Phase 1: enforcement is off by default (content is free), but the checks are
 * real and every locked chapter already returns 403 when enabled.
 */
class EntitlementService
{
    public function canAccessChapter(?User $user, Chapter $chapter): bool
    {
        if ($chapter->status !== ContentStatus::Published || ! $chapter->isPublished()) {
            // Unpublished chapters are only reachable through the admin panel.
            return $user !== null && $user->canAccessAdmin() && $user->hasPermission('chapters.view');
        }

        if ($chapter->is_free) {
            return true;
        }

        if (! config('features.entitlement_enforcement')) {
            return true;
        }

        if ($user === null) {
            return false;
        }

        return $user->entitlements()
            ->where('status', 'active')
            ->where(fn ($query) => $query
                ->where('chapter_id', $chapter->id)
                ->orWhere('book_id', $chapter->book_id)
                ->orWhere(fn ($q) => $q->whereNull('chapter_id')->whereNull('book_id')))
            ->where(fn ($query) => $query
                ->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($query) => $query
                ->whereNull('ends_at')->orWhere('ends_at', '>=', now()))
            ->exists();
    }

    /**
     * Human readable reason, used by the API so the client can show the right
     * state without guessing.
     */
    public function accessState(?User $user, Chapter $chapter): array
    {
        return [
            'is_free' => (bool) $chapter->is_free,
            'can_access' => $this->canAccessChapter($user, $chapter),
        ];
    }
}
