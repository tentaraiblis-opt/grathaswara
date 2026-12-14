<?php

namespace App\Modules\Library\Models;

use App\Enums\LibraryStatus;
use App\Models\User;
use App\Modules\Catalog\Models\Book;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserLibrary extends Model
{
    use HasFactory;

    protected $table = 'user_library';

    protected $fillable = ['user_id', 'book_id', 'library_status', 'is_favorite', 'last_opened_at'];

    protected function casts(): array
    {
        return [
            'library_status' => LibraryStatus::class,
            'is_favorite' => 'boolean',
            'last_opened_at' => 'datetime',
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
}
