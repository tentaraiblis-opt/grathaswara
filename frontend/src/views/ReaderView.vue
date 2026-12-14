<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { RouterLink, useRoute, useRouter } from 'vue-router';
import { api, deviceId } from '@/lib/api';
import { bookPercent, decodePosition, encodePosition } from '@/lib/progress';
import type { Chapter } from '@/lib/types';
import StateBlock from '@/components/StateBlock.vue';
import ReaderSettings from '@/components/ReaderSettings.vue';
import { useAuthStore } from '@/stores/auth';
import { useReaderStore } from '@/stores/reader';
import { usePlayerStore } from '@/stores/player';

const route = useRoute();
const router = useRouter();
const auth = useAuthStore();
const reader = useReaderStore();
const player = usePlayerStore();

const chapter = ref<Chapter | null>(null);
const loading = ref(true);
const error = ref<string | null>(null);
const showSettings = ref(false);
const bookmarkSaved = ref(false);
const article = ref<HTMLElement | null>(null);
const readingFraction = ref(0);

const chapterId = computed(() => Number(route.params.chapterId));
const chapterCount = computed(() => chapter.value?.book ? Number((chapter.value.book as unknown as { chapter_count?: number }).chapter_count ?? 0) : 0);

const HEADER_OFFSET = 96;
let saveTimer: number | undefined;
let scrollTick = 0;

function paragraphNodes(): HTMLElement[] {
    if (!article.value) return [];
    return Array.from(article.value.querySelectorAll<HTMLElement>('p, h2, h3, blockquote, li'));
}

/** Stable position: paragraph index + character offset, never scroll pixels. */
function currentPosition(): number {
    const nodes = paragraphNodes();
    if (!nodes.length) return 0;

    let index = 0;
    for (let i = 0; i < nodes.length; i++) {
        if (nodes[i].getBoundingClientRect().bottom > HEADER_OFFSET) {
            index = i;
            break;
        }
    }

    const node = nodes[index];
    const rect = node.getBoundingClientRect();
    const textLength = (node.textContent ?? '').length;
    const ratio = rect.height > 0 ? Math.min(1, Math.max(0, (HEADER_OFFSET - rect.top) / rect.height)) : 0;

    return encodePosition(index, Math.round(textLength * ratio));
}

function restorePosition(value: number | null | undefined) {
    if (!value) return;
    const { paragraph, offset } = decodePosition(value);
    const nodes = paragraphNodes();
    const node = nodes[paragraph];
    if (!node) return;

    const textLength = Math.max(1, (node.textContent ?? '').length);
    const ratio = Math.min(1, offset / textLength);
    const rect = node.getBoundingClientRect();
    const top = window.scrollY + rect.top - HEADER_OFFSET + rect.height * ratio;
    window.scrollTo({ top });
}

function onScroll() {
    const now = Date.now();
    if (now - scrollTick < 400) return;
    scrollTick = now;

    const nodes = paragraphNodes();
    if (!nodes.length || !article.value) return;

    const index = nodes.findIndex((node) => node.getBoundingClientRect().bottom > HEADER_OFFSET);
    readingFraction.value = index >= 0 ? index / nodes.length : 1;
}

async function load() {
    loading.value = true;
    error.value = null;
    bookmarkSaved.value = false;

    try {
        const response = await api.get<Chapter>(`/chapters/${chapterId.value}`);
        chapter.value = response.data;
        await nextTick();

        const saved = response.data.progress?.read_position ?? null;
        if (saved) restorePosition(saved);
    } catch (e) {
        error.value = e instanceof Error ? e.message : 'Bab tidak dapat dimuat.';
    } finally {
        loading.value = false;
    }
}

async function saveProgress(force = false) {
    if (!chapter.value || !auth.isLoggedIn || !article.value) return;

    const position = currentPosition();
    const percent = bookPercent(
        chapter.value.chapter_number,
        chapterCount.value || 1,
        readingFraction.value,
    );

    try {
        await api.put('/progress', {
            book_id: chapter.value.book?.id,
            chapter_id: chapter.value.id,
            mode: 'read',
            position_value: position,
            progress_percent: percent,
            device_id: deviceId(),
            client_updated_at: new Date().toISOString(),
        });
    } catch {
        // Reading never blocks on the network. The next tick retries.
        if (force) return;
    }
}

async function addBookmark() {
    if (!chapter.value || !auth.isLoggedIn) {
        router.push({ name: 'login', query: { redirect: route.fullPath } });
        return;
    }

    await api.post('/bookmarks', {
        chapter_id: chapter.value.id,
        position_value: currentPosition(),
        note: null,
    });
    bookmarkSaved.value = true;
}

async function listenToChapter() {
    if (!chapter.value?.book) return;

    const chapters = await api.get<Chapter[]>(`/books/${chapter.value.book.id}/chapters`);
    await player.loadQueue(
        chapters.data.filter((c) => c.audio),
        {
            id: chapter.value.book.id,
            title: chapter.value.book.title,
            slug: chapter.value.book.slug,
            cover_url: chapter.value.book.cover_url ?? null,
        },
        chapters.data.length,
    );
    await player.load(chapter.value.id, true);
    player.expanded = true;
}

