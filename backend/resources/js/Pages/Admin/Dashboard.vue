<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import Layout from './Layout.vue';

defineProps<{
    stats: Record<string, number>;
    topBooks: Array<{ id: number; title: string; popularity: number; status: string }>;
    topChapters: Array<{ chapter_id: number; opens: number; chapter?: { title: string } }>;
    recentActivity: Array<{ id: number; action: string; created_at: string; actor?: { name: string } }>;
}>();

const cards = [
    { key: 'published_books', label: 'Buku terbit' },
    { key: 'published_chapters', label: 'Bab terbit' },
    { key: 'chapters_without_audio', label: 'Bab tanpa audio' },
    { key: 'audio_failed', label: 'Audio gagal' },
    { key: 'active_users', label: 'Pengguna aktif 30 hari' },
    { key: 'total_users', label: 'Total pengguna' },
];
</script>

<template>
    <Head title="Dashboard" />
    <Layout>
        <h1 class="text-2xl font-semibold text-ink">Dashboard</h1>

        <section class="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-3">
            <div v-for="card in cards" :key="card.key" class="rounded-2xl border border-border bg-surface p-4">
                <p class="text-sm text-muted">{{ card.label }}</p>
                <p class="mt-2 text-2xl font-semibold text-ink">{{ stats[card.key] ?? 0 }}</p>
            </div>
        </section>

        <div class="mt-8 grid gap-6 lg:grid-cols-2">
            <section class="rounded-2xl border border-border bg-surface p-4">
                <h2 class="font-medium text-ink">Buku paling populer</h2>
                <ul class="mt-3 space-y-2 text-sm">
                    <li v-for="book in topBooks" :key="book.id" class="flex justify-between gap-4">
                        <Link :href="`/admin/books/${book.id}/edit`" class="truncate text-primary">{{ book.title }}</Link>
                        <span class="text-muted">{{ book.popularity }}</span>
                    </li>
                    <li v-if="!topBooks.length" class="text-muted">Belum ada data.</li>
                </ul>
            </section>

            <section class="rounded-2xl border border-border bg-surface p-4">
                <h2 class="font-medium text-ink">Bab paling sering dibuka</h2>
                <ul class="mt-3 space-y-2 text-sm">
                    <li v-for="row in topChapters" :key="row.chapter_id" class="flex justify-between gap-4">
                        <span class="truncate">{{ row.chapter?.title ?? 'Bab #' + row.chapter_id }}</span>
                        <span class="text-muted">{{ row.opens }}</span>
                    </li>
                    <li v-if="!topChapters.length" class="text-muted">Belum ada data.</li>
                </ul>
            </section>
        </div>

        <section class="mt-6 rounded-2xl border border-border bg-surface p-4">
            <h2 class="font-medium text-ink">Aktivitas admin terbaru</h2>
            <ul class="mt-3 space-y-2 text-sm">
                <li v-for="log in recentActivity" :key="log.id" class="flex flex-wrap justify-between gap-2">
                    <span>{{ log.action }}</span>
                    <span class="text-muted">{{ log.actor?.name ?? 'Sistem' }} · {{ new Date(log.created_at).toLocaleString('id-ID') }}</span>
                </li>
                <li v-if="!recentActivity.length" class="text-muted">Belum ada aktivitas.</li>
            </ul>
        </section>
    </Layout>
</template>
