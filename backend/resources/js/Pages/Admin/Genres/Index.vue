<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import Layout from '../Layout.vue';

defineProps<{ genres: Array<any> }>();

const form = useForm({ name: '', description: '', sort_order: 0 });
const create = () => form.post('/admin/genres', { onSuccess: () => form.reset() });

const edit = useForm({ id: null as number | null, name: '', description: '', sort_order: 0 });
const startEdit = (genre: any) => {
    edit.id = genre.id;
    edit.name = genre.name;
    edit.description = genre.description ?? '';
    edit.sort_order = genre.sort_order;
};
const save = () => edit.put(`/admin/genres/${edit.id}`);
const remove = (id: number) => {
    if (confirm('Hapus genre ini?')) router.delete(`/admin/genres/${id}`);
};
</script>

<template>
    <Head title="Genre" />
    <Layout>
        <h1 class="text-2xl font-semibold">Genre</h1>

        <form class="mt-4 grid gap-2 rounded-2xl border border-border bg-surface p-4 md:grid-cols-5" @submit.prevent="create">
            <input v-model="form.name" required placeholder="Nama genre" aria-label="Nama genre" class="rounded-xl border border-border px-3 py-2" />
            <input v-model="form.description" placeholder="Deskripsi" aria-label="Deskripsi" class="rounded-xl border border-border px-3 py-2 md:col-span-2" />
            <input v-model.number="form.sort_order" type="number" min="0" aria-label="Urutan" class="rounded-xl border border-border px-3 py-2" />
            <button class="rounded-xl bg-primary px-4 py-2 text-white">Tambah</button>
            <p v-if="form.errors.name" class="text-sm text-warning md:col-span-5">{{ form.errors.name }}</p>
        </form>

        <div class="mt-4 overflow-x-auto rounded-2xl border border-border bg-surface">
            <table class="w-full text-sm">
                <thead class="bg-paper text-left">
                    <tr><th class="p-3">Nama</th><th class="p-3">Slug</th><th class="p-3">Buku</th><th class="p-3">Urutan</th><th class="p-3">Aksi</th></tr>
                </thead>
                <tbody>
                    <tr v-for="genre in genres" :key="genre.id" class="border-t border-border">
                        <td class="p-3">{{ genre.name }}</td>
                        <td class="p-3 text-muted">{{ genre.slug }}</td>
                        <td class="p-3">{{ genre.books_count }}</td>
                        <td class="p-3">{{ genre.sort_order }}</td>
                        <td class="p-3">
                            <div class="flex gap-3">
                                <button class="text-primary" @click="startEdit(genre)">Ubah</button>
                                <button class="text-warning" @click="remove(genre.id)">Hapus</button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="!genres.length"><td colspan="5" class="p-6 text-center text-muted">Belum ada genre.</td></tr>
                </tbody>
            </table>
        </div>

        <form v-if="edit.id" class="mt-4 grid gap-2 rounded-2xl border border-border bg-surface p-4 md:grid-cols-5" @submit.prevent="save">
            <input v-model="edit.name" required aria-label="Nama genre" class="rounded-xl border border-border px-3 py-2" />
            <input v-model="edit.description" aria-label="Deskripsi" class="rounded-xl border border-border px-3 py-2 md:col-span-2" />
            <input v-model.number="edit.sort_order" type="number" aria-label="Urutan" class="rounded-xl border border-border px-3 py-2" />
            <button class="rounded-xl bg-ink px-4 py-2 text-white">Simpan</button>
        </form>
    </Layout>
</template>
