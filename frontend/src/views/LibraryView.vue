<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { RouterLink } from 'vue-router';
import { api, query } from '@/lib/api';
import type { PaginationMeta } from '@/lib/types';
import BookSkeleton from '@/components/BookSkeleton.vue';
import StateBlock from '@/components/StateBlock.vue';

interface LibraryEntry {
    id: number;
    library_status: string;
    is_favorite: boolean;
    last_opened_at: string | null;
    book: any;
    progress: Array<{ mode: string; chapter_id: number; progress_percent: number; position_value: number }>;
}

const tabs = [
    { key: 'all', label: 'Semua' },
    { key: 'favorites', label: 'Favorit' },
    { key: 'reading', label: 'Sedang dibaca' },
    { key: 'listening', label: 'Sedang didengarkan' },
    { key: 'finished', label: 'Selesai' },
];

const active = ref('all');
const entries = ref<LibraryEntry[]>([]);
const meta = ref<PaginationMeta | null>(null);
const counts = ref<Record<string, number>>({});
const loading = ref(true);
const error = ref<string | null>(null);

async function load(tab = active.value) {
    active.value = tab;
    loading.value = true;
    error.value = null;

    try {
        const response = await api.get<LibraryEntry[]>(`/library${query({ status: tab })}`);
        entries.value = response.data;
        meta.value = response.meta as unknown as PaginationMeta;
        counts.value = (response.meta?.counts as Record<string, number>) ?? {};
    } catch (e) {
        error.value = e instanceof Error ? e.message : 'Perpustakaan tidak dapat dimuat.';
    } finally {
        loading.value = false;
    }
}

async function toggleFavorite(entry: LibraryEntry) {
    const nextFavorite = !entry.is_favorite;
    await api.post('/library', { book_id: entry.book.id, is_favorite: nextFavorite });
    entry.is_favorite = nextFavorite;
    counts.value.favorites = (counts.value.favorites ?? 0) + (nextFavorite ? 1 : -1);
}

const progressFor = (entry: LibraryEntry, mode: string) => entry.progress?.find((p) => p.mode === mode);

onMounted(() => load());
</script>

<template>
    <div class="space-y-6">
        <header>
            <h1 class="text-2xl font-semibold">Perpustakaan</h1>
            <p class="mt-1 text-sm text-muted">Buku tersimpan, progres baca, dan progres dengar Anda.</p>
        </header>

        <div class="flex flex-wrap gap-2" role="tablist" aria-label="Filter perpustakaan">
            <button
                v-for="tab in tabs"
                :key="tab.key"
                role="tab"
                :aria-selected="active === tab.key"
                class="min-h-11 rounded-xl border px-4 py-2 text-sm"
                :class="active === tab.key ? 'border-primary bg-primary-soft text-primary' : 'border-border bg-surface'"
                @click="load(tab.key)"
            >
                {{ tab.label }} <span class="text-xs text-muted">{{ counts[tab.key] ?? '' }}</span>
            </button>
        </div>

        <div v-if="loading" class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4" aria-busy="true">
            <BookSkeleton v-for="n in 4" :key="n" />
        </div>

        <StateBlock v-else-if="error" title="Perpustakaan tidak dapat dimuat" :description="error" tone="error">
            <button class="min-h-11 rounded-xl bg-primary px-4 py-2 text-sm text-white" @click="load()">Coba lagi</button>
        </StateBlock>

        <StateBlock v-else-if="!entries.length" title="Belum ada buku di sini" description="Simpan buku dari halaman detail untuk mulai mengisi perpustakaan.">
            <RouterLink to="/jelajah" class="min-h-11 rounded-xl bg-primary px-4 py-2 text-sm text-white">Jelajahi katalog</RouterLink>
        </StateBlock>

        <ul v-else class="grid gap-3 sm:grid-cols-2">
            <li v-for="entry in entries" :key="entry.id" class="flex gap-3 rounded-2xl border border-border bg-surface p-3">
                <RouterLink :to="`/buku/${entry.book.slug}`" class="shrink-0">
                    <img v-if="entry.book.cover_url" :src="entry.book.cover_url" :alt="`Sampul ${entry.book.title}`" class="h-28 w-20 rounded-xl object-cover" />
                    <span v-else class="block h-28 w-20 rounded-xl bg-primary-soft" aria-hidden="true"></span>
                </RouterLink>

                <div class="min-w-0 flex-1">
                    <RouterLink :to="`/buku/${entry.book.slug}`" class="line-clamp-2 font-medium">{{ entry.book.title }}</RouterLink>
                    <p class="text-xs text-muted">{{ entry.book.author?.name }}</p>

                    <div class="mt-2 space-y-1 text-xs">
                        <p v-if="progressFor(entry, 'read')">
                            Baca: {{ Math.round(progressFor(entry, 'read')!.progress_percent) }}%
                            <RouterLink :to="`/baca/${progressFor(entry, 'read')!.chapter_id}`" class="ml-2 text-primary">Lanjutkan</RouterLink>
                        </p>
                        <p v-if="progressFor(entry, 'listen')">Dengar: {{ Math.round(progressFor(entry, 'listen')!.progress_percent) }}%</p>
                        <p v-if="!entry.progress?.length" class="text-muted">Belum dimulai</p>
                    </div>

                    <div class="mt-2 flex items-center gap-2">
                        <button
                            class="min-h-9 rounded-lg border border-border px-2 text-xs"
                            :aria-pressed="entry.is_favorite"
                            @click="toggleFavorite(entry)"
                        >
                            {{ entry.is_favorite ? '★ Favorit' : '☆ Favorit' }}
                        </button>
                        <span class="rounded-lg bg-primary-soft px-2 py-1 text-[11px] text-primary">{{ entry.library_status }}</span>
                    </div>
                </div>
            </li>
        </ul>

        <p v-if="meta && entries.length < (meta.total ?? 0)" class="text-center text-sm text-muted">
            Menampilkan {{ entries.length }} dari {{ meta.total }} buku.
        </p>
    </div>
</template>
