<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import Layout from '../Layout.vue';

const props = defineProps<{
    audio: { data: Array<any>; links: Array<{ url: string | null; label: string; active: boolean }> };
    filters: { status?: string; q?: string };
    chaptersWithoutAudio: Array<{ id: number; title: string; chapter_number: number; book?: { title: string } }>;
}>();

const status = ref(props.filters.status ?? '');
const q = ref(props.filters.q ?? '');
const filter = () => router.get('/admin/audio', { status: status.value, q: q.value }, { preserveState: true });

const uploadForm = useForm({ chapter_id: props.chaptersWithoutAudio[0]?.id ?? null, audio: null as File | null, source_type: 'human_narration' });
const upload = () => {
    if (!uploadForm.chapter_id) return;
    uploadForm.post(`/admin/chapters/${uploadForm.chapter_id}/audio`, {
        forceFormData: true,
        onSuccess: () => uploadForm.reset('audio'),
    });
};

const retry = (id: number) => router.post(`/admin/audio/${id}/retry`, {}, { preserveScroll: true });
const archive = (id: number) => router.post(`/admin/audio/${id}/archive`, {}, { preserveScroll: true });
const remove = (id: number) => {
    if (confirm('Hapus file audio ini dari storage?')) router.delete(`/admin/audio/${id}`, { preserveScroll: true });
};

const duration = (seconds: number | null) => (seconds ? `${Math.floor(seconds / 60)}:${String(seconds % 60).padStart(2, '0')}` : '—');
</script>

<template>
    <Head title="Audio Bab" />
    <Layout>
        <h1 class="text-2xl font-semibold">Audio Bab</h1>
        <p class="mt-1 text-sm text-muted">Upload divalidasi di server: ekstensi, MIME asli, ukuran, dan isi file harus audio.</p>

        <form class="mt-4 flex flex-wrap gap-2" @submit.prevent="filter">
            <input v-model="q" placeholder="Cari judul bab" aria-label="Cari bab" class="rounded-xl border border-border px-3 py-2" />
            <select v-model="status" aria-label="Filter status audio" class="rounded-xl border border-border px-3 py-2">
                <option value="">Semua status</option>
                <option value="uploading">Uploading</option>
                <option value="processing">Processing</option>
                <option value="ready">Ready</option>
                <option value="failed">Failed</option>
                <option value="archived">Archived</option>
            </select>
            <button class="rounded-xl border border-border px-4 py-2">Terapkan</button>
        </form>

        <div class="mt-4 overflow-x-auto rounded-2xl border border-border bg-surface">
            <table class="w-full text-sm">
                <thead class="bg-paper text-left">
                    <tr>
                        <th class="p-3">Bab</th>
                        <th class="p-3">Status</th>
                        <th class="p-3">Durasi</th>
                        <th class="p-3">Sumber</th>
                        <th class="p-3">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="item in audio.data" :key="item.id" class="border-t border-border">
                        <td class="p-3">
                            <p class="font-medium">{{ item.chapter?.title }}</p>
                            <p class="text-xs text-muted">{{ item.chapter?.book?.title }} · bab {{ item.chapter?.chapter_number }}</p>
                        </td>
                        <td class="p-3">
                            <span class="rounded-lg px-2 py-1 text-xs" :class="item.status === 'ready' ? 'bg-success text-white' : item.status === 'failed' ? 'bg-warning text-white' : 'bg-paper'">
                                {{ item.status }}
                            </span>
                            <p v-if="item.error_message" class="mt-1 max-w-xs text-xs text-warning">{{ item.error_message }}</p>
                        </td>
                        <td class="p-3">{{ duration(item.duration_seconds) }}</td>
                        <td class="p-3 text-muted">{{ item.source_type }}</td>
                        <td class="p-3">
                            <div class="flex flex-wrap gap-2">
                                <button v-if="item.status === 'failed'" class="text-primary" @click="retry(item.id)">Coba lagi</button>
                                <button v-if="item.status !== 'archived'" class="text-muted" @click="archive(item.id)">Arsipkan</button>
                                <button class="text-warning" @click="remove(item.id)">Hapus</button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="!audio.data.length">
                        <td colspan="5" class="p-6 text-center text-muted">Belum ada audio.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <section class="mt-6 rounded-2xl border border-border bg-surface p-4">
            <h2 class="font-medium">Unggah audio cepat</h2>
            <form class="mt-3 grid gap-3 md:grid-cols-3" @submit.prevent="upload">
                <select v-model="uploadForm.chapter_id" aria-label="Pilih bab" class="rounded-xl border border-border px-3 py-2">
                    <option :value="null" disabled>Pilih bab tanpa audio</option>
                    <option v-for="chapter in chaptersWithoutAudio" :key="chapter.id" :value="chapter.id">
                        {{ chapter.book?.title }} · {{ chapter.chapter_number }}. {{ chapter.title }}
                    </option>
                </select>
                <input type="file" accept="audio/*" class="rounded-xl border border-border px-3 py-2" @input="uploadForm.audio = ($event.target as HTMLInputElement).files?.[0] ?? null" />
                <button type="submit" :disabled="uploadForm.processing" class="rounded-xl bg-primary px-4 py-2 text-white disabled:opacity-60">Unggah</button>
                <p v-if="uploadForm.errors.audio" class="text-sm text-warning md:col-span-3">{{ uploadForm.errors.audio }}</p>
            </form>
        </section>
    </Layout>
</template>
