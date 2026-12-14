import { describe, expect, it } from 'vitest';
import { mount } from '@vue/test-utils';
import BookCard from './BookCard.vue';
import type { Book } from '@/lib/types';

const book: Book = {
    id: 1,
    title: 'Hujan di Stasiun Tugu',
    slug: 'hujan-di-stasiun-tugu',
    cover_url: null,
    author: { id: 1, name: 'Nara Adhiswara', slug: 'nara' },
    genres: [
        { id: 1, name: 'Fiksi Sastra', slug: 'fiksi-sastra' },
        { id: 2, name: 'Sejarah', slug: 'sejarah' },
        { id: 3, name: 'Petualangan', slug: 'petualangan' },
    ],
    is_completed: true,
    formats: { text: true, audio: true },
};

const stubs = { RouterLink: { template: '<a><slot /></a>' } };

describe('BookCard', () => {
    it('shows title, author, status and formats', () => {
        const wrapper = mount(BookCard, { props: { book }, global: { stubs } });

        expect(wrapper.text()).toContain('Hujan di Stasiun Tugu');
        expect(wrapper.text()).toContain('Nara Adhiswara');
        expect(wrapper.text()).toContain('Tamat');
        expect(wrapper.text()).toContain('Baca');
        expect(wrapper.text()).toContain('Dengar');
    });

    it('limits genre labels to two', () => {
        const wrapper = mount(BookCard, { props: { book }, global: { stubs } });
        expect(wrapper.text()).not.toContain('Petualangan');
    });

    it('uses an accessible cover description', () => {
        const wrapper = mount(BookCard, { props: { book }, global: { stubs } });
        expect(wrapper.get('img').attributes('alt')).toBe('Sampul Hujan di Stasiun Tugu');
    });
});
