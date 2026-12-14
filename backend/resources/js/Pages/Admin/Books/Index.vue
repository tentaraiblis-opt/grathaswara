<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import Layout from '../Layout.vue';

const props = defineProps<{
    books: { data: Array<any>; links: Array<{ url: string | null; label: string; active: boolean }> };
    filters: { q?: string; status?: string };
}>();

const q = ref(props.filters.q ?? '');
const status = ref(props.filters.status ?? '');

const search = () => router.get('/admin/books', { q: q.value, status: status.value }, { preserveState: true });
const destroy = (id: number) => {
    if (confirm('Hapus buku ini? Data dapat dipulihkan dari arsip.')) {
        router.delete(`/admin/books/${id}`);
    }
};
</script>

<template>
    <Head title="Buku" />
    <Layout>
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-semibold">Buku</h1>
            <Link href="/admin/books/create" class="rounded-xl bg-primary px-4 py-2 text-white">Buku baru</Link>
        </div>

        <form class="mt-4 flex flex-wrap gap-2" @submit.prevent="search">
            <input v-model="q" placeholder="Cari judul" aria-label="Cari judul" class="rounded-xl border border-border px-3 py-2" />
            <select v-model="status" aria-label="Filter status" class="rounded-xl border border-border px-3 py-2">
                <option value="">Semua status</option>
                <option value="draft">Draf</option>
                <option value="in_review">Menunggu tinjauan</option>
                <option value="scheduled">Terjadwal</option>
                <option value="published">Terbit</option>
                <option value="archived">Diarsipkan</option>
            </select>
            <button class="rounded-xl border border-border px-4 py-2">Terapkan</button>
        </form>

        <div class="mt-4 overflow-x-auto rounded-2xl border border-border bg-surface">
            <table class="w-full text-sm">
                <thead class="bg-paper text-left">
                    <tr>
                        <th class="p-3">Judul</th>
                        <th class="p-3">Penulis</th>
                        <th class="p-3">Bab</th>
                        <th class="p-3">Status</th>
                        <th class="p-3">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="book in books.data" :key="book.id" class="border-t border-border">
                        <td class="p-3">{{ book.title }}</td>
                        <td class="p-3 text-muted">{{ book.author?.name }}</td>
                        <td class="p-3">{{ book.chapters_count }}</td>
                        <td class="p-3">{{ book.status }}</td>
                        <td class="p-3">
                            <div class="flex flex-wrap gap-2">
                                <Link :href="`/admin/books/${book.id}/edit`" class="text-primary">Ubah</Link>
                                <Link :href="`/admin/books/${book.id}/chapters`" class="text-primary">Bab</Link>
                                <button class="text-warning" @click="destroy(book.id)">Hapus</button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="!books.data.length">
                        <td colspan="5" class="p-6 text-center text-muted">Belum ada buku. Mulai dengan tombol "Buku baru".</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <nav class="mt-4 flex flex-wrap gap-1 text-sm" aria-label="Pagination">
            <Link
                v-for="(link, index) in books.links"
                :key="index"
                :href="link.url ?? '#'"
                class="rounded-lg border border-border px-3 py-2"
                :class="link.active ? 'bg-primary text-white' : 'bg-surface'"
                v-html="link.label"
            />
        </nav>
    </Layout>
</template>
