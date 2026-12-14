<?php

use App\Enums\LibraryStatus;
use App\Models\User;
use App\Modules\Catalog\Models\Book;
use App\Modules\Catalog\Models\Chapter;
use App\Modules\Library\Models\Bookmark;
use App\Modules\Progress\Models\UserProgress;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->token = $this->user->createToken('test')->plainTextToken;

    $this->book = Book::factory()->published()->create(['title' => 'Buku Uji', 'slug' => 'buku-uji']);
    $this->chapterOne = Chapter::factory()->published()->create(['book_id' => $this->book->id, 'chapter_number' => 1]);
    $this->chapterTwo = Chapter::factory()->published()->create(['book_id' => $this->book->id, 'chapter_number' => 2]);
});

it('saves read and listen progress separately', function () {
    $this->withToken($this->token)->putJson('/api/v1/progress', [
        'book_id' => $this->book->id,
        'chapter_id' => $this->chapterOne->id,
        'mode' => 'read',
        'position_value' => 20003,
        'progress_percent' => 25,
        'device_id' => 'web-a',
        'client_updated_at' => now()->subMinute()->toIso8601String(),
    ])->assertOk()->assertJsonPath('meta.applied', true);

    $this->withToken($this->token)->putJson('/api/v1/progress', [
        'book_id' => $this->book->id,
        'chapter_id' => $this->chapterTwo->id,
        'mode' => 'listen',
        'position_value' => 436,
        'progress_percent' => 38.4,
        'device_id' => 'android-a',
        'client_updated_at' => now()->toIso8601String(),
    ])->assertOk();

    $read = UserProgress::query()->where('mode', 'read')->first();
    $listen = UserProgress::query()->where('mode', 'listen')->first();

    expect($read->position_value)->toBe(20003)
        ->and($read->chapter_id)->toBe($this->chapterOne->id)
        ->and($listen->position_value)->toBe(436)
        ->and($listen->chapter_id)->toBe($this->chapterTwo->id);
});

it('rejects progress when the chapter does not belong to the book', function () {
    $otherBook = Book::factory()->published()->create();

    $this->withToken($this->token)->putJson('/api/v1/progress', [
        'book_id' => $otherBook->id,
        'chapter_id' => $this->chapterOne->id,
        'mode' => 'read',
        'position_value' => 10,
        'progress_percent' => 1,
    ])->assertStatus(422)
        ->assertJsonValidationErrors(['chapter_id']);
});

it('keeps the newest progress on a sync conflict', function () {
    $older = now()->subHour()->toIso8601String();
    $newer = now()->toIso8601String();

    $this->withToken($this->token)->putJson('/api/v1/progress', [
        'book_id' => $this->book->id, 'chapter_id' => $this->chapterTwo->id,
        'mode' => 'listen', 'position_value' => 900, 'progress_percent' => 80,
        'client_updated_at' => $newer,
    ])->assertOk();

    $this->withToken($this->token)->putJson('/api/v1/progress', [
        'book_id' => $this->book->id, 'chapter_id' => $this->chapterOne->id,
        'mode' => 'listen', 'position_value' => 30, 'progress_percent' => 5,
        'client_updated_at' => $older,
    ])->assertOk()
        ->assertJsonPath('meta.applied', false)
        ->assertJsonPath('data.position_value', 900);
});

it('returns read position as paragraph and offset', function () {
    $this->withToken($this->token)->putJson('/api/v1/progress', [
        'book_id' => $this->book->id, 'chapter_id' => $this->chapterOne->id,
        'mode' => 'read', 'position_value' => 120045, 'progress_percent' => 10,
    ])->assertOk();

    $this->withToken($this->token)->getJson('/api/v1/progress?book_id='.$this->book->id)
        ->assertOk()
        ->assertJsonPath('data.0.read_position_parts.paragraph', 1)
        ->assertJsonPath('data.0.read_position_parts.offset', 20045);
});

it('updates the library status automatically from progress', function () {
    $this->withToken($this->token)->putJson('/api/v1/progress', [
        'book_id' => $this->book->id, 'chapter_id' => $this->chapterOne->id,
        'mode' => 'read', 'position_value' => 100, 'progress_percent' => 12,
    ])->assertOk();

    $this->withToken($this->token)->getJson('/api/v1/library')
        ->assertOk()
        ->assertJsonPath('data.0.library_status', LibraryStatus::Reading->value)
        ->assertJsonPath('data.0.book.slug', 'buku-uji');
});

it('saves, filters and removes library entries', function () {
    $this->withToken($this->token)->postJson('/api/v1/library', [
        'book_id' => $this->book->id,
        'is_favorite' => true,
    ])->assertOk()->assertJsonPath('data.is_favorite', true);

    $this->withToken($this->token)->getJson('/api/v1/library?status=favorites')
        ->assertOk()->assertJsonCount(1, 'data');

    $this->withToken($this->token)->deleteJson("/api/v1/library/{$this->book->id}")->assertOk();

    $this->withToken($this->token)->getJson('/api/v1/library')->assertOk()->assertJsonCount(0, 'data');
});

it('creates and deletes bookmarks', function () {
    $created = $this->withToken($this->token)->postJson('/api/v1/bookmarks', [
        'chapter_id' => $this->chapterOne->id,
        'position_value' => 4021,
        'note' => 'Bagian bagus',
    ])->assertStatus(201)->json('data');

    $this->withToken($this->token)->getJson('/api/v1/bookmarks')->assertOk()->assertJsonCount(1, 'data');

    $this->withToken($this->token)->deleteJson('/api/v1/bookmarks/'.$created['id'])->assertOk();

    $this->withToken($this->token)->getJson('/api/v1/bookmarks')->assertOk()->assertJsonCount(0, 'data');
});

it('does not let another user delete my bookmark', function () {
    $mine = Bookmark::factory()->create([
        'user_id' => $this->user->id,
        'chapter_id' => $this->chapterOne->id,
    ]);

    $other = User::factory()->create();
    $otherToken = $other->createToken('other')->plainTextToken;

    $this->withToken($otherToken)->deleteJson('/api/v1/bookmarks/'.$mine->id)->assertStatus(403);
});
