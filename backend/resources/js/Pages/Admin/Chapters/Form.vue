<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import Layout from '../Layout.vue';

const props = defineProps<{
    book: { id: number; title: string };
    chapter: any | null;
    nextNumber: number;
}>();

const form = useForm({
    title: props.chapter?.title ?? '',
    chapter_number: props.chapter?.chapter_number ?? props.nextNumber,
    content_html: props.chapter?.content_html ?? '<p></p>',
    is_free: props.chapter?.is_free ?? true,
});

const preview = ref(false);
const words = computed(() => (form.content_html.match(/<[^>]+>/g), form.content_html.replace(/<[^>]+>/g, ' ').trim().split(/\s+/).filter(Boolean).length));

const submit = () => {
    if (props.chapter) {
        form.put(`/admin/chapters/${props.chapter.id}`);
    } else {
        form.post(`/admin/books/${props.book.id}/chapters`);
    }
};

const uploadForm = useForm({ audio: null as File | null, source_type: 'human_narration', tts_provider: '', voice_id: '', language: 'id', model_version: '' });
const upload = () => uploadForm.post(`/admin/chapters/${props.chapter.id}/audio`, { forceFormData: true, onSuccess: () => uploadForm.reset('audio') });
</script>

<template>
    <Head :title="chapter ? 'Ubah bab' : 'Bab baru'" />
    <Layout>
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-sm text-muted">{{ book.title }}</p>
                <h1 class="text-2xl font-semibold">{{ chapter ? 'Ubah bab' : 'Bab baru' }}</h1>
            </div>
            <div class="flex gap-2 text-sm">
                <Link :href="`/admin/books/${book.id}/chapters`" class="rounded-xl border border-border px-4 py-2">Daftar bab</Link>
            </div>
        </div>

        <form class="mt-6 space-y-4 rounded-2xl border border-border bg-surface p-4" @submit.prevent="submit">
            <div class="grid gap-4 md:grid-cols-3">
                <div class="md:col-span-2">
                    <label for="title" class="block text-sm font-medium">Judul bab</label>
                    <input id="title" v-model="form.title" required class="mt-1 w-full rounded-xl border border-border px-3 py-2" />
                    <p v-if="form.errors.title" class="text-sm text-warning">{{ form.errors.title }}</p>
                </div>
                <div>
                    <label for="number" class="block text-sm font-medium">Nomor bab</label>
                    <input id="number" v-model.number="form.chapter_number" type="number" min="1" class="mt-1 w-full rounded-xl border border-border px-3 py-2" />
                    <p v-if="form.errors.chapter_number" class="text-sm text-warning">{{ form.errors.chapter_number }}</p>
                </div>
            </div>

            <div class="flex items-center gap-4">
                <label class="flex items-center gap-2 text-sm">
                    <input v-model="form.is_free" type="checkbox" class="size-4" />
                    Bab gratis
                </label>
                <span class="text-sm text-muted">{{ words }} kata (dihitung pada server setelah simpan)</span>
                <button type="button" class="text-sm text-primary" @click="preview = !preview">
                    {{ preview ? 'Sembunyikan pratinjau' : 'Pratinjau' }}
                </button>
            </div>

            <div>
                <label for="content" class="block text-sm font-medium">Isi bab (HTML: p, h2, h3, blockquote, ul, ol, li, em, strong, a, img)</label>
                <textarea id="content" v-model="form.content_html" rows="18" class="mt-1 w-full rounded-xl border border-border px-3 py-2 font-mono text-sm"></textarea>
                <p v-if="form.errors.content_html" class="text-sm text-warning">{{ form.errors.content_html }}</p>
            </div>

            <div v-if="preview" class="rounded-xl border border-border bg-paper p-4">
                <div class="reader-preview prose max-w-none" v-html="form.content_html"></div>
            </div>

            <button type="submit" :disabled="form.processing" class="rounded-xl bg-primary px-5 py-3 text-white disabled:opacity-60">
                Simpan bab
            </button>
        </form>

        <section v-if="chapter" class="mt-6 rounded-2xl border border-border bg-surface p-4">
            <h2 class="font-medium">Audio bab</h2>
            <p class="mt-1 text-sm text-muted">
                Status saat ini:
                <strong>{{ chapter.audio ? chapter.audio.status : 'belum ada audio' }}</strong>
                <span v-if="chapter.audio?.error_message" class="text-warning"> — {{ chapter.audio.error_message }}</span>
            </p>
            <form class="mt-3 grid gap-3 md:grid-cols-2" @submit.prevent="upload">
                <div class="md:col-span-2">
                    <label for="audio" class="block text-sm font-medium">File audio (mp3, m4a, aac, ogg, wav — maks 200 MB)</label>
                    <input id="audio" type="file" accept="audio/*,.mp3,.m4a,.aac,.ogg,.wav" class="mt-1 w-full rounded-xl border border-border px-3 py-2" @input="uploadForm.audio = ($event.target as HTMLInputElement).files?.[0] ?? null" />
                    <p v-if="uploadForm.errors.audio" class="text-sm text-warning">{{ uploadForm.errors.audio }}</p>
                </div>
                <div>
                    <label for="source" class="block text-sm font-medium">Sumber</label>
                    <select id="source" v-model="uploadForm.source_type" class="mt-1 w-full rounded-xl border border-border px-3 py-2">
                        <option value="human_narration">Narasi manusia</option>
                        <option value="generated_tts">TTS</option>
                    </select>
                </div>
                <div v-if="uploadForm.source_type === 'generated_tts'" class="grid gap-2 md:col-span-2 md:grid-cols-3">
                    <input v-model="uploadForm.tts_provider" placeholder="Provider TTS" aria-label="Provider TTS" class="rounded-xl border border-border px-3 py-2" />
                    <input v-model="uploadForm.voice_id" placeholder="Voice ID" aria-label="Voice ID" class="rounded-xl border border-border px-3 py-2" />
                    <input v-model="uploadForm.model_version" placeholder="Versi model" aria-label="Versi model" class="rounded-xl border border-border px-3 py-2" />
                </div>
                <div class="md:col-span-2">
                    <button type="submit" :disabled="uploadForm.processing || !uploadForm.audio" class="rounded-xl bg-ink px-5 py-3 text-white disabled:opacity-60">
                        Unggah audio
                    </button>
                </div>
            </form>
        </section>
    </Layout>
</template>
