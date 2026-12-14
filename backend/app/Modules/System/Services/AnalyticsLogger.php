<?php

namespace App\Modules\System\Services;

use App\Models\User;
use App\Modules\Catalog\Models\Book;
use App\Modules\Catalog\Models\Chapter;
use App\Modules\System\Models\AnalyticsEvent;
use Illuminate\Http\Request;

/**
 * Minimal product analytics. Only whitelisted event names and scalar metadata
 * are stored. No note text, no chapter body, no free-form user input.
 */
class AnalyticsLogger
{
    public const EVENTS = [
        'book_open', 'chapter_open', 'reading_progress', 'audio_started',
        'audio_paused', 'audio_completed', 'audio_error', 'book_saved', 'search_performed',
    ];

    private const SAFE_META = ['mode', 'device', 'percent', 'duration', 'position', 'from', 'reason', 'is_favorite', 'result_count', 'format'];

    public function record(string $event, ?User $user = null, ?Book $book = null, ?Chapter $chapter = null, array $metadata = []): void
    {
        if (! in_array($event, self::EVENTS, true)) {
            return;
        }

        $safe = collect($metadata)
            ->only(self::SAFE_META)
            ->map(fn ($value) => is_scalar($value) ? $value : null)
            ->all();

        AnalyticsEvent::query()->create([
            'user_id' => $user?->id,
            'event_name' => $event,
            'book_id' => $book?->id ?? $chapter?->book_id,
            'chapter_id' => $chapter?->id,
            'metadata' => $safe,
            'occurred_at' => now(),
        ]);
    }

    public function recordFromRequest(Request $request): void
    {
        $validated = $request->validate([
            'event_name' => ['required', 'string', 'in:'.implode(',', self::EVENTS)],
            'book_id' => ['nullable', 'integer', 'exists:books,id'],
            'chapter_id' => ['nullable', 'integer', 'exists:chapters,id'],
            'metadata' => ['nullable', 'array'],
            'metadata.*' => ['nullable', 'max:100'],
        ]);

        $book = isset($validated['book_id']) ? Book::query()->find($validated['book_id']) : null;
        $chapter = isset($validated['chapter_id']) ? Chapter::query()->find($validated['chapter_id']) : null;

        $this->record(
            $validated['event_name'],
            $request->user(),
            $book,
            $chapter,
            $validated['metadata'] ?? [],
        );
    }
}
