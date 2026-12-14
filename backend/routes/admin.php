<?php

use App\Modules\Admin\Http\Controllers\AdminAuthController;
use App\Modules\Admin\Http\Controllers\AuditLogController;
use App\Modules\Admin\Http\Controllers\AuthorAdminController;
use App\Modules\Admin\Http\Controllers\BookAdminController;
use App\Modules\Admin\Http\Controllers\ChapterAdminController;
use App\Modules\Admin\Http\Controllers\ChapterAudioAdminController;
use App\Modules\Admin\Http\Controllers\DashboardController;
use App\Modules\Admin\Http\Controllers\GenreAdminController;
use App\Modules\Admin\Http\Controllers\PublicationController;
use App\Modules\Admin\Http\Controllers\ReportController;
use App\Modules\Admin\Http\Controllers\RoleAdminController;
use App\Modules\Admin\Http\Controllers\SettingController;
use App\Modules\Admin\Http\Controllers\UserAdminController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [AdminAuthController::class, 'showLogin'])->name('login');
        Route::post('login', [AdminAuthController::class, 'login'])->name('login.store');
    });

    Route::middleware(['web', 'admin'])->group(function () {
        Route::post('logout', [AdminAuthController::class, 'logout'])->name('logout');
        Route::get('/', DashboardController::class)->name('dashboard');

        // Books
        Route::get('books', [BookAdminController::class, 'index'])->name('books.index');
        Route::get('books/create', [BookAdminController::class, 'create'])->name('books.create');
        Route::post('books', [BookAdminController::class, 'store'])->name('books.store');
        Route::get('books/{book}/edit', [BookAdminController::class, 'edit'])->name('books.edit');
        Route::put('books/{book}', [BookAdminController::class, 'update'])->name('books.update');
        Route::delete('books/{book}', [BookAdminController::class, 'destroy'])->name('books.destroy');
        Route::post('books/{book}/status', [BookAdminController::class, 'updateStatus'])->name('books.status');
        Route::post('books/{book}/chapters/reorder', [ChapterAdminController::class, 'reorder'])->name('chapters.reorder');

        // Chapters
        Route::get('books/{book}/chapters', [ChapterAdminController::class, 'index'])->name('chapters.index');
        Route::get('books/{book}/chapters/create', [ChapterAdminController::class, 'create'])->name('chapters.create');
        Route::post('books/{book}/chapters', [ChapterAdminController::class, 'store'])->name('chapters.store');
        Route::get('chapters/{chapter}/edit', [ChapterAdminController::class, 'edit'])->name('chapters.edit');
        Route::put('chapters/{chapter}', [ChapterAdminController::class, 'update'])->name('chapters.update');
        Route::delete('chapters/{chapter}', [ChapterAdminController::class, 'destroy'])->name('chapters.destroy');

        // Chapter audio
        Route::get('audio', [ChapterAudioAdminController::class, 'index'])->name('audio.index');
        Route::post('chapters/{chapter}/audio', [ChapterAudioAdminController::class, 'store'])->name('audio.store');
        Route::post('audio/{audio}/retry', [ChapterAudioAdminController::class, 'retry'])->name('audio.retry');
        Route::post('audio/{audio}/archive', [ChapterAudioAdminController::class, 'archive'])->name('audio.archive');
        Route::delete('audio/{audio}', [ChapterAudioAdminController::class, 'destroy'])->name('audio.destroy');

        // Authors, genres, publications
        Route::get('authors', [AuthorAdminController::class, 'index'])->name('authors.index');
        Route::post('authors', [AuthorAdminController::class, 'store'])->name('authors.store');
        Route::put('authors/{author}', [AuthorAdminController::class, 'update'])->name('authors.update');
        Route::delete('authors/{author}', [AuthorAdminController::class, 'destroy'])->name('authors.destroy');

        Route::get('genres', [GenreAdminController::class, 'index'])->name('genres.index');
        Route::post('genres', [GenreAdminController::class, 'store'])->name('genres.store');
        Route::put('genres/{genre}', [GenreAdminController::class, 'update'])->name('genres.update');
        Route::delete('genres/{genre}', [GenreAdminController::class, 'destroy'])->name('genres.destroy');

        Route::get('publications', [PublicationController::class, 'index'])->name('publications.index');
        Route::post('publications/books/{book}', [PublicationController::class, 'book'])->name('publications.book');
        Route::post('publications/chapters/{chapter}', [PublicationController::class, 'chapter'])->name('publications.chapter');

        // Users, roles, reports, settings, audit
        Route::get('users', [UserAdminController::class, 'index'])->name('users.index');
        Route::put('users/{user}', [UserAdminController::class, 'update'])->name('users.update');

        Route::get('roles', [RoleAdminController::class, 'index'])->name('roles.index');
        Route::put('roles/{role}', [RoleAdminController::class, 'update'])->name('roles.update');

        Route::get('reports', ReportController::class)->name('reports.index');
        Route::get('audit', [AuditLogController::class, 'index'])->name('audit.index');
        Route::get('settings', [SettingController::class, 'index'])->name('settings.index');
        Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
    });
});
