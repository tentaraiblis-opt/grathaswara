<?php

namespace App\Enums;

enum RoleName: string
{
    case SuperAdmin = 'super_admin';
    case ContentAdmin = 'content_admin';
    case Editor = 'editor';
    case Moderator = 'moderator';
    case Analyst = 'analyst';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::ContentAdmin => 'Admin Konten',
            self::Editor => 'Editor',
            self::Moderator => 'Moderator',
            self::Analyst => 'Analyst',
        };
    }

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_map(fn (self $c) => $c->value, self::cases());
    }
}
