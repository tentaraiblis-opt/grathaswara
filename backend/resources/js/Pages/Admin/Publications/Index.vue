<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { reactive } from 'vue';
import Layout from '../Layout.vue';

const props = defineProps<{
    books: Array<any>;
    chapters: Array<any>;
    filters: { status?: string };
    statuses: Array<{ value: string; label: string }>;
}>();

const bookState = reactive<Record<number, { status: string; published_at: string }>>({});
const chapterState = reactive<Record<number, { status: string; published_at: string }>>({});

props.books.forEach((book) => {
    bookState[book.id] = { status: book.status, published_at: book.published_at ?? '' };
});
props.chapters.forEach((chapter) => {
    chapterState[chapter.id] = { status: chapter.status, published_at: chapter.published_at ?? '' };
});

const saveBook = (id: number) => router.post(`/admin/publications/books/${id}`, bookState[id], { preserveScroll: true });
const saveChapter = (id: number) => router.post(`/admin/publications/chapters/${id}`, chapterState[id], { preserveScroll: true });
</script>

<template>
    <Head title="Publikasi" />
    <Layout>
        <h1 class="text-2xl font-semibold">Publikasi &amp; Penjadwalan</h1>
        <p class="mt-1 text-sm text-muted">Bab yang belum terbit tidak tampil di katalog publik. Jadwalkan dengan tanggal ke depan.</p>

        <section class="mt-6">
            <h2 class="text-lg font-medium">Buku</h2>
            <div class="mt-3 space-y-2">
                <div v-for="book in books" :key="book.id" class="flex flex-wrap items-center gap-3 rounded-2xl border border-border bg-surface p-4">
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-medium">{{ book.title }}</p>
                        <p class="text-xs text-muted">{{ book.author?.name }} · {{ book.published_chapters_count }}/{{ book.chapters_count }} bab terbit</p>
                    </div>
                    <select v-model="bookState[book.id].status" :aria-label="`Status ${book.title}`" class="rounded-xl border border-border px-3 py-2 text-sm">
                        <option v-for="status in statuses" :key="status.value" :value="status.value">{{ status.label }}</option>
                    </select>
                    <input v-model="bookState[book.id].published_at" type="datetime-local" :aria-label="`Jadwal ${book.title}`" class="rounded-xl border border-border px-3 py-2 text-sm" />
                    <button class="rounded-xl bg-primary px-4 py-2 text-sm text-white" @click="saveBook(book.id)">Simpan</button>
                </div>
                <p v-if="!books.length" class="rounded-2xl border border-border bg-surface p-6 text-center text-muted">Belum ada buku.</p>
            </div>
        </section>

        <section class="mt-8">
            <h2 class="text-lg font-medium">Bab menunggu tinjauan</h2>
            <div class="mt-3 space-y-2">
                <div v-for="chapter in chapters" :key="chapter.id" class="flex flex-wrap items-center gap-3 rounded-2xl border border-border bg-surface p-4">
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-medium">{{ chapter.chapter_number }}. {{ chapter.title }}</p>
                        <p class="text-xs text-muted">{{ chapter.book?.title }} · status: {{ chapter.status }}</p>
                    </div>
                    <select v-model="chapterState[chapter.id].status" :aria-label="`Status ${chapter.title}`" class="rounded-xl border border-border px-3 py-2 text-sm">
                        <option v-for="status in statuses" :key="status.value" :value="status.value">{{ status.label }}</option>
                    </select>
                    <input v-model="chapterState[chapter.id].published_at" type="datetime-local" :aria-label="`Jadwal ${chapter.title}`" class="rounded-xl border border-border px-3 py-2 text-sm" />
                    <button class="rounded-xl bg-primary px-4 py-2 text-sm text-white" @click="saveChapter(chapter.id)">Simpan</button>
                </div>
                <p v-if="!chapters.length" class="rounded-2xl border border-border bg-surface p-6 text-center text-muted">Tidak ada bab yang menunggu.</p>
            </div>
        </section>
    </Layout>
</template>
