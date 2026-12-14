export const OFFSET_LIMIT = 100000;

/**
 * Reading position is packed as paragraph_index * 100000 + character_offset.
 * Scroll pixels are never stored, so the position survives font and screen
 * changes. Mirrors App\Support\ReadPosition on the backend.
 */
export function encodePosition(paragraph: number, offset: number): number {
    const p = Math.max(0, Math.floor(paragraph));
    const o = Math.max(0, Math.min(OFFSET_LIMIT - 1, Math.floor(offset)));
    return p * OFFSET_LIMIT + o;
}

export function decodePosition(value: number | null | undefined): { paragraph: number; offset: number } {
    const v = Math.max(0, Math.floor(value ?? 0));
    return { paragraph: Math.floor(v / OFFSET_LIMIT), offset: v % OFFSET_LIMIT };
}

export function clampPercent(value: number): number {
    if (Number.isNaN(value)) return 0;
    return Math.min(100, Math.max(0, Math.round(value * 100) / 100));
}

/**
 * Percent of the way through a book, using chapter order rather than time, so
 * read and listen progress are comparable.
 */
export function bookPercent(chapterNumber: number, chapterCount: number, chapterFraction: number): number {
    if (chapterCount <= 0) return 0;
    const done = chapterNumber - 1 + Math.min(1, Math.max(0, chapterFraction));
    return clampPercent((done / chapterCount) * 100);
}
