<?php

namespace App\Modules\Audio\Services;

use App\Enums\AudioStatus;
use App\Modules\Audio\Jobs\ProcessChapterAudio;
use App\Modules\Catalog\Models\Chapter;
use App\Modules\Catalog\Models\ChapterAudio;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class AudioStorage
{
    public function diskName(): string
    {
        return (string) config('media.audio_disk');
    }

    public function disk()
    {
        return Storage::disk($this->diskName());
    }

    /**
     * Validate nothing here: the request already did. This method stores the
     * file under a private key and queues metadata processing.
     *
     * @param  array<string, mixed>  $meta
     */
    public function store(Chapter $chapter, UploadedFile $file, array $meta = []): ChapterAudio
    {
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'm4a');

        if (! in_array($extension, config('media.audio_extensions'), true)) {
            throw new RuntimeException('Ekstensi audio tidak diizinkan.');
        }

        $key = sprintf('books/%d/chapters/%d/audio-main.%s', $chapter->book_id, $chapter->id, $extension);
        $checksum = hash_file('sha256', $file->getRealPath()) ?: null;
        $size = $file->getSize();
        $mime = $file->getMimeType();

        $this->disk()->put($key, $file->get(), ['visibility' => 'private']);

        $audio = ChapterAudio::query()->create([
            'chapter_id' => $chapter->id,
            'storage_key' => $key,
            'source_type' => $meta['source_type'] ?? 'human_narration',
            'mime_type' => $mime,
            'file_size' => $size,
            'checksum' => $checksum,
            'status' => AudioStatus::Processing,
            'tts_provider' => $meta['tts_provider'] ?? null,
            'voice_id' => $meta['voice_id'] ?? null,
            'language' => $meta['language'] ?? $chapter->book->language,
            'model_version' => $meta['model_version'] ?? null,
        ]);

        // Older versions stay in storage but are archived so `audio` returns one row.
        ChapterAudio::query()
            ->where('chapter_id', $chapter->id)
            ->whereKeyNot($audio->id)
            ->where('status', '!=', AudioStatus::Archived->value)
            ->update(['status' => AudioStatus::Archived->value]);

        ProcessChapterAudio::dispatch($audio->id);

        return $audio;
    }

    /**
     * Short-lived URL to our own stream endpoint.
     *
     * The signature is an HMAC over the audio id and expiry, not a host-bound
     * Laravel signed URL. That keeps the URL valid behind the SPA proxy, a CDN
     * or a native client that resolves it against its API base URL.
     */
    public function signedStreamUrl(ChapterAudio $audio): string
    {
        $expires = now()->addMinutes((int) config('media.audio_url_ttl_minutes', 10))->getTimestamp();

        return route('api.audio.stream', ['audio' => $audio->id], false)
            .'?expires='.$expires.'&signature='.$this->streamSignature($audio->id, $expires);
    }

    public function streamSignature(int $audioId, int $expires): string
    {
        return hash_hmac('sha256', "audio-stream:{$audioId}:{$expires}", (string) config('app.key'));
    }

    public function isValidStreamSignature(int $audioId, ?int $expires, ?string $signature): bool
    {
        if ($expires === null || $signature === null) {
            return false;
        }

        if ($expires < now()->getTimestamp()) {
            return false;
        }

        return hash_equals($this->streamSignature($audioId, $expires), $signature);
    }

    /**
     * Presigned object URL. The cache headers travel with the S3 signature so
     * the object response is immutable for the remaining URL lifetime.
     */
    public function temporaryStorageUrl(ChapterAudio $audio, ?int $maxAge = null): string
    {
        $ttl = (int) config('media.audio_url_ttl_minutes', 10);
        $maxAge ??= $ttl * 60;

        return $this->disk()->temporaryUrl(
            $audio->storage_key,
            now()->addMinutes($ttl),
            [
                'ResponseCacheControl' => "private, max-age={$maxAge}, immutable",
                'ResponseContentType' => $audio->mime_type ?: 'audio/mp4',
            ],
        );
    }

    public function archive(ChapterAudio $audio): void
    {
        $audio->update(['status' => AudioStatus::Archived]);
    }

    public function deleteFile(ChapterAudio $audio): void
    {
        if (Str::startsWith($audio->storage_key, 'books/')) {
            $this->disk()->delete($audio->storage_key);
        }
    }
}
