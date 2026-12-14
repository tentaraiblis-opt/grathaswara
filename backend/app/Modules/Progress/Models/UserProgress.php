<?php

namespace App\Modules\Progress\Models;

use App\Enums\ProgressMode;
use App\Models\User;
use App\Modules\Catalog\Models\Book;
use App\Modules\Catalog\Models\Chapter;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserProgress extends Model
{
    use HasFactory;

    protected $table = 'user_progress';

    protected $fillable = [
        'user_id', 'book_id', 'chapter_id', 'mode', 'position_value',
        'progress_percent', 'device_id', 'client_updated_at',
    ];

    protected function casts(): array
    {
        return [
            'mode' => ProgressMode::class,
            'position_value' => 'integer',
            'progress_percent' => 'float',
            'client_updated_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Book, $this> */
    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    /** @return BelongsTo<Chapter, $this> */
    public function chapter(): BelongsTo
    {
        return $this->belongsTo(Chapter::class);
    }
}
