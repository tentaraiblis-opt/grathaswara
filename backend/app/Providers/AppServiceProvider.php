<?php

namespace App\Providers;

use App\Models\User;
use App\Modules\Catalog\Models\Author;
use App\Modules\Catalog\Models\Book;
use App\Modules\Catalog\Models\Chapter;
use App\Modules\Catalog\Models\ChapterAudio;
use App\Modules\Catalog\Models\Genre;
use App\Modules\Identity\Policies\AuthorPolicy;
use App\Modules\Identity\Policies\BookPolicy;
use App\Modules\Identity\Policies\ChapterAudioPolicy;
use App\Modules\Identity\Policies\ChapterPolicy;
use App\Modules\Identity\Policies\GenrePolicy;
use App\Modules\Identity\Policies\UserPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Module models keep their factories in Database\Factories by basename.
        Factory::guessFactoryNamesUsing(function (string $modelName) {
            return 'Database\\Factories\\'.class_basename($modelName).'Factory';
        });

        Gate::policy(Book::class, BookPolicy::class);
        Gate::policy(Chapter::class, ChapterPolicy::class);
        Gate::policy(ChapterAudio::class, ChapterAudioPolicy::class);
        Gate::policy(Author::class, AuthorPolicy::class);
        Gate::policy(Genre::class, GenrePolicy::class);
        Gate::policy(User::class, UserPolicy::class);

        RateLimiter::for('auth', fn (Request $request) => [
            Limit::perMinute(10)->by('auth:'.Str::lower((string) $request->input('email')).'|'.$request->ip()),
        ]);

        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(5)->by('login:'.Str::lower((string) $request->input('email')).'|'.$request->ip()),
        ]);

        RateLimiter::for('search', fn (Request $request) => [
            Limit::perMinute(30)->by('search:'.($request->user()?->id ?? $request->ip())),
        ]);

        RateLimiter::for('progress', fn (Request $request) => [
            Limit::perMinute(120)->by('progress:'.($request->user()?->id ?? $request->ip())),
        ]);

        RateLimiter::for('audio', fn (Request $request) => [
            Limit::perMinute((int) config('media.audio_rate_limit', 120))
                ->by('audio:'.($request->user()?->id ?? $request->ip())),
        ]);

        RateLimiter::for('analytics', fn (Request $request) => [
            Limit::perMinute(120)->by('analytics:'.($request->user()?->id ?? $request->ip())),
        ]);
    }
}
