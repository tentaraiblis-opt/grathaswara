<?php

namespace App\Enums;

enum AudioStatus: string
{
    case Uploading = 'uploading';
    case Processing = 'processing';
    case Ready = 'ready';
    case Failed = 'failed';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Uploading => 'Mengunggah',
            self::Processing => 'Diproses',
            self::Ready => 'Siap',
            self::Failed => 'Gagal',
            self::Archived => 'Diarsipkan',
        };
    }

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_map(fn (self $c) => $c->value, self::cases());
    }
}
