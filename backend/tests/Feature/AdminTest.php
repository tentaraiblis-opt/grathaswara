<?php

use App\Enums\ContentStatus;
use App\Models\User;
use App\Modules\Catalog\Models\Author;
use App\Modules\Catalog\Models\Book;
use App\Modules\Catalog\Models\Chapter;
use App\Modules\Catalog\Models\Genre;
use App\Modules\Identity\Models\Role;
use App\Modules\System\Models\AuditLog;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);

    $this->superAdmin = User::factory()->create();
    $this->superAdmin->roles()->attach(Role::query()->where('name', 'super_admin')->value('id'));

    $this->editor = User::factory()->create();
    $this->editor->roles()->attach(Role::query()->where('name', 'editor')->value('id'));

    $this->author = Author::factory()->create();
    $this->genre = Genre::factory()->create();
});

it('shows the admin login page', function () {
    $this->get('/admin/login')->assertOk()->assertSee('Panel Admin');
});

it('blocks users without an admin role', function () {
    $reader = User::factory()->create();

    $this->actingAs($reader)->get('/admin')->assertForbidden();
});

it('logs an admin in and out', function () {
    $this->post('/admin/login', [
        'email' => $this->superAdmin->email,
        'password' => 'password',
    ])->assertRedirect('/admin');

    $this->assertAuthenticatedAs($this->superAdmin);

    $this->post('/admin/logout')->assertRedirect('/admin/login');
    $this->assertGuest();
});

it('renders the dashboard for an admin', function () {
    $this->actingAs($this->superAdmin)->get('/admin')->assertOk();
});

it('creates a book with genres and writes an audit entry', function () {
    $response = $this->actingAs($this->superAdmin)->post('/admin/books', [
        'title' => 'Buku Baru dari Admin',
        'author_id' => $this->author->id,
        'synopsis' => '<p>Sinopsis baru.</p>',
        'genres' => [$this->genre->id],
        'age_rating' => 13,
        'is_completed' => false,
    ]);

    $book = Book::query()->where('title', 'Buku Baru dari Admin')->first();

    expect($book)->not->toBeNull()
        ->and($book->status)->toBe(ContentStatus::Draft)
        ->and($book->genres)->toHaveCount(1);

    $response->assertRedirect('/admin/books/'.$book->id.'/edit');

    expect(AuditLog::query()->where('action', 'book.created')->where('target_id', $book->id)->exists())->toBeTrue();
});

it('sanitises chapter html and counts words', function () {
    $book = Book::factory()->create(['author_id' => $this->author->id]);

    $this->actingAs($this->superAdmin)->post("/admin/books/{$book->id}/chapters", [
        'title' => 'Bab dengan skrip',
        'chapter_number' => 1,
        'content_html' => '<p>Halo <strong>dunia</strong></p><script>alert(1)</script><img src="x" onerror="alert(2)">',
        'is_free' => true,
    ])->assertRedirect();

    $chapter = Chapter::query()->where('book_id', $book->id)->firstOrFail();

    expect($chapter->content_html)->toContain('<strong>dunia</strong>')
        ->and($chapter->content_html)->not->toContain('<script')
        ->and($chapter->content_html)->not->toContain('onerror')
        ->and($chapter->word_count)->toBeGreaterThan(0);
});

it('lets an editor edit chapters but not publish books', function () {
    $book = Book::factory()->create(['author_id' => $this->author->id]);

    $this->actingAs($this->editor)->post("/admin/books/{$book->id}/chapters", [
        'title' => 'Bab editor',
        'chapter_number' => 1,
        'content_html' => '<p>Isi.</p>',
    ])->assertRedirect();

    $this->actingAs($this->editor)->post("/admin/publications/books/{$book->id}", [
        'status' => 'published',
    ])->assertForbidden();

    // The same editor can still update the book itself.
    $this->actingAs($this->editor)->put("/admin/books/{$book->id}", [
        'title' => 'Judul editor',
        'author_id' => $this->author->id,
    ])->assertRedirect();
});

it('publishes a book only after it has a published chapter', function () {
    $book = Book::factory()->create(['author_id' => $this->author->id]);

    $this->actingAs($this->superAdmin)->post("/admin/publications/books/{$book->id}", [
        'status' => 'published',
    ])->assertSessionHas('error');

    $chapter = Chapter::factory()->published()->create(['book_id' => $book->id, 'chapter_number' => 1]);

    $this->actingAs($this->superAdmin)->post("/admin/publications/books/{$book->id}", [
        'status' => 'published',
    ])->assertRedirect();

    expect($book->fresh()->status)->toBe(ContentStatus::Published)
        ->and($chapter->fresh()->status)->toBe(ContentStatus::Published);
});

it('schedules a book in the future', function () {
    $book = Book::factory()->create(['author_id' => $this->author->id]);

    $this->actingAs($this->superAdmin)->post("/admin/publications/books/{$book->id}", [
        'status' => 'scheduled',
        'published_at' => now()->addDays(3)->toDateTimeString(),
    ])->assertRedirect();

    expect($book->fresh()->status)->toBe(ContentStatus::Scheduled)
        ->and($book->fresh()->published_at->isFuture())->toBeTrue();

    // Guests and readers must not see a scheduled book.
    auth()->logout();
    $this->actingAs(User::factory()->create());
    $this->getJson('/api/v1/books/'.$book->slug)->assertStatus(404);
});

it('reorders chapters safely', function () {
    $book = Book::factory()->create(['author_id' => $this->author->id]);
    $first = Chapter::factory()->create(['book_id' => $book->id, 'chapter_number' => 1]);
    $second = Chapter::factory()->create(['book_id' => $book->id, 'chapter_number' => 2]);

    $this->actingAs($this->superAdmin)->post("/admin/books/{$book->id}/chapters/reorder", [
        'ids' => [$second->id, $first->id],
    ])->assertRedirect();

    expect($second->fresh()->chapter_number)->toBe(1)
        ->and($first->fresh()->chapter_number)->toBe(2);
});

it('updates role permissions and always keeps super admin complete', function () {
    $moderator = Role::query()->where('name', 'moderator')->first();

    $this->actingAs($this->superAdmin)->put("/admin/roles/{$moderator->id}", [
        'permissions' => ['books.view', 'comments.moderate'],
    ])->assertRedirect();

    expect($moderator->fresh()->permissions->pluck('name')->all())
        ->toEqualCanonicalizing(['books.view', 'comments.moderate']);

    $super = Role::query()->where('name', 'super_admin')->first();

    $this->actingAs($this->superAdmin)->put("/admin/roles/{$super->id}", [
        'permissions' => ['books.view'],
    ])->assertSessionHas('error');

    expect($super->fresh()->permissions->count())->toBeGreaterThan(1);
});

it('records an audit log for user role changes', function () {
    $user = User::factory()->create();

    $this->actingAs($this->superAdmin)->put("/admin/users/{$user->id}", [
        'status' => 'active',
        'roles' => ['analyst'],
    ])->assertRedirect();

    expect($user->fresh()->hasRole('analyst'))->toBeTrue()
        ->and(AuditLog::query()->where('action', 'user.updated')->exists())->toBeTrue();
});
