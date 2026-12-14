<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { RouterLink, useRoute, useRouter } from 'vue-router';
import { api } from '@/lib/api';
import type { Book, Chapter } from '@/lib/types';
import { formatDate, formatDuration, formatTotalHours } from '@/lib/format';
import BookCard from '@/components/BookCard.vue';
import BookSkeleton from '@/components/BookSkeleton.vue';
import StateBlock from '@/components/StateBlock.vue';
import { useAuthStore } from '@/stores/auth';
import { usePlayerStore } from '@/stores/player';

const route = useRoute();
const router = useRouter();
const auth = useAuthStore();
const player = usePlayerStore();

const book = ref<Book | null>(null);
const loading = ref(true);
const error = ref<string | null>(null);
const expandedSynopsis = ref(false);
const saving = ref(false);

const chapters = computed<Chapter[]>(() => book.value?.chapters ?? []);
const audioChapters = computed(() => chapters.value.filter((chapter) => chapter.audio));

const readProgress = computed(() => book.value?.progress?.find((p) => p.mode === 'read'));
const listenProgress = computed(() => book.value?.progress?.find((p) => p.mode === 'listen'));

const readTarget = computed(() => {
    if (readProgress.value) return readProgress.value.chapter_id;
    return chapters.value[0]?.id ?? null;
});

const listenTarget = computed(() => {
    if (listenProgress.value) return listenProgress.value.chapter_id;
    return audioChapters.value[0]?.id ?? null;
});

const saved = computed(() => Boolean(book.value?.library));

async function load() {
    loading.value = true;
    error.value = null;
    try {
        const response = await api.get<Book>(`/books/${route.params.slug}`);
        book.value = response.data;
    } catch (e) {
        error.value = e instanceof Error ? e.message : 'Buku tidak dapat dimuat.';
    } finally {
        loading.value = false;
    }
}

async function startListening(chapterId: number | null = listenTarget.value) {
    if (!chapterId || !book.value) return;

    await player.loadQueue(
        chapters.value.filter((c) => c.audio),
        { id: book.value.id, title: book.value.title, slug: book.value.slug, cover_url: book.value.cover_url },
        chapters.value.length,
    );
    const resumePosition = listenProgress.value?.chapter_id === chapterId ? listenProgress.value.position_value : 0;
    await player.load(chapterId, false);
    if (resumePosition > 0 && player.audio) player.seek(resumePosition);
    await player.toggle();
    player.expanded = true;
}

async function toggleSave() {
    if (!book.value) return;
    if (!auth.isLoggedIn) {
        router.push({ name: 'login', query: { redirect: route.fullPath } });
        return;
    }

    saving.value = true;
    try {
        if (saved.value) {
            await api.del(`/library/${book.value.id}`);
            book.value.library = null;
        } else {
            await api.post('/library', { book_id: book.value.id, is_favorite: false });
            book.value.library = { library_status: 'saved', is_favorite: false };
        }
    } finally {
        saving.value = false;
    }
}

onMounted(load);
</script>

