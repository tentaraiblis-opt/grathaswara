<?php

namespace App\Enums;

enum AudioSourceType: string
{
    case HumanNarration = 'human_narration';
    case GeneratedTts = 'generated_tts';

    public function label(): string
    {
        return match ($this) {
            self::HumanNarration => 'Narasi manusia',
            self::GeneratedTts => 'TTS',
        };
    }

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_map(fn (self $c) => $c->value, self::cases());
    }
}
