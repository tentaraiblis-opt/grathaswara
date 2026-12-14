<?php

namespace App\Enums;

enum ProgressMode: string
{
    case Read = 'read';
    case Listen = 'listen';

    public function label(): string
    {
        return match ($this) {
            self::Read => 'Baca',
            self::Listen => 'Dengar',
        };
    }

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_map(fn (self $c) => $c->value, self::cases());
    }
}
