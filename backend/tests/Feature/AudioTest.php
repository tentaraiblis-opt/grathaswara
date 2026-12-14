<?php

use App\Enums\AudioStatus;
use App\Models\User;
use App\Modules\Audio\Jobs\ProcessChapterAudio;
use App\Modules\Audio\Services\AudioStorage;
use App\Modules\Catalog\Models\Book;
use App\Modules\Catalog\Models\Chapter;
use App\Modules\Catalog\Models\ChapterAudio;
use App\Modules\Identity\Models\Role;
use App\Support\TestAudio;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    Storage::fake('local');
    config()->set('media.audio_disk', 'local');

    $this->user = User::factory()->create();
    $this->token = $this->user->createToken('test')->plainTextToken;

    $this->book = Book::factory()->published()->create();
    $this->chapter = Chapter::factory()->published()->create([
        'book_id' => $this->book->id,
        'chapter_number' => 1,
    ]);
});

it('returns a short-lived signed url for a ready audio', function () {
    Storage::disk('local')->put('books/1/chapters/1/audio-main.wav', 'fake-audio');
    $audio = ChapterAudio::factory()->ready()->create([
        'chapter_id' => $this->chapter->id,
        'storage_key' => 'books/1/chapters/1/audio-main.wav',
        'duration_seconds' => 300,
    ]);

    $response = $this->withToken($this->token)->postJson("/api/v1/chapters/{$this->chapter->id}/audio-access")
        ->assertOk();

    $response->assertJsonPath('data.duration_seconds', 300)
        ->assertJsonPath('data.chapter.book_title', $this->book->title);

    $url = $response->json('data.url');
    expect($url)->toContain('signature=');

    expect($audio->fresh()->status)->toBe(AudioStatus::Ready);
});

it('refuses audio access when no audio is ready', function () {
    $this->withToken($this->token)->postJson("/api/v1/chapters/{$this->chapter->id}/audio-access")
        ->assertStatus(409)
        ->assertJsonPath('code', 'AUDIO_NOT_READY');
});

it('rejects a tampered or expired stream signature', function () {
    $audio = ChapterAudio::factory()->ready()->create(['chapter_id' => $this->chapter->id]);
    $storage = app(AudioStorage::class);

    $this->getJson("/api/v1/audio/{$audio->id}/stream")->assertStatus(403);

    $url = $storage->signedStreamUrl($audio);
    $this->getJson($url.'0')->assertStatus(403);

    $expired = now()->subMinute()->getTimestamp();
    $this->getJson("/api/v1/audio/{$audio->id}/stream?expires={$expired}&signature={$storage->streamSignature($audio->id, $expired)}")
        ->assertStatus(403);
});

it('streams audio with http range support', function () {
    $content = str_repeat('ABCDEFGHIJ', 100); // 1000 bytes
    Storage::disk('local')->put('books/1/chapters/1/audio-main.wav', $content);

    $audio = ChapterAudio::factory()->ready()->create([
        'chapter_id' => $this->chapter->id,
        'storage_key' => 'books/1/chapters/1/audio-main.wav',
        'mime_type' => 'audio/wav',
    ]);

    $url = app(AudioStorage::class)->signedStreamUrl($audio);

    $full = $this->get($url);
    $full->assertOk();
    expect($full->headers->get('Accept-Ranges'))->toBe('bytes');

    $range = $this->get($url, ['Range' => 'bytes=100-199']);
    $range->assertStatus(206);
    expect($range->headers->get('Content-Range'))->toBe('bytes 100-199/1000');
});

