<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { api, query } from '@/lib/api';
import type { Book, Genre, PaginationMeta } from '@/lib/types';
import BookCard from '@/components/BookCard.vue';
import BookSkeleton from '@/components/BookSkeleton.vue';
import StateBlock from '@/components/StateBlock.vue';

const route = useRoute();
const router = useRouter();

const books = ref<Book[]>([]);
const genres = ref<Genre[]>([]);
const meta = ref<PaginationMeta | null>(null);
const loading = ref(true);
const loadingMore = ref(false);
const error = ref<string | null>(null);
const searchInput = ref(String(route.query.q ?? ''));

const filters = computed(() => ({
    genre: (route.query.genre as string) ?? '',
    status: (route.query.status as string) ?? '',
    format: (route.query.format as string) ?? '',
    sort: (route.query.sort as string) ?? 'popular',
    q: (route.query.q as string) ?? '',
}));

function setFilter(key: string, value: string) {
    const nextQuery = { ...route.query, [key]: value || undefined };
    if (key !== 'page') delete nextQuery.page;
    router.replace({ name: 'browse', query: nextQuery });
}

async function loadGenres() {
    try {
        const response = await api.get<Genre[]>('/genres');
        genres.value = response.data;
    } catch {
        genres.value = [];
    }
}

async function load(page = 1, append = false) {
    append ? (loadingMore.value = true) : (loading.value = true);
    error.value = null;

    try {
        const response = await api.get<Book[]>(`/books${query({ ...filters.value, page })}`);
        books.value = append ? [...books.value, ...response.data] : response.data;
        meta.value = response.meta as unknown as PaginationMeta;
    } catch (e) {
        error.value = e instanceof Error ? e.message : 'Gagal memuat katalog.';
    } finally {
        loading.value = false;
        loadingMore.value = false;
    }
}

const submitSearch = () => setFilter('q', searchInput.value.trim());

watch(
    () => route.query,
    () => {
        searchInput.value = String(route.query.q ?? '');
        void load(1);
    },
);

onMounted(() => {
    void loadGenres();
    void load(1);
});
</script>

<template>
    <div class="space-y-6">
        <header>
            <h1 class="text-2xl font-semibold">Jelajah</h1>
            <p class="mt-1 text-sm text-muted">Filter kategori, status, dan format. Cari judul atau penulis.</p>
        </header>

        <form class="flex flex-wrap gap-2" role="search" @submit.prevent="submitSearch">
            <label for="search" class="sr-only">Cari buku</label>
            <input
                id="search"
                v-model="searchInput"
                type="search"
                placeholder="Cari judul atau penulis"
                class="min-h-11 flex-1 rounded-xl border border-border bg-surface px-4 py-2"
            />
            <button class="min-h-11 rounded-xl bg-primary px-5 py-2 text-sm text-white">Cari</button>
        </form>

        <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <label for="genre" class="text-xs font-medium text-muted">Genre</label>
                <select id="genre" class="mt-1 min-h-11 w-full rounded-xl border border-border bg-surface px-3" :value="filters.genre" @change="setFilter('genre', ($event.target as HTMLSelectElement).value)">
                    <option value="">Semua genre</option>
                    <option v-for="genre in genres" :key="genre.id" :value="genre.slug">{{ genre.name }}</option>
                </select>
            </div>
            <div>
                <label for="status" class="text-xs font-medium text-muted">Status</label>
                <select id="status" class="mt-1 min-h-11 w-full rounded-xl border border-border bg-surface px-3" :value="filters.status" @change="setFilter('status', ($event.target as HTMLSelectElement).value)">
                    <option value="">Semua</option>
                    <option value="ongoing">Berjalan</option>
                    <option value="completed">Tamat</option>
                </select>
            </div>
            <div>
                <label for="format" class="text-xs font-medium text-muted">Format</label>
                <select id="format" class="mt-1 min-h-11 w-full rounded-xl border border-border bg-surface px-3" :value="filters.format" @change="setFilter('format', ($event.target as HTMLSelectElement).value)">
                    <option value="">Semua format</option>
                    <option value="text">Teks</option>
                    <option value="audio">Audio</option>
                    <option value="both">Teks &amp; audio</option>
                </select>
            </div>
            <div>
                <label for="sort" class="text-xs font-medium text-muted">Urutkan</label>
                <select id="sort" class="mt-1 min-h-11 w-full rounded-xl border border-border bg-surface px-3" :value="filters.sort" @change="setFilter('sort', ($event.target as HTMLSelectElement).value)">
                    <option value="popular">Populer</option>
                    <option value="latest">Terbaru</option>
                    <option value="title">Judul A–Z</option>
                </select>
            </div>
        </div>

        <div v-if="loading" class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5" aria-busy="true">
            <BookSkeleton v-for="n in 10" :key="n" />
        </div>

        <StateBlock v-else-if="error" title="Katalog tidak dapat dimuat" :description="error" tone="error">
            <button class="min-h-11 rounded-xl bg-primary px-4 py-2 text-sm text-white" @click="load(1)">Coba lagi</button>
        </StateBlock>

        <StateBlock
            v-else-if="!books.length"
            title="Tidak ada buku yang cocok"
            description="Coba kata kunci lain atau kosongkan filter."
        >
            <button class="min-h-11 rounded-xl border border-border px-4 py-2 text-sm" @click="router.replace({ name: 'browse' })">Reset filter</button>
        </StateBlock>

        <template v-else>
            <p class="text-sm text-muted">{{ meta?.total ?? books.length }} buku ditemukan</p>
            <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
                <BookCard v-for="book in books" :key="book.id" :book="book" />
            </div>
            <div v-if="meta && meta.current_page < meta.last_page" class="text-center">
                <button class="min-h-11 rounded-xl border border-border px-6 py-2 text-sm" :disabled="loadingMore" @click="load((meta?.current_page ?? 1) + 1, true)">
                    {{ loadingMore ? 'Memuat…' : 'Muat lebih banyak' }}
                </button>
            </div>
        </template>
    </div>
</template>
