<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import Layout from '../Layout.vue';

defineProps<{ authors: Array<any> }>();

const form = useForm({ name: '', bio: '' });
const create = () => form.post('/admin/authors', { onSuccess: () => form.reset() });

const editForm = useForm({ name: '', bio: '' });
const startEdit = (author: any) => {
    editForm.name = author.name;
    editForm.bio = author.bio ?? '';
    editForm.id = author.id;
};
const save = () => editForm.put(`/admin/authors/${editForm.id}`);
const remove = (id: number) => {
    if (confirm('Hapus penulis ini?')) router.delete(`/admin/authors/${id}`);
};
</script>

<template>
    <Head title="Penulis" />
    <Layout>
        <h1 class="text-2xl font-semibold">Penulis</h1>

        <form class="mt-4 grid gap-2 rounded-2xl border border-border bg-surface p-4 md:grid-cols-4" @submit.prevent="create">
            <input v-model="form.name" required placeholder="Nama penulis" aria-label="Nama penulis" class="rounded-xl border border-border px-3 py-2" />
            <input v-model="form.bio" placeholder="Bio singkat" aria-label="Bio" class="rounded-xl border border-border px-3 py-2 md:col-span-2" />
            <button class="rounded-xl bg-primary px-4 py-2 text-white">Tambah</button>
            <p v-if="form.errors.name" class="text-sm text-warning md:col-span-4">{{ form.errors.name }}</p>
        </form>

        <div class="mt-4 rounded-2xl border border-border bg-surface">
            <table class="w-full text-sm">
                <thead class="bg-paper text-left">
                    <tr><th class="p-3">Nama</th><th class="p-3">Slug</th><th class="p-3">Buku</th><th class="p-3">Aksi</th></tr>
                </thead>
                <tbody>
                    <tr v-for="author in authors" :key="author.id" class="border-t border-border">
                        <td class="p-3">{{ author.name }}</td>
                        <td class="p-3 text-muted">{{ author.slug }}</td>
                        <td class="p-3">{{ author.books_count }}</td>
                        <td class="p-3">
                            <div class="flex gap-3">
                                <button class="text-primary" @click="startEdit(author)">Ubah</button>
                                <button class="text-warning" @click="remove(author.id)">Hapus</button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="!authors.length"><td colspan="4" class="p-6 text-center text-muted">Belum ada penulis.</td></tr>
                </tbody>
            </table>
        </div>

        <form v-if="editForm.id" class="mt-4 grid gap-2 rounded-2xl border border-border bg-surface p-4 md:grid-cols-4" @submit.prevent="save">
            <input v-model="editForm.name" required aria-label="Nama penulis" class="rounded-xl border border-border px-3 py-2" />
            <input v-model="editForm.bio" aria-label="Bio" class="rounded-xl border border-border px-3 py-2 md:col-span-2" />
            <button class="rounded-xl bg-ink px-4 py-2 text-white">Simpan perubahan</button>
        </form>
    </Layout>
</template>
