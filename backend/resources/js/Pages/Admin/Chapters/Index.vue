<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import Layout from '../Layout.vue';

const props = defineProps<{
    book: { id: number; title: string; status: string };
    chapters: Array<any>;
}>();

const move = (index: number, direction: -1 | 1) => {
    const ids = props.chapters.map((c) => c.id);
    const target = index + direction;

    if (target < 0 || target >= ids.length) {
        return;
    }

    [ids[index], ids[target]] = [ids[target], ids[index]];
    router.post(`/admin/books/${props.book.id}/chapters/reorder`, { ids }, { preserveScroll: true });
};

const destroy = (id: number) => {
    if (confirm('Hapus bab ini?')) {
        router.delete(`/admin/chapters/${id}`);
    }
};
</script>

<template>
    <Head :title="`Bab · ${book.title}`" />
    <Layout>
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold">{{ book.title }}</h1>
                <p class="text-sm text-muted">{{ chapters.length }} bab · status buku: {{ book.status }}</p>
            </div>
            <div class="flex gap-2 text-sm">
                <Link :href="`/admin/books/${book.id}/chapters/create`" class="rounded-xl bg-primary px-4 py-2 text-white">Bab baru</Link>
                <Link :href="`/admin/books/${book.id}/edit`" class="rounded-xl border border-border px-4 py-2">Ubah buku</Link>
            </div>
        </div>

        <ol class="mt-6 space-y-2">
            <li v-for="(chapter, index) in chapters" :key="chapter.id" class="flex flex-wrap items-center gap-3 rounded-2xl border border-border bg-surface p-4">
                <span class="w-8 text-center text-muted">{{ chapter.chapter_number }}</span>
                <div class="min-w-0 flex-1">
                    <p class="truncate font-medium">{{ chapter.title }}</p>
                    <p class="text-xs text-muted">
                        {{ chapter.word_count }} kata · {{ chapter.status }} · {{ chapter.is_free ? 'gratis' : 'terkunci' }} ·
                        audio: {{ chapter.audio ? chapter.audio.status : 'tidak ada' }}
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-3 text-sm">
                    <button class="rounded-lg border border-border px-2 py-1" :disabled="index === 0" @click="move(index, -1)" aria-label="Naikkan">↑</button>
                    <button class="rounded-lg border border-border px-2 py-1" :disabled="index === chapters.length - 1" @click="move(index, 1)" aria-label="Turunkan">↓</button>
                    <Link :href="`/admin/chapters/${chapter.id}/edit`" class="text-primary">Ubah</Link>
                    <button class="text-warning" @click="destroy(chapter.id)">Hapus</button>
                </div>
            </li>
            <li v-if="!chapters.length" class="rounded-2xl border border-border bg-surface p-6 text-center text-muted">
                Belum ada bab. Tambahkan bab pertama.
            </li>
        </ol>
    </Layout>
</template>
