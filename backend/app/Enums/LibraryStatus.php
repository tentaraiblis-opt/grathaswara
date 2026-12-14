<?php

namespace App\Enums;

enum LibraryStatus: string
{
    case Saved = 'saved';
    case Reading = 'reading';
    case Listening = 'listening';
    case Finished = 'finished';

    public function label(): string
    {
        return match ($this) {
            self::Saved => 'Disimpan',
            self::Reading => 'Sedang dibaca',
            self::Listening => 'Sedang didengarkan',
            self::Finished => 'Selesai',
        };
    }

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_map(fn (self $c) => $c->value, self::cases());
    }
}
