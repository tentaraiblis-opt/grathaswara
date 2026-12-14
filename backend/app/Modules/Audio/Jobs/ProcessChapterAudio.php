<?php

namespace App\Modules\Audio\Jobs;

use App\Enums\AudioStatus;
use App\Modules\Audio\Services\AudioStorage;
use App\Modules\Catalog\Models\ChapterAudio;
use getID3;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Reads duration/bitrate/codec, optionally normalises the file to AAC mono with
 * ffmpeg, then marks the audio ready or failed. Safe to retry.
 */
class ProcessChapterAudio implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 3;

    public int $backoff = 15;

    public function __construct(public int $audioId) {}

    public function handle(AudioStorage $storage): void
    {
        /** @var ChapterAudio|null $audio */
        $audio = ChapterAudio::query()->find($this->audioId);

        if ($audio === null) {
            return;
        }

        $audio->update(['status' => AudioStatus::Processing, 'error_message' => null]);

        $disk = $storage->disk();
        $temporary = tempnam(sys_get_temp_dir(), 'chapter-audio-');

        try {
            if (! $disk->exists($audio->storage_key)) {
                throw new \RuntimeException('File audio tidak ditemukan di object storage.');
            }

            file_put_contents($temporary, $disk->get($audio->storage_key));

            $getID3 = new getID3;
            $info = $getID3->analyze($temporary);
            $duration = (int) round((float) ($info['playtime_seconds'] ?? 0));
            $bitrate = isset($info['bitrate']) ? (int) round($info['bitrate'] / 1000) : null;

            if ($duration <= 0) {
                throw new \RuntimeException('Durasi audio tidak dapat dibaca.');
            }

            $this->normaliseIfPossible($audio, $temporary, $storage);

            $audio->update([
                'duration_seconds' => $duration,
                'bitrate' => $bitrate,
                'file_size' => $disk->size($audio->storage_key) ?: $audio->file_size,
                'status' => AudioStatus::Ready,
                'processed_at' => now(),
                'error_message' => null,
            ]);
        } catch (Throwable $e) {
            Log::warning('Audio processing failed', ['audio_id' => $audio->id, 'error' => $e->getMessage()]);

            $audio->update([
                'status' => AudioStatus::Failed,
                'error_message' => $e->getMessage(),
            ]);

            throw $e;
        } finally {
            @unlink($temporary);
        }
    }

    /**
     * Optional normalisation: only runs when FFMPEG_PATH is set and the binary
     * is executable. Without it the uploaded file is used as-is.
     */
    private function normaliseIfPossible(ChapterAudio $audio, string $source, AudioStorage $storage): void
    {
        $ffmpeg = config('media.ffmpeg_path');

        if (! $ffmpeg || ! is_executable($ffmpeg)) {
            return;
        }

        $output = tempnam(sys_get_temp_dir(), 'chapter-audio-aac-').'.m4a';

        $result = Process::timeout(300)->run([
            $ffmpeg, '-y', '-i', $source, '-ac', '1', '-c:a', 'aac', '-b:a', '96k', $output,
        ]);

        if (! $result->successful() || ! file_exists($output) || filesize($output) === 0) {
            @unlink($output);

            return;
        }

        Storage::disk($storage->diskName())->put(
            $audio->storage_key,
            file_get_contents($output),
            ['visibility' => 'private'],
        );

        @unlink($output);

        $audio->mime_type = 'audio/mp4';
    }
}