watch(
    () => route.params.chapterId,
    () => void load(),
);

onMounted(() => {
    void load();
    window.addEventListener('scroll', onScroll, { passive: true });
    saveTimer = window.setInterval(() => void saveProgress(), 10000);
    document.addEventListener('visibilitychange', onVisibility);
});

onBeforeUnmount(() => {
    window.removeEventListener('scroll', onScroll);
    if (saveTimer) window.clearInterval(saveTimer);
    document.removeEventListener('visibilitychange', onVisibility);
    void saveProgress(true);
});

function onVisibility() {
    if (document.visibilityState === 'hidden') void saveProgress(true);
}
</script>

<template>
    <div class="reader min-h-screen" :data-reader-theme="reader.preferences.theme" :style="reader.cssVars">
        <header class="sticky top-0 z-30 border-b border-border" :style="{ background: 'var(--reader-bg)' }">
            <div class="mx-auto flex max-w-3xl items-center gap-2 px-3 py-2">
                <RouterLink
                    :to="chapter?.book ? `/buku/${chapter.book.slug}` : '/jelajah'"
                    class="grid size-11 place-items-center rounded-xl"
                    aria-label="Kembali ke detail buku"
                >
                    <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m15 6-6 6 6 6" stroke-linecap="round" /></svg>
                </RouterLink>

                <div class="min-w-0 flex-1">
                    <p class="truncate text-xs" :style="{ color: 'var(--reader-muted)' }">{{ chapter?.book?.title ?? 'Memuat…' }}</p>
                    <p class="truncate text-sm font-medium">{{ chapter?.title }}</p>
                </div>

                <button class="grid size-11 place-items-center rounded-xl" :aria-expanded="showSettings" aria-controls="reader-settings" aria-label="Pengaturan tampilan" @click="showSettings = !showSettings">
                    <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 7h10M18 7h2M4 17h4M12 17h8M14 4v6M8 14v6" stroke-linecap="round" /></svg>
                </button>
                <button class="grid size-11 place-items-center rounded-xl" :aria-label="bookmarkSaved ? 'Bookmark tersimpan' : 'Tandai halaman ini'" @click="addBookmark">
                    <svg viewBox="0 0 24 24" class="size-5" :fill="bookmarkSaved ? 'currentColor' : 'none'" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M7 4h10v16l-5-4-5 4z" stroke-linejoin="round" /></svg>
                </button>
            </div>

            <div v-if="showSettings" id="reader-settings" class="mx-auto max-w-3xl px-3 pb-3">
                <ReaderSettings />
            </div>
        </header>

        <main class="mx-auto px-5 py-8">
            <div v-if="loading" class="mx-auto max-w-[68ch] space-y-3" aria-busy="true">
                <div class="h-8 w-2/3 animate-pulse rounded bg-border/60"></div>
                <div v-for="n in 6" :key="n" class="h-4 animate-pulse rounded bg-border/40"></div>
            </div>

            <StateBlock v-else-if="error" title="Bab tidak dapat dibuka" :description="error" tone="error">
                <RouterLink to="/jelajah" class="min-h-11 rounded-xl bg-primary px-4 py-2 text-sm text-white">Kembali ke katalog</RouterLink>
            </StateBlock>

            <article v-else-if="chapter" ref="article" class="reader-body">
                <h1 class="mb-6 font-serif text-2xl font-semibold sm:text-3xl">
                    <span :style="{ color: 'var(--reader-muted)' }">{{ chapter.chapter_number }}. </span>{{ chapter.title }}
                </h1>

                <div v-html="chapter.content_html"></div>

                <p v-if="!auth.isLoggedIn" class="mt-8 rounded-xl border border-border p-3 text-sm" :style="{ color: 'var(--reader-muted)' }">
                    <RouterLink to="/masuk" class="font-medium text-primary">Masuk</RouterLink> untuk menyimpan progres baca dan melanjutkannya di perangkat lain.
                </p>

                <nav class="mt-10 flex items-center justify-between gap-3 border-t border-border pt-6 text-sm">
                    <RouterLink
                        v-if="chapter.navigation?.previous"
                        :to="`/baca/${chapter.navigation.previous.id}`"
                        class="min-h-11 rounded-xl border border-border px-4 py-2"
                    >
                        ← Bab sebelumnya
                    </RouterLink>
                    <span v-else></span>

                    <button v-if="chapter.audio" class="min-h-11 rounded-xl border border-primary px-4 py-2 font-medium text-primary" @click="listenToChapter">
                        Dengarkan bab ini
                    </button>

                    <RouterLink
                        v-if="chapter.navigation?.next"
                        :to="`/baca/${chapter.navigation.next.id}`"
                        class="min-h-11 rounded-xl border border-border px-4 py-2"
                    >
                        Bab berikutnya →
                    </RouterLink>
                </nav>
            </article>
        </main>
    </div>
</template>
