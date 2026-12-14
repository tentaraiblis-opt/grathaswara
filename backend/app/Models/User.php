<?php

namespace App\Models;

use App\Enums\UserStatus;
use App\Modules\Catalog\Models\Book;
use App\Modules\Catalog\Models\Chapter;
use App\Modules\Commerce\Models\Entitlement;
use App\Modules\Engagement\Models\Comment;
use App\Modules\Engagement\Models\Review;
use App\Modules\Identity\Models\Role;
use App\Modules\Library\Models\Bookmark;
use App\Modules\Library\Models\UserLibrary;
use App\Modules\Progress\Models\UserProgress;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name', 'email', 'password', 'status', 'preferences', 'last_active_at',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_active_at' => 'datetime',
            'password' => 'hashed',
            'status' => UserStatus::class,
            'preferences' => 'array',
        ];
    }

    /** @return BelongsToMany<Role, $this> */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }

    /** @return HasMany<UserLibrary, $this> */
    public function library(): HasMany
    {
        return $this->hasMany(UserLibrary::class);
    }

    /** @return HasMany<UserProgress, $this> */
    public function progress(): HasMany
    {
        return $this->hasMany(UserProgress::class);
    }

    /** @return HasMany<Bookmark, $this> */
    public function bookmarks(): HasMany
    {
        return $this->hasMany(Bookmark::class);
    }

    /** @return HasMany<Review, $this> */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /** @return HasMany<Comment, $this> */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    /** @return HasMany<Entitlement, $this> */
    public function entitlements(): HasMany
    {
        return $this->hasMany(Entitlement::class);
    }

    public function isActive(): bool
    {
        return $this->status === UserStatus::Active;
    }

    public function hasRole(string $role): bool
    {
        return $this->roles->contains('name', $role);
    }

    public function hasPermission(string $permission): bool
    {
        return $this->roles->contains(
            fn (Role $role) => $role->permissions->contains('name', $permission)
        );
    }

    public function canAccessAdmin(): bool
    {
        return $this->roles->isNotEmpty();
    }

    /**
     * Reader preferences merged with defaults. Used by the API and the reader UI.
     *
     * @return array<string, mixed>
     */
    public function readerPreferences(): array
    {
        $defaults = [
            'font_size' => 18,
            'line_height' => 1.7,
            'font_family' => 'literata',
            'theme' => 'paper',
            'text_width' => 'medium',
            'playback_speed' => 1.0,
            'sleep_timer_minutes' => 0,
            'locale' => 'id',
        ];

        return array_merge($defaults, $this->preferences ?? []);
    }

    /** @return HasMany<Book, $this> */
    public function savedBooks(): HasMany
    {
        return $this->hasMany(UserLibrary::class);
    }

    /** @return HasMany<Chapter, $this> */
    public function openedChapters(): HasMany
    {
        return $this->hasMany(UserProgress::class);
    }
}
