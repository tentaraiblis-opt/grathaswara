<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * Public media (covers, avatars) are served from a CDN in production and from
 * the local public disk in development. Audio never goes through this class:
 * chapter audio is always private and short-lived signed.
 */
class MediaUrl
{
    public static function public(?string $key): ?string
    {
        if ($key === null || $key === '') {
            return null;
        }

        $cdn = config('media.cdn_url');

        if ($cdn) {
            return rtrim($cdn, '/').'/'.ltrim($key, '/');
        }

        // Same-origin relative URL: works behind the SPA proxy, the Docker web
        // container and HTTPS without leaking an internal http:// host.
        if (config('media.public_disk') === 'public') {
            return '/storage/'.ltrim($key, '/');
        }

        return Storage::disk(config('media.public_disk'))->url($key);
    }
}
