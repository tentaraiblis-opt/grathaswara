<?php

namespace App\Modules\Catalog\Models;

use App\Enums\ContentStatus;
use App\Modules\Library\Models\Bookmark;
use App\Modules\Library\Models\UserLibrary;
use App\Modules\Progress\Models\UserProgress;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

class Book extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'author_id', 'title', 'slug', 'synopsis', 'cover_path', 'language',
        'status', 'age_rating', 'is_completed', 'popularity', 'published_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => ContentStatus::class,
            'published_at' => 'datetime',
            'is_completed' => 'boolean',
            'age_rating' => 'integer',
            'popularity' => 'integer',
        ];
    }

    /** @return BelongsTo<Author, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(Author::class);
    }

    /** @return BelongsToMany<Genre, $this> */
    public function genres(): BelongsToMany
    {
        return $this->belongsToMany(Genre::class, 'book_genres');
    }

    /** @return HasMany<Chapter, $this> */
    public function chapters(): HasMany
    {
        return $this->hasMany(Chapter::class);
    }

    public function publishedChapters(): HasMany
    {
        return $this->chapters()->where('status', ContentStatus::Published->value);
    }

    /** @return HasManyThrough<ChapterAudio, Chapter, $this> */
    public function audios(): HasManyThrough
    {
        return $this->hasManyThrough(ChapterAudio::class, Chapter::class);
    }

    /** @return HasMany<UserLibrary, $this> */
    public function libraryEntries(): HasMany
    {
        return $this->hasMany(UserLibrary::class);
    }

    /** @return HasMany<UserProgress, $this> */
    public function progressEntries(): HasMany
    {
        return $this->hasMany(UserProgress::class);
    }

    /** @return HasMany<Bookmark, $this> */
    public function bookmarks(): HasMany
    {
        return $this->hasManyThrough(Bookmark::class, Chapter::class);
    }

    /** @param Builder<Book> $query */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', ContentStatus::Published->value)
            ->where(fn (Builder $q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }

    /** @param Builder<Book> $query */
    public function scopeWithAudio(Builder $query): void
    {
        $query->whereHas('chapters.audio', fn (Builder $q) => $q->where('status', 'ready'));
    }

    /** @param Builder<Book> $query */
    public function scopeWithText(Builder $query): void
    {
        $query->whereHas('chapters', function (Builder $q) {
            $q->where('status', ContentStatus::Published->value)
                ->whereNotNull('content_html')
                ->where('content_html', '!=', '');
        });
    }

    public function isPublished(): bool
    {
        return $this->status === ContentStatus::Published
            && ($this->published_at === null || $this->published_at->isPast());
    }

    /**
     * True when at least one published chapter has a ready audio file.
     * Uses the eager loaded relation when available to avoid N+1 queries.
     */
    public function hasReadyAudio(): bool
    {
        if ($this->relationLoaded('chapters')) {
            return $this->chapters->contains(
                fn (Chapter $chapter) => $chapter->relationLoaded('audio')
                    ? $chapter->audio !== null && $chapter->audio->status->value === 'ready'
                    : $chapter->readyAudio()->exists()
            );
        }

        return $this->chapters()
            ->where('status', ContentStatus::Published->value)
            ->whereHas('audio', fn (Builder $q) => $q->where('status', 'ready'))
            ->exists();
    }

    public function hasTextContent(): bool
    {
        if ($this->relationLoaded('chapters')) {
            return $this->chapters->contains(fn (Chapter $chapter) => trim((string) $chapter->content_html) !== '');
        }

        return $this->chapters()
            ->where('status', ContentStatus::Published->value)
            ->whereNotNull('content_html')
            ->where('content_html', '!=', '')
            ->exists();
    }

    public function totalAudioDuration(): int
    {
        if ($this->relationLoaded('chapters')) {
            return (int) $this->chapters->sum(fn (Chapter $chapter) => $chapter->audio?->duration_seconds ?? 0);
        }

        return (int) $this->audios()
            ->where('chapter_audios.status', 'ready')
            ->where('chapters.status', ContentStatus::Published->value)
            ->sum('chapter_audios.duration_seconds');
    }
}
