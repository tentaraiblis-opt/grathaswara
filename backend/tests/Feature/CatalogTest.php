<?php

use App\Enums\ContentStatus;
use App\Modules\Catalog\Models\Author;
use App\Modules\Catalog\Models\Book;
use App\Modules\Catalog\Models\Chapter;
use App\Modules\Catalog\Models\ChapterAudio;
use App\Modules\Catalog\Models\Genre;

beforeEach(function () {
    $this->author = Author::factory()->create(['name' => 'Nara Adhiswara']);
    $this->genre = Genre::factory()->create(['name' => 'Misteri', 'slug' => 'misteri']);

    $this->book = Book::factory()->published()->create([
        'author_id' => $this->author->id,
        'title' => 'Hujan di Stasiun',
        'slug' => 'hujan-di-stasiun',
        'popularity' => 99,
    ]);
    $this->book->genres()->attach($this->genre->id);

    $this->chapter = Chapter::factory()->published()->create([
        'book_id' => $this->book->id,
        'chapter_number' => 1,
        'title' => 'Stasiun yang Sepi',
        'is_free' => true,
    ]);

    $this->second = Chapter::factory()->published()->create([
        'book_id' => $this->book->id,
        'chapter_number' => 2,
        'title' => 'Kereta Terakhir',
    ]);
});

it('lists only published books with pagination metadata', function () {
    Book::factory()->create(['status' => ContentStatus::Draft, 'slug' => 'draf-rahasia']);

    $response = $this->getJson('/api/v1/books')->assertOk();

    $response->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.slug', 'hujan-di-stasiun')
        ->assertJsonPath('meta.total', 1)
        ->assertJsonStructure(['data' => [['id', 'title', 'formats' => ['text', 'audio']]], 'meta' => ['current_page', 'per_page', 'total', 'last_page']]);
});

it('filters books by genre and search term', function () {
    $other = Book::factory()->published()->create(['slug' => 'buku-lain', 'title' => 'Buku Lain']);

    $this->getJson('/api/v1/books?genre=misteri')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson('/api/v1/books?q=hujan')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson('/api/v1/books?q=tidakada')->assertOk()->assertJsonCount(0, 'data');

    expect($other->fresh())->not->toBeNull();
});

it('shows book detail with chapters and no chapter body', function () {
    $response = $this->getJson('/api/v1/books/hujan-di-stasiun')->assertOk();

    $response->assertJsonPath('data.title', 'Hujan di Stasiun')
        ->assertJsonCount(2, 'data.chapters')
        ->assertJsonPath('data.chapters.0.chapter_number', 1)
        ->assertJsonMissingPath('data.chapters.0.content_html');
});

it('returns 404 for a draft book on the public detail endpoint', function () {
    Book::factory()->create(['slug' => 'draf-buku', 'status' => ContentStatus::Draft]);

    $this->getJson('/api/v1/books/draf-buku')->assertStatus(404)
        ->assertJsonPath('code', 'NOT_FOUND');
});

it('lists chapters of a book in order', function () {
    $this->getJson("/api/v1/books/{$this->book->id}/chapters")
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.title', 'Stasiun yang Sepi');
});

it('returns chapter content after the access check', function () {
    $response = $this->getJson("/api/v1/chapters/{$this->chapter->id}")->assertOk();

    $response->assertJsonPath('data.chapter_number', 1)
        ->assertJsonStructure(['data' => ['content_html', 'navigation' => ['next']]]);

    expect($response->json('data.content_html'))->toContain('<p>');
});

it('hides unpublished chapters from readers', function () {
    $draft = Chapter::factory()->create([
        'book_id' => $this->book->id,
        'chapter_number' => 9,
        'status' => ContentStatus::Draft,
    ]);

    $this->getJson("/api/v1/chapters/{$draft->id}")->assertStatus(403)
        ->assertJsonPath('code', 'CHAPTER_LOCKED');
});

it('blocks a locked chapter when entitlement enforcement is on', function () {
    config()->set('features.entitlement_enforcement', true);

    $locked = Chapter::factory()->published()->create([
        'book_id' => $this->book->id,
        'chapter_number' => 5,
        'is_free' => false,
    ]);

    $this->getJson("/api/v1/chapters/{$locked->id}")->assertStatus(403)
        ->assertJsonPath('code', 'CHAPTER_LOCKED');
});

it('lists genres with published book counts', function () {
    $this->getJson('/api/v1/genres')->assertOk()
        ->assertJsonPath('data.0.slug', 'misteri')
        ->assertJsonPath('data.0.books_count', 1);
});

it('searches books by title and author', function () {
    $this->getJson('/api/v1/search?q=hujan')->assertOk()
        ->assertJsonCount(1, 'data.books');

    $this->getJson('/api/v1/search?q=nara')->assertOk()
        ->assertJsonCount(1, 'data.authors');
});

it('serves the home payload', function () {
    ChapterAudio::factory()->ready()->create(['chapter_id' => $this->chapter->id]);

    $this->getJson('/api/v1/home')->assertOk()
        ->assertJsonStructure(['data' => ['featured', 'newest', 'popular', 'genres']]);
});
