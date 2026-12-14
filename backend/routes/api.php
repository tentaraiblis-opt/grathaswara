<?php

use App\Modules\Audio\Http\Controllers\StreamChapterAudioController;
use App\Modules\Catalog\Http\Controllers\BookController;
use App\Modules\Catalog\Http\Controllers\ChapterController;
use App\Modules\Catalog\Http\Controllers\GenreController;
use App\Modules\Catalog\Http\Controllers\HomeController;
use App\Modules\Catalog\Http\Controllers\SearchController;
use App\Modules\Identity\Http\Controllers\AuthController;
use App\Modules\Identity\Http\Controllers\ProfileController;
use App\Modules\Library\Http\Controllers\BookmarkController;
use App\Modules\Library\Http\Controllers\LibraryController;
use App\Modules\Progress\Http\Controllers\ProgressController;
use App\Modules\System\Http\Controllers\AnalyticsEventController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // ---- Public auth -------------------------------------------------------
    Route::middleware('throttle:auth')->group(function () {
        Route::post('auth/register', [AuthController::class, 'register'])->name('api.auth.register');
        Route::post('auth/forgot-password', [AuthController::class, 'forgotPassword'])->name('api.auth.forgot');
        Route::post('auth/reset-password', [AuthController::class, 'resetPassword'])->name('api.auth.reset');
    });

    // Login has its own stricter limiter (5 attempts/minute).
    Route::post('auth/login', [AuthController::class, 'login'])
        ->middleware('throttle:login')
        ->name('api.auth.login');

    // ---- Public catalog ----------------------------------------------------
    Route::get('home', HomeController::class)->name('api.home');
    Route::get('books', [BookController::class, 'index'])->name('api.books.index');
    Route::get('books/{slug}', [BookController::class, 'show'])->name('api.books.show');
    Route::get('books/{book}/chapters', [ChapterController::class, 'index'])->name('api.books.chapters');
    Route::get('genres', [GenreController::class, 'index'])->name('api.genres');
    Route::middleware('throttle:search')->group(function () {
        Route::get('search', SearchController::class)->name('api.search');
    });
    // Content endpoints work anonymously for free chapters. Signed-in users get
    // access checks and progress. Content is only returned after EntitlementService.
    Route::get('chapters/{chapter}', [ChapterController::class, 'show'])->name('api.chapters.show');
    Route::post('chapters/{chapter}/audio-access', [ChapterController::class, 'audioAccess'])
        ->middleware('throttle:audio')
        ->name('api.chapters.audio-access');

    // Short-lived HMAC-signed audio stream. Kept outside auth so the expiry is
    // the real gate; access is re-checked inside the controller.
    Route::get('audio/{audio}/stream', StreamChapterAudioController::class)
        ->middleware('throttle:audio')
        ->name('api.audio.stream');

    // ---- Authenticated -----------------------------------------------------
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('auth/logout', [AuthController::class, 'logout'])->name('api.auth.logout');
        Route::get('auth/email/verify/{id}/{hash}', [AuthController::class, 'verifyEmail'])
            ->middleware(['signed', 'throttle:6,1'])
            ->name('api.auth.verify');
        Route::post('auth/email/resend', [AuthController::class, 'resendVerification'])
            ->middleware('throttle:6,1')
            ->name('api.auth.verify.resend');
        Route::get('auth/sessions', [AuthController::class, 'sessions'])->name('api.auth.sessions');
        Route::delete('auth/sessions/{session}', [AuthController::class, 'revokeSession'])->name('api.auth.sessions.destroy');
        Route::delete('me', [AuthController::class, 'destroyAccount'])->name('api.me.destroy');

        Route::get('me', [ProfileController::class, 'show'])->name('api.me');
        Route::put('me', [ProfileController::class, 'update'])->name('api.me.update');
        Route::put('me/preferences', [ProfileController::class, 'updatePreferences'])->name('api.me.preferences');

        Route::get('library', [LibraryController::class, 'index'])->name('api.library.index');
        Route::post('library', [LibraryController::class, 'store'])->name('api.library.store');
        Route::delete('library/{book}', [LibraryController::class, 'destroy'])->name('api.library.destroy');

        Route::get('bookmarks', [BookmarkController::class, 'index'])->name('api.bookmarks.index');
        Route::post('bookmarks', [BookmarkController::class, 'store'])->name('api.bookmarks.store');
        Route::delete('bookmarks/{bookmark}', [BookmarkController::class, 'destroy'])->name('api.bookmarks.destroy');

        Route::get('progress', [ProgressController::class, 'index'])->name('api.progress.index');
        Route::put('progress', [ProgressController::class, 'update'])
            ->middleware('throttle:progress')
            ->name('api.progress.update');

        Route::post('analytics/events', [AnalyticsEventController::class, 'store'])
            ->middleware('throttle:analytics')
            ->name('api.analytics.events');
    });
});
