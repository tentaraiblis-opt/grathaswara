<?php

namespace App\Modules\Catalog\Models;

use App\Enums\ContentStatus;
use App\Modules\Library\Models\Bookmark;
use App\Support\HtmlSanitizer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Chapter extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'book_id', 'chapter_number', 'title', 'content_html', 'word_count',
        'status', 'is_free', 'published_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => ContentStatus::class,
            'is_free' => 'boolean',
            'published_at' => 'datetime',
            'chapter_number' => 'integer',
            'word_count' => 'integer',
        ];
    }

    /**
     * Chapter HTML is always sanitized when written, whatever the writer is
     * (admin form, seeder or import). Stored HTML is trusted.
     */
    public function setContentHtmlAttribute(?string $value): void
    {
        $clean = HtmlSanitizer::clean($value);
        $this->attributes['content_html'] = $clean;
        $this->attributes['word_count'] = $clean === null ? 0 : str_word_count(strip_tags($clean));
    }

    /** @return BelongsTo<Book, $this> */
    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    /** @return HasOne<ChapterAudio, $this> */
    public function audio(): HasOne
    {
        return $this->hasOne(ChapterAudio::class)->latestOfMany();
    }

    public function readyAudio(): HasOne
    {
        return $this->hasOne(ChapterAudio::class)
            ->where('status', 'ready')
            ->latestOfMany();
    }

    /** @return HasMany<ChapterAudio, $this> */
    public function audios(): HasMany
    {
        return $this->hasMany(ChapterAudio::class);
    }

    /** @return HasMany<Bookmark, $this> */
    public function bookmarks(): HasMany
    {
        return $this->hasMany(Bookmark::class);
    }

    /** @param Builder<Chapter> $query */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', ContentStatus::Published->value)
            ->where(fn (Builder $q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }

    /**
     * Previous/next published chapter inside the same book, used by the reader
     * and the player queue. Returns a model instance, never a relation, because
     * the bound value depends on this chapter's number.
     */
    public function previousPublishedChapter(): ?Chapter
    {
        return self::query()
            ->where('book_id', $this->book_id)
            ->where('chapter_number', '<', $this->chapter_number)
            ->where('status', ContentStatus::Published->value)
            ->orderByDesc('chapter_number')
            ->first(['id', 'chapter_number', 'title']);
    }

    public function nextPublishedChapter(): ?Chapter
    {
        return self::query()
            ->where('book_id', $this->book_id)
            ->where('chapter_number', '>', $this->chapter_number)
            ->where('status', ContentStatus::Published->value)
            ->orderBy('chapter_number')
            ->first(['id', 'chapter_number', 'title']);
    }

    public function isPublished(): bool
    {
        return $this->status === ContentStatus::Published
            && ($this->published_at === null || $this->published_at->isPast());
    }

    public function hasPlayableAudio(): bool
    {
        return $this->audio !== null && $this->audio->status->value === 'ready';
    }
}
