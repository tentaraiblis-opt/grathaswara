<?php

namespace App\Modules\Progress\Services;

use App\Enums\LibraryStatus;
use App\Enums\ProgressMode;
use App\Models\User;
use App\Modules\Catalog\Models\Book;
use App\Modules\Catalog\Models\Chapter;
use App\Modules\Library\Models\UserLibrary;
use App\Modules\Progress\Models\UserProgress;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ProgressService
{
    /**
     * Store progress for one mode. Read and listen are separate rows, so they
     * never overwrite each other.
     *
     * Conflict rule: the newest client timestamp wins. A payload older than the
     * stored one is accepted with `applied = false` so the client can pull.
     *
     * @return array{progress: UserProgress, applied: bool}
     */
    public function save(User $user, Book $book, Chapter $chapter, ProgressMode $mode, int $position, float $percent, ?string $deviceId, ?Carbon $clientTimestamp): array
    {
        return DB::transaction(function () use ($user, $book, $chapter, $mode, $position, $percent, $deviceId, $clientTimestamp) {
            $incoming = $clientTimestamp ?? now();

            /** @var UserProgress|null $existing */
            $existing = UserProgress::query()
                ->where('user_id', $user->id)
                ->where('book_id', $book->id)
                ->where('mode', $mode->value)
                ->lockForUpdate()
                ->first();

            $incomingWins = $existing === null
                || $existing->client_updated_at === null
                || $incoming->greaterThanOrEqualTo($existing->client_updated_at);

            if (! $incomingWins) {
                return ['progress' => $existing, 'applied' => false];
            }

            $progress = UserProgress::query()->updateOrCreate(
                [
                    'user_id' => $user->id,
                    'book_id' => $book->id,
                    'mode' => $mode->value,
                ],
                [
                    'chapter_id' => $chapter->id,
                    'position_value' => max(0, $position),
                    'progress_percent' => round(min(100, max(0, $percent)), 2),
                    'device_id' => $deviceId ? mb_substr($deviceId, 0, 100) : null,
                    'client_updated_at' => $incoming,
                ],
            );

            $this->syncLibraryStatus($user, $book, $mode, (float) $progress->progress_percent);

            return ['progress' => $progress, 'applied' => true];
        });
    }

    private function syncLibraryStatus(User $user, Book $book, ProgressMode $mode, float $percent): void
    {
        $entry = UserLibrary::query()->firstOrNew([
            'user_id' => $user->id,
            'book_id' => $book->id,
        ]);

        if (! $entry->exists) {
            $entry->library_status = LibraryStatus::Saved;
        }

        $entry->last_opened_at = now();

        if ($percent >= 99) {
            $entry->library_status = LibraryStatus::Finished;
        } elseif ($entry->library_status !== LibraryStatus::Finished) {
            $entry->library_status = $mode === ProgressMode::Read
                ? LibraryStatus::Reading
                : LibraryStatus::Listening;
        }

        $entry->save();
    }
}
