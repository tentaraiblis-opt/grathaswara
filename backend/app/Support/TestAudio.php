<?php

namespace App\Support;

/**
 * Builds a small valid mono WAV in memory. Used by tests and by the demo
 * seeder so there is real playable audio without binary fixtures.
 */
class TestAudio
{
    public static function wav(int $seconds, int $sampleRate = 8000): string
    {
        $samples = $sampleRate * $seconds;
        $data = '';

        for ($i = 0; $i < $samples; $i++) {
            $value = (int) (sin(2 * M_PI * 220 * $i / $sampleRate) * 500);
            $data .= pack('v', $value & 0xFFFF);
        }

        $header = 'RIFF'.pack('V', 36 + strlen($data)).'WAVEfmt ';
        $header .= pack('V', 16).pack('v', 1).pack('v', 1).pack('V', $sampleRate);
        $header .= pack('V', $sampleRate * 2).pack('v', 2).pack('v', 16);
        $header .= 'data'.pack('V', strlen($data));

        return $header.$data;
    }
}
