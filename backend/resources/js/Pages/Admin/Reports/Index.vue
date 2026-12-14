<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import Layout from '../Layout.vue';

defineProps<{
    events: Array<{ event_name: string; total: number }>;
    topBooks: Array<any>;
    daily: Array<{ day: string; total: number }>;
    days: number;
}>();
</script>

<template>
    <Head title="Laporan" />
    <Layout>
        <h1 class="text-2xl font-semibold">Laporan Penggunaan</h1>
        <p class="mt-1 text-sm text-muted">Data {{ days }} hari terakhir. Tidak ada isi catatan atau teks pribadi yang disimpan.</p>

        <div class="mt-6 grid gap-6 lg:grid-cols-2">
            <section class="rounded-2xl border border-border bg-surface p-4">
                <h2 class="font-medium">Event</h2>
                <table class="mt-3 w-full text-sm">
                    <tbody>
                        <tr v-for="event in events" :key="event.event_name" class="border-t border-border">
                            <td class="py-2">{{ event.event_name }}</td>
                            <td class="py-2 text-right">{{ event.total }}</td>
                        </tr>
                        <tr v-if="!events.length"><td class="py-3 text-muted">Belum ada data.</td></tr>
                    </tbody>
                </table>
            </section>

            <section class="rounded-2xl border border-border bg-surface p-4">
                <h2 class="font-medium">Buku teratas</h2>
                <table class="mt-3 w-full text-sm">
                    <thead class="text-left text-xs uppercase text-muted">
                        <tr><th class="py-2">Judul</th><th class="py-2">Pembaca</th><th class="py-2">Pendengar</th></tr>
                    </thead>
                    <tbody>
                        <tr v-for="book in topBooks" :key="book.id" class="border-t border-border">
                            <td class="py-2">{{ book.title }}</td>
                            <td class="py-2">{{ book.readers }}</td>
                            <td class="py-2">{{ book.listeners }}</td>
                        </tr>
                        <tr v-if="!topBooks.length"><td class="py-3 text-muted" colspan="3">Belum ada data.</td></tr>
                    </tbody>
                </table>
            </section>
        </div>

        <section class="mt-6 rounded-2xl border border-border bg-surface p-4">
            <h2 class="font-medium">Aktivitas 14 hari</h2>
            <div class="mt-3 flex h-40 items-end gap-2">
                <div v-for="row in daily" :key="row.day" class="flex-1 rounded-t-lg bg-primary" :style="{ height: `${Math.max(4, (row.total / Math.max(1, ...daily.map((d) => d.total))) * 100)}%` }" :title="`${row.day}: ${row.total}`"></div>
            </div>
            <p v-if="!daily.length" class="text-sm text-muted">Belum ada data.</p>
        </section>
    </Layout>
</template>