<template>
    <div>
        <div v-if="loading" class="grid gap-6 sm:grid-cols-[200px_1fr]" aria-busy="true">
            <BookSkeleton />
            <div class="space-y-3">
                <div class="h-8 w-2/3 animate-pulse rounded bg-border/70"></div>
                <div class="h-4 w-1/3 animate-pulse rounded bg-border/70"></div>
                <div class="h-24 animate-pulse rounded-2xl bg-border/50"></div>
            </div>
        </div>

        <StateBlock v-else-if="error || !book" title="Buku tidak ditemukan" :description="error ?? 'Periksa tautan atau kembali ke katalog.'" tone="error">
            <RouterLink to="/jelajah" class="min-h-11 rounded-xl bg-primary px-4 py-2 text-sm text-white">Ke katalog</RouterLink>
        </StateBlock>

        <div v-else class="space-y-8">
            <section class="grid gap-6 sm:grid-cols-[220px_1fr]">
                <div>
                    <img
                        v-if="book.cover_url"
                        :src="book.cover_url"
                        :alt="`Sampul ${book.title}`"
                        class="w-full rounded-2xl border border-border object-cover shadow-md"
                    />
                    <div v-else class="aspect-[2/3] w-full rounded-2xl bg-primary-soft" aria-hidden="true"></div>
                </div>

                <div>
                    <div class="flex flex-wrap gap-2 text-xs">
                        <span v-for="genre in book.genres" :key="genre.id" class="rounded-lg bg-primary-soft px-2 py-1 text-primary">{{ genre.name }}</span>
                        <span class="rounded-lg border border-border px-2 py-1 text-muted">{{ book.is_completed ? 'Tamat' : 'Berjalan' }}</span>
                        <span v-if="book.age_rating" class="rounded-lg border border-border px-2 py-1 text-muted">{{ book.age_rating }}+</span>
                    </div>

                    <h1 class="mt-3 font-serif text-3xl font-semibold leading-tight">{{ book.title }}</h1>
                    <p class="mt-1 text-muted">{{ book.author?.name }}</p>

                    <p class="mt-3 text-sm text-muted">
                        {{ chapters.length }} bab · {{ formatTotalHours(book.audio_duration_seconds) }} · diperbarui {{ formatDate(book.updated_at) }}
                    </p>

                    <div class="mt-3 text-sm" :class="expandedSynopsis ? '' : 'line-clamp-3'" v-html="book.synopsis ?? book.synopsis_excerpt"></div>
                    <button v-if="book.synopsis" class="mt-1 text-sm font-medium text-primary" @click="expandedSynopsis = !expandedSynopsis">
                        {{ expandedSynopsis ? 'Sembunyikan' : 'Selengkapnya' }}
                    </button>

                    <div class="mt-5 flex flex-wrap gap-2">
                        <RouterLink
                            v-if="readTarget"
                            :to="`/baca/${readTarget}`"
                            class="min-h-12 rounded-xl bg-primary px-6 py-3 text-sm font-medium text-white"
                        >
                            {{ readProgress ? 'Lanjutkan Baca' : 'Baca Sekarang' }}
                        </RouterLink>
                        <button
                            v-if="listenTarget"
                            class="min-h-12 rounded-xl border border-primary px-6 py-3 text-sm font-medium text-primary"
                            @click="startListening()"
                        >
                            {{ listenProgress ? 'Lanjutkan Dengar' : 'Dengarkan' }}
                        </button>
                        <button class="min-h-12 rounded-xl border border-border px-6 py-3 text-sm" :disabled="saving" @click="toggleSave">
                            {{ saved ? 'Tersimpan' : 'Simpan' }}
                        </button>
                    </div>

                    <p v-if="!auth.isLoggedIn" class="mt-3 text-xs text-muted">Masuk untuk menyimpan progres baca dan dengar.</p>
                </div>
            </section>

            <section>
                <h2 class="text-xl font-semibold">Daftar bab</h2>
                <ol class="mt-3 divide-y divide-border rounded-2xl border border-border bg-surface">
                    <li v-for="chapter in chapters" :key="chapter.id" class="flex flex-wrap items-center gap-3 p-4">
                        <span class="w-8 text-center text-sm text-muted">{{ chapter.chapter_number }}</span>
                        <div class="min-w-0 flex-1">
                            <RouterLink :to="`/baca/${chapter.id}`" class="font-medium hover:text-primary">{{ chapter.title }}</RouterLink>
                            <p class="text-xs text-muted">
                                {{ formatDate(chapter.published_at) }}
                                <span v-if="chapter.audio"> · audio {{ formatDuration(chapter.audio.duration_seconds) }}</span>
                                · {{ chapter.is_free ? 'Gratis' : 'Terkunci' }}
                            </p>
                        </div>
                        <span v-if="chapter.is_completed" class="rounded-lg bg-primary-soft px-2 py-1 text-xs text-primary">Selesai</span>
                        <button
                            v-if="chapter.audio"
                            class="grid size-11 place-items-center rounded-full border border-border"
                            :aria-label="`Dengarkan ${chapter.title}`"
                            @click="startListening(chapter.id)"
                        >
                            <svg viewBox="0 0 24 24" class="size-4" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z" /></svg>
                        </button>
                    </li>
                    <li v-if="!chapters.length" class="p-6 text-center text-sm text-muted">Belum ada bab terbit.</li>
                </ol>
            </section>

            <section v-if="book.similar?.length">
                <h2 class="text-xl font-semibold">Buku serupa</h2>
                <div class="mt-3 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
                    <BookCard v-for="item in book.similar" :key="item.id" :book="item" compact />
                </div>
            </section>
        </div>
    </div>
</template>
