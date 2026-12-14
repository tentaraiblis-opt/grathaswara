<?php

namespace App\Modules\Catalog\Models;

use App\Enums\AudioSourceType;
use App\Enums\AudioStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ChapterAudio extends Model
{
    use HasFactory, SoftDeletes;

    // "audio" is uncountable for the inflector, so the table is set explicitly.
    protected $table = 'chapter_audios';

    protected $fillable = [
        'chapter_id', 'storage_key', 'source_type', 'duration_seconds', 'mime_type',
        'bitrate', 'file_size', 'checksum', 'status', 'tts_provider', 'voice_id',
        'language', 'model_version', 'error_message', 'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => AudioStatus::class,
            'source_type' => AudioSourceType::class,
            'processed_at' => 'datetime',
            'duration_seconds' => 'integer',
            'file_size' => 'integer',
            'bitrate' => 'integer',
        ];
    }

    /** @return BelongsTo<Chapter, $this> */
    public function chapter(): BelongsTo
    {
        return $this->belongsTo(Chapter::class);
    }

    /** @param Builder<ChapterAudio> $query */
    public function scopeReady(Builder $query): void
    {
        $query->where('status', AudioStatus::Ready->value);
    }
}