it('marks audio responses immutable and revalidates them with 304', function () {
    $content = str_repeat('ABCDEFGHIJ', 100); // 1000 bytes
    $checksum = hash('sha256', $content);
    Storage::disk('local')->put('books/1/chapters/1/audio-main.wav', $content);

    $audio = ChapterAudio::factory()->ready()->create([
        'chapter_id' => $this->chapter->id,
        'storage_key' => 'books/1/chapters/1/audio-main.wav',
        'mime_type' => 'audio/wav',
        'file_size' => 1000,
        'checksum' => $checksum,
    ]);

    $url = app(AudioStorage::class)->signedStreamUrl($audio);

    $first = $this->get($url)->assertOk();
    $etag = '"'.$checksum.'"';

    expect($first->headers->get('ETag'))->toBe($etag)
        ->and($first->headers->get('Last-Modified'))->not->toBeNull();

    // Symfony normalises the directive order, so assert on the directives.
    $cacheControl = (string) $first->headers->get('Cache-Control');
    expect($cacheControl)->toContain('immutable')->toContain('private')->toMatch('/max-age=\d+/');

    // max-age never outlives the signed URL.
    preg_match('/max-age=(\d+)/', $cacheControl, $m);
    expect((int) $m[1])->toBeLessThanOrEqual((int) config('media.audio_url_ttl_minutes') * 60);

    $second = $this->get($url, ['If-None-Match' => $etag]);
    $second->assertStatus(304);
    expect($second->headers->get('ETag'))->toBe($etag);

    // A range request is a partial read: it must still send bytes.
    $this->get($url, ['Range' => 'bytes=0-9', 'If-None-Match' => $etag])
        ->assertStatus(206)
        ->assertHeader('Content-Range', 'bytes 0-9/1000');
});

it('revalidates audio with if-modified-since', function () {
    Storage::disk('local')->put('books/1/chapters/1/audio-main.wav', str_repeat('A', 64));

    $audio = ChapterAudio::factory()->ready()->create([
        'chapter_id' => $this->chapter->id,
        'storage_key' => 'books/1/chapters/1/audio-main.wav',
        'mime_type' => 'audio/wav',
    ]);

    $url = app(AudioStorage::class)->signedStreamUrl($audio);
    $lastModified = $this->get($url)->assertOk()->headers->get('Last-Modified');

    $this->get($url, ['If-Modified-Since' => $lastModified])->assertStatus(304);
});

it('validates the uploaded audio file on the server', function () {
    Queue::fake();
    $admin = User::factory()->create();
    $admin->roles()->attach(Role::query()->where('name', 'super_admin')->value('id'));

    $this->actingAs($admin)->post("/admin/chapters/{$this->chapter->id}/audio", [
        'audio' => UploadedFile::fake()->createWithContent('catatan.pdf', '%PDF-1.4 not audio'),
    ])->assertSessionHasErrors('audio');

    $this->actingAs($admin)->post("/admin/chapters/{$this->chapter->id}/audio", [
        'audio' => UploadedFile::fake()->createWithContent('bab-1.wav', TestAudio::wav(1)),
    ])->assertRedirect();

    Queue::assertPushed(ProcessChapterAudio::class);

    $audio = ChapterAudio::query()->where('chapter_id', $this->chapter->id)->first();

    expect($audio)->not->toBeNull()
        ->and($audio->storage_key)->toStartWith("books/{$this->book->id}/chapters/{$this->chapter->id}/audio-main")
        ->and($audio->checksum)->toHaveLength(64);
});

it('rejects audio that breaks the size limit', function () {
    config()->set('media.audio_max_kb', 4); // 4 KB limit

    $admin = User::factory()->create();
    $admin->roles()->attach(Role::query()->where('name', 'super_admin')->value('id'));

    $this->actingAs($admin)->post("/admin/chapters/{$this->chapter->id}/audio", [
        'audio' => UploadedFile::fake()->createWithContent('besar.wav', TestAudio::wav(2)),
    ])->assertSessionHasErrors('audio');

    expect(ChapterAudio::query()->count())->toBe(0);
});

it('marks audio ready when the processing job reads its metadata', function () {
    $wav = UploadedFile::fake()->createWithContent('bab.wav', TestAudio::wav(2));

    $admin = User::factory()->create();
    $admin->roles()->attach(Role::query()->where('name', 'super_admin')->value('id'));

    $this->actingAs($admin)->post("/admin/chapters/{$this->chapter->id}/audio", ['audio' => $wav])->assertRedirect();

    $audio = ChapterAudio::query()->where('chapter_id', $this->chapter->id)->latest('id')->first();

    expect($audio->status)->toBe(AudioStatus::Ready)
        ->and($audio->duration_seconds)->toBeGreaterThanOrEqual(1);
});
