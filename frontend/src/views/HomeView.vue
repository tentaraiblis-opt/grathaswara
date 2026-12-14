<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { RouterLink } from 'vue-router';
import { api } from '@/lib/api';
import type { Book, Genre } from '@/lib/types';
import BookCard from '@/components/BookCard.vue';
import BookSkeleton from '@/components/BookSkeleton.vue';
import StateBlock from '@/components/StateBlock.vue';
import { useAuthStore } from '@/stores/auth';

interface HomePayload {
    featured: Book[];
    newest: Book[];
    popular: Book[];
    genres: Genre[];
    continue: Array<{ book_id: number; mode: string; chapter_id: number; progress_percent: number; book?: { title: string; slug: string }; chapter?: { title: string } }>;
}

const auth = useAuthStore();
const data = ref<HomePayload | null>(null);
const loading = ref(true);
const error = ref<string | null>(null);

async function load() {
    loading.value = true;
    error.value = null;
    try {
        const response = await api.get<HomePayload>('/home');
        data.value = response.data;
    } catch (e) {
        error.value = e instanceof Error ? e.message : 'Gagal memuat beranda.';
    } finally {
        loading.value = false;
    }
}

onMounted(load);
</script>

<template>
    <div class="space-y-10">
        <section class="rounded-3xl bg-primary-soft p-6 sm:p-10">
            <p class="text-xs font-semibold uppercase tracking-widest text-primary">Perpustakaan digital</p>
            <h1 class="mt-2 max-w-xl font-serif text-3xl font-semibold leading-tight sm:text-4xl">
                Satu buku, dua cara menikmati.
            </h1>
            <p class="mt-3 max-w-lg text-sm text-muted sm:text-base">
                Baca per bab atau dengarkan audiobook-nya. Progres Anda tersimpan dan bisa dilanjutkan dari perangkat mana pun.
            </p>
            <div class="mt-5 flex flex-wrap gap-2">
                <RouterLink to="/jelajah" class="min-h-11 rounded-xl bg-primary px-5 py-3 text-sm font-medium text-white">Jelajahi katalog</RouterLink>
                <RouterLink v-if="!auth.isLoggedIn" to="/daftar" class="min-h-11 rounded-xl border border-primary px-5 py-3 text-sm font-medium text-primary">Buat akun gratis</RouterLink>
            </div>
        </section>

        <section v-if="data?.continue?.length">
            <h2 class="text-xl font-semibold">Lanjutkan</h2>
            <div class="mt-3 grid gap-2 sm:grid-cols-2">
                <RouterLink
                    v-for="item in data.continue"
                    :key="`${item.book_id}-${item.mode}`"
                    :to="item.mode === 'listen' ? `/buku/${item.book?.slug}` : `/baca/${item.chapter_id}`"
                    class="flex items-center justify-between gap-3 rounded-2xl border border-border bg-surface p-4"
                >
                    <span class="min-w-0">
                        <span class="block truncate font-medium">{{ item.book?.title }}</span>
                        <span class="block truncate text-xs text-muted">{{ item.chapter?.title }} · {{ item.mode === 'listen' ? 'Dengar' : 'Baca' }}</span>
                    </span>
                    <span class="shrink-0 text-sm font-medium text-primary">{{ Math.round(item.progress_percent) }}%</span>
                </RouterLink>
            </div>
        </section>

        <section v-if="loading" aria-busy="true" aria-label="Memuat katalog">
            <h2 class="text-xl font-semibold">Pilihan editor</h2>
            <div class="mt-3 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
                <BookSkeleton v-for="n in 6" :key="n" />
            </div>
        </section>

        <StateBlock v-else-if="error" title="Beranda tidak dapat dimuat" :description="error" tone="error">
            <button class="min-h-11 rounded-xl bg-primary px-4 py-2 text-sm text-white" @click="load">Coba lagi</button>
        </StateBlock>

        <div v-else-if="data" class="space-y-10">
            <section>
                <h2 class="text-xl font-semibold">Pilihan editor</h2>
                <div class="mt-3 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
                    <BookCard v-for="book in data.featured" :key="book.id" :book="book" compact />
                </div>
            </section>

            <section>
                <h2 class="text-xl font-semibold">Terbaru</h2>
                <div class="mt-3 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
                    <BookCard v-for="book in data.newest" :key="book.id" :book="book" />
                </div>
            </section>

            <section>
                <h2 class="text-xl font-semibold">Genre</h2>
                <div class="mt-3 flex flex-wrap gap-2">
                    <RouterLink
                        v-for="genre in data.genres"
                        :key="genre.id"
                        :to="{ name: 'browse', query: { genre: genre.slug } }"
                        class="min-h-11 rounded-xl border border-border bg-surface px-4 py-2 text-sm"
                    >
                        {{ genre.name }} <span class="text-muted">{{ genre.books_count ?? '' }}</span>
                    </RouterLink>
                </div>
            </section>

            <section>
                <h2 class="text-xl font-semibold">Paling banyak dibaca</h2>
                <div class="mt-3 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
                    <BookCard v-for="book in data.popular" :key="book.id" :book="book" />
                </div>
            </section>
        </div>
    </div>
</template>
