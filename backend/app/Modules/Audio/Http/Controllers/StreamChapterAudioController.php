<?php

namespace App\Modules\Audio\Http\Controllers;

use App\Enums\AudioStatus;
use App\Modules\Audio\Services\AudioStorage;
use App\Modules\Catalog\Models\ChapterAudio;
use App\Modules\Commerce\Services\EntitlementService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Private audio delivery.
 *
 * - The URL is signed with a short-lived HMAC (see AudioStorage::signedStreamUrl).
 * - Access is checked again on every request, including after expiry.
 * - HTTP Range is honoured so seeking works.
 * - With an S3 disk we redirect to a private presigned URL (S3 handles Range).
 *
 * Caching: a chapter audio file never changes in place (a new upload archives the
 * old row and writes a new key), so the response is marked immutable and carries
 * a strong ETag and Last-Modified. `max-age` is capped at the remaining lifetime
 * of the signed URL: after the URL expires the capability is gone, so a cached
 * copy must not outlive it. That cap keeps the browser from keeping audio past
 * the signed window while still removing repeat range requests.
 */
class StreamChapterAudioController
{
    public function __invoke(Request $request, ChapterAudio $audio, EntitlementService $entitlements, AudioStorage $storage)
    {
        abort_unless(
            $storage->isValidStreamSignature($audio->id, $request->integer('expires') ?: null, $request->string('signature')->toString() ?: null),
            403,
            'URL audio kedaluwarsa atau tidak valid.'
        );

        if ($audio->status !== AudioStatus::Ready) {
            abort(409, 'Audio belum siap.');
        }

        $chapter = $audio->chapter()->with('book')->firstOrFail();

        if (! $entitlements->canAccessChapter($request->user(), $chapter)) {
            abort(403, 'Anda tidak memiliki akses ke audio ini.');
        }

        $maxAge = $this->maxAge($request);

        $diskName = $storage->diskName();

        if ($diskName === 's3') {
            return redirect()->away($storage->temporaryStorageUrl($audio, $maxAge));
        }

        $disk = Storage::disk($diskName);

        if (! $disk->exists($audio->storage_key)) {
            abort(404, 'File audio tidak ditemukan.');
        }

        return $this->streamWithRange($request, $disk, $audio, $maxAge);
    }

    /**
     * Seconds a client may reuse the response: the remaining signed-URL lifetime.
     */
    private function maxAge(Request $request): int
    {
        $expiresAt = $request->integer('expires')
            ?: now()->addMinutes((int) config('media.audio_url_ttl_minutes', 10))->getTimestamp();

        return max(0, $expiresAt - now()->getTimestamp());
    }

    private function streamWithRange(Request $request, $disk, ChapterAudio $audio, int $maxAge): StreamedResponse|Response
    {
        $path = $disk->path($audio->storage_key);
        $size = filesize($path);
        $mtime = (int) filemtime($path);
        $mime = $audio->mime_type ?: 'audio/mp4';
        $headers = $this->cacheHeaders($audio, $size, $mtime, $maxAge);

        // Revalidation: only a full-body request can be answered with 304. A
        // Range request is a partial read and must still carry bytes.
        if (! $request->headers->has('Range') && $this->isNotModified($request, $headers['ETag'], $mtime)) {
            return response()->noContent(304)->withHeaders($headers);
        }

        $range = $request->header('Range');

        if ($range && preg_match('/bytes=(\d*)-(\d*)/', $range, $m)) {
            $start = $m[1] === '' ? max(0, $size - (int) $m[2]) : (int) $m[1];
            $end = ($m[1] !== '' && $m[2] !== '') ? (int) $m[2] : $size - 1;
            $end = min($end, $size - 1);
            $length = max(0, $end - $start + 1);

            abort_if($start > $end || $start >= $size, 416, 'Range tidak valid.', [
                'Content-Range' => "bytes */{$size}",
            ]);

            return response()->stream(function () use ($path, $start, $length) {
                $handle = fopen($path, 'rb');
                fseek($handle, $start);
                $remaining = $length;

                while ($remaining > 0 && ! feof($handle)) {
                    $chunk = fread($handle, min(8192, $remaining));
                    if ($chunk === false) {
                        break;
                    }
                    echo $chunk;
                    $remaining -= strlen($chunk);
                    flush();
                }

                fclose($handle);
            }, 206, $headers + [
                'Content-Type' => $mime,
                'Content-Length' => (string) $length,
                'Content-Range' => "bytes {$start}-{$end}/{$size}",
            ]);
        }

        return response()->stream(function () use ($path) {
            $handle = fopen($path, 'rb');
            while (! feof($handle)) {
                echo fread($handle, 8192);
                flush();
            }
            fclose($handle);
        }, 200, $headers + [
            'Content-Type' => $mime,
            'Content-Length' => (string) $size,
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function cacheHeaders(ChapterAudio $audio, int $size, int $mtime, int $maxAge): array
    {
        // The checksum identifies the file content. Fall back to size+mtime for
        // rows stored before checksums were recorded.
        $opaque = $audio->checksum ?: sha1($size.'-'.$mtime);

        return [
            'ETag' => '"'.$opaque.'"',
            'Last-Modified' => gmdate('D, d M Y H:i:s', $mtime).' GMT',
            'Cache-Control' => sprintf('private, max-age=%d, immutable', $maxAge),
            'Accept-Ranges' => 'bytes',
            'X-Content-Type-Options' => 'nosniff',
        ];
    }

    private function isNotModified(Request $request, string $etag, int $mtime): bool
    {
        $ifNoneMatch = trim((string) $request->headers->get('If-None-Match'));

        if ($ifNoneMatch !== '') {
            foreach (explode(',', $ifNoneMatch) as $candidate) {
                $candidate = trim($candidate);

                if ($candidate === '*' || ltrim($candidate, 'W/') === $etag) {
                    return true;
                }
            }

            return false;
        }

        $ifModifiedSince = $request->headers->get('If-Modified-Since');

        if ($ifModifiedSince) {
            $since = strtotime($ifModifiedSince);

            return $since !== false && $mtime <= $since;
        }

        return false;
    }
}
