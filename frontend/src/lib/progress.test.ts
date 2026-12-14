import { describe, expect, it } from 'vitest';
import { bookPercent, clampPercent, decodePosition, encodePosition, OFFSET_LIMIT } from './progress';

describe('read position encoding', () => {
    it('round-trips paragraph and offset', () => {
        const encoded = encodePosition(3, 412);
        expect(decodePosition(encoded)).toEqual({ paragraph: 3, offset: 412 });
    });

    it('clamps an oversized offset into the last valid character slot', () => {
        const encoded = encodePosition(2, OFFSET_LIMIT + 50);
        expect(decodePosition(encoded)).toEqual({ paragraph: 2, offset: OFFSET_LIMIT - 1 });
    });

    it('never returns negative parts', () => {
        expect(decodePosition(-500)).toEqual({ paragraph: 0, offset: 0 });
        expect(encodePosition(-2, -10)).toBe(0);
    });
});

describe('percent helpers', () => {
    it('clamps to 0..100', () => {
        expect(clampPercent(-3)).toBe(0);
        expect(clampPercent(210)).toBe(100);
        expect(clampPercent(38.444)).toBe(38.44);
    });

    it('counts finished chapters plus the current fraction', () => {
        expect(bookPercent(1, 4, 0)).toBe(0);
        expect(bookPercent(1, 4, 1)).toBe(25);
        expect(bookPercent(4, 4, 1)).toBe(100);
    });

    it('guards against an empty book', () => {
        expect(bookPercent(1, 0, 0.5)).toBe(0);
    });
});
