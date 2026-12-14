<?php

namespace App\Support;

/**
 * `user_progress.position_value` packs a stable reading position into one
 * integer: paragraph_index * 100000 + character_offset (offset < 100000).
 *
 * The reader never stores scroll pixels, so the same position works on every
 * screen size and after a font change.
 */
class ReadPosition
{
    public const OFFSET_LIMIT = 100000;

    public static function encode(int $paragraphIndex, int $characterOffset): int
    {
        $paragraphIndex = max(0, $paragraphIndex);
        $characterOffset = max(0, min(self::OFFSET_LIMIT - 1, $characterOffset));

        return ($paragraphIndex * self::OFFSET_LIMIT) + $characterOffset;
    }

    /** @return array{paragraph: int, offset: int} */
    public static function decode(int $value): array
    {
        $value = max(0, $value);

        return [
            'paragraph' => intdiv($value, self::OFFSET_LIMIT),
            'offset' => $value % self::OFFSET_LIMIT,
        ];
    }
}
