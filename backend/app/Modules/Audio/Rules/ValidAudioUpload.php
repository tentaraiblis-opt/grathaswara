<?php

namespace App\Modules\Audio\Rules;

use Closure;
use getID3;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/**
 * Server-side audio validation that does not trust the client:
 *  1. extension allowlist
 *  2. real MIME sniffing of the file content
 *  3. the file must parse as audio (getID3)
 *  4. size limit from config
 */
class ValidAudioUpload implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile) {
            $fail('File audio tidak valid.');

            return;
        }

        if (! $value->isValid()) {
            $fail('Upload gagal. Coba lagi.');

            return;
        }

        $extension = strtolower($value->getClientOriginalExtension());

        if (! in_array($extension, config('media.audio_extensions'), true)) {
            $fail('Ekstensi file harus salah satu dari: '.implode(', ', config('media.audio_extensions')).'.');

            return;
        }

        $maxBytes = (int) config('media.audio_max_kb') * 1024;

        if ($value->getSize() > $maxBytes) {
            $fail('Ukuran audio maksimal '.round($maxBytes / 1024 / 1024).' MB.');

            return;
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($value->getRealPath()) ?: '';

        $getID3 = new getID3;
        $info = @$getID3->analyze($value->getRealPath());
        $hasAudioStream = isset($info['audio']) || (isset($info['playtime_seconds']) && $info['playtime_seconds'] > 0);

        if (! $hasAudioStream) {
            $fail('File ini tidak dikenali sebagai audio yang valid.');

            return;
        }

        $mimeAllowed = in_array($mime, config('media.audio_mime_types'), true)
            || str_starts_with($mime, 'audio/')
            || in_array($mime, ['application/ogg'], true);

        if (! $mimeAllowed) {
            $fail('Tipe file audio tidak didukung (terdeteksi: '.$mime.').');
        }
    }
}
