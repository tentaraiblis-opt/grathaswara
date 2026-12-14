<?php

return [
    /*
    | Public media (book covers, author avatars).
    */
    'public_disk' => env('MEDIA_PUBLIC_DISK', 'public'),
    'cdn_url' => env('MEDIA_CDN_URL'),

    /*
    | Private audio storage. S3-compatible in every environment by default.
    */
    'audio_disk' => env('AUDIO_DISK', 's3'),
    'audio_max_kb' => (int) env('AUDIO_MAX_KB', 204800), // 200 MB
    'audio_mime_types' => [
        'audio/mpeg', 'audio/mp4', 'audio/m4a', 'audio/x-m4a', 'audio/aac', 'audio/ogg', 'audio/wav', 'audio/x-wav',
    ],
    'audio_extensions' => ['mp3', 'm4a', 'aac', 'ogg', 'wav'],

    /*
    | Signed URL lifetime in minutes. Short on purpose.
    */
    'audio_url_ttl_minutes' => (int) env('AUDIO_URL_TTL_MINUTES', 10),

    /*
    | Requests per minute per user/IP for audio-access and audio streaming.
    | Raise it only for load testing or a CDN front: one listener needs a few
    | requests per chapter, so 120 is generous for a single person.
    */
    'audio_rate_limit' => (int) env('AUDIO_RATE_LIMIT', 120),

    /*
    | Optional ffmpeg binary for normalising uploads to AAC mono.
    */
    'ffmpeg_path' => env('FFMPEG_PATH'),
];
