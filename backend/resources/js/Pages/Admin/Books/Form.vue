<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import Layout from '../Layout.vue';

const props = defineProps<{
    book: any | null;
    authors: Array<{ id: number; name: string }>;
    genres: Array<{ id: number; name: string }>;
}>();

const form = useForm({
    title: props.book?.title ?? '',
    author_id: props.book?.author_id ?? props.authors[0]?.id ?? null,
    synopsis: props.book?.synopsis ?? '',
    genres: props.book?.genres?.map((g: any) => g.id) ?? [],
    age_rating: props.book?.age_rating ?? 13,
    is_completed: props.book?.is_completed ?? false,
    language: props.book?.language ?? 'id',
    cover: null as File | null,
    _method: props.book ? 'put' : 'post',
});

const submit = () => {
    const url = props.book ? `/admin/books/${props.book.id}` : '/admin/books';
    form.post(url, { forceFormData: true });
};
</script>

<template>
    <Head :title="book ? 'Ubah buku' : 'Buku baru'" />
    <Layout>
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-semibold">{{ book ? 'Ubah buku' : 'Buku baru' }}</h1>
            <div class="flex gap-2 text-sm">
                <Link v-if="book" :href="`/admin/books/${book.id}/chapters`" class="rounded-xl border border-border px-4 py-2">Kelola bab</Link>
                <Link href="/admin/books" class="rounded-xl border border-border px-4 py-2">Kembali</Link>
            </div>
        </div>

        <form class="mt-6 grid gap-4 rounded-2xl border border-border bg-surface p-4 md:grid-cols-2" @submit.prevent="submit" enctype="multipart/form-data">
            <div class="md:col-span-2">
                <label for="title" class="block text-sm font-medium">Judul</label>
                <input id="title" v-model="form.title" required class="mt-1 w-full rounded-xl border border-border px-3 py-2" />
                <p v-if="form.errors.title" class="text-sm text-warning">{{ form.errors.title }}</p>
            </div>

            <div>
                <label for="author" class="block text-sm font-medium">Penulis</label>
                <select id="author" v-model="form.author_id" class="mt-1 w-full rounded-xl border border-border px-3 py-2">
                    <option v-for="author in authors" :key="author.id" :value="author.id">{{ author.name }}</option>
                </select>
                <p v-if="form.errors.author_id" class="text-sm text-warning">{{ form.errors.author_id }}</p>
            </div>

            <div>
                <label for="age" class="block text-sm font-medium">Batas usia</label>
                <input id="age" v-model.number="form.age_rating" type="number" min="0" max="21" class="mt-1 w-full rounded-xl border border-border px-3 py-2" />
            </div>

            <div class="md:col-span-2">
                <label for="synopsis" class="block text-sm font-medium">Sinopsis (HTML diizinkan, akan disanitasi)</label>
                <textarea id="synopsis" v-model="form.synopsis" rows="5" class="mt-1 w-full rounded-xl border border-border px-3 py-2"></textarea>
            </div>

            <fieldset class="md:col-span-2">
                <legend class="text-sm font-medium">Genre</legend>
                <div class="mt-2 flex flex-wrap gap-3">
                    <label v-for="genre in genres" :key="genre.id" class="flex items-center gap-2 text-sm">
                        <input v-model="form.genres" type="checkbox" :value="genre.id" class="size-4" />
                        {{ genre.name }}
                    </label>
                </div>
            </fieldset>

            <div>
                <label for="cover" class="block text-sm font-medium">Sampul (jpg, png, webp, svg — maks 4 MB)</label>
                <input id="cover" type="file" accept="image/*" class="mt-1 w-full rounded-xl border border-border px-3 py-2" @input="form.cover = ($event.target as HTMLInputElement).files?.[0] ?? null" />
                <p v-if="form.errors.cover" class="text-sm text-warning">{{ form.errors.cover }}</p>
            </div>

            <label class="flex items-center gap-2 self-end text-sm">
                <input v-model="form.is_completed" type="checkbox" class="size-4" />
                Buku sudah tamat
            </label>

            <div class="md:col-span-2">
                <button type="submit" :disabled="form.processing" class="rounded-xl bg-primary px-5 py-3 text-white disabled:opacity-60">Simpan</button>
            </div>
        </form>
    </Layout>
</template>
