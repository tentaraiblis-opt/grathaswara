import { computed, ref, shallowRef, watch } from 'vue';
import { defineStore } from 'pinia';
import { api, deviceId } from '@/lib/api';
import { bookPercent } from '@/lib/progress';
import type { AudioAccess, Chapter } from '@/lib/types';
import { useAuthStore } from './auth';

const SPEEDS = [0.75, 1, 1.25, 1.5, 1.75, 2] as const;
const SAVE_INTERVAL_MS = 15000;

export const usePlayerStore = defineStore('player', () => {
    const auth = useAuthStore();

    const audio = shallowRef<HTMLAudioElement | null>(null);
    const chapter = ref<Chapter | null>(null);
    const book = ref<{ id: number; title: string; slug: string; cover_url: string | null } | null>(null);
    const queue = ref<Chapter[]>([]);
    const bookChapterCount = ref(0);

    const playing = ref(false);
    const loading = ref(false);
    const buffering = ref(false);
    const error = ref<string | null>(null);
    const ended = ref(false);

    const currentTime = ref(0);
    const duration = ref(0);
    const speed = ref(1);
    const expanded = ref(false);

    const sleepOption = ref<'end' | number | null>(null);
    const sleepEndsAt = ref<number | null>(null);
    const sleepRemaining = ref(0);

    let saveTimer: number | undefined;
    let sleepTicker: number | undefined;
    let attached = false;

    const isActive = computed(() => chapter.value !== null);
    const chapterIndex = computed(() => queue.value.findIndex((item) => item.id === chapter.value?.id));
    const hasNext = computed(() => chapterIndex.value >= 0 && chapterIndex.value < queue.value.length - 1);
    const hasPrevious = computed(() => chapterIndex.value > 0);
    const progressPercent = computed(() => (duration.value > 0 ? (currentTime.value / duration.value) * 100 : 0));

    function attach(element: HTMLAudioElement) {
        if (attached) return;
        attached = true;
        audio.value = element;

        element.addEventListener('timeupdate', () => {
            currentTime.value = element.currentTime;
            if (Number.isFinite(element.duration)) duration.value = element.duration;
        });
        element.addEventListener('durationchange', () => {
            if (Number.isFinite(element.duration)) duration.value = element.duration;
        });
        element.addEventListener('play', () => {
            playing.value = true;
            buffering.value = false;
            startSaveTimer();
        });
        element.addEventListener('pause', () => {
            playing.value = false;
            stopSaveTimer();
            void saveProgress();
        });
        element.addEventListener('waiting', () => (buffering.value = true));
        element.addEventListener('playing', () => (buffering.value = false));
        element.addEventListener('ended', () => void onEnded());
        element.addEventListener('error', () => {
            // Keep progress: the UI offers a retry instead of a reset.
            error.value = 'Audio gagal dimuat. Periksa koneksi lalu coba lagi.';
            playing.value = false;
            stopSaveTimer();
        });
    }

    async function loadQueue(chapters: Chapter[], bookInfo: typeof book.value, chapterCount: number) {
        queue.value = chapters;
        book.value = bookInfo;
        bookChapterCount.value = chapterCount;
    }

    async function load(chapterId: number, autoplay = true) {
        if (!audio.value) return;

        const target = queue.value.find((item) => item.id === chapterId);
        if (!target) {
            error.value = 'Bab tidak ditemukan di antrean.';
            return;
        }

        loading.value = true;
        error.value = null;
        ended.value = false;

        try {
            const response = await api.post<AudioAccess>(`/chapters/${chapterId}/audio-access`);
            const data = response.data;

            chapter.value = target;
            book.value = book.value ?? {
                id: target.book?.id ?? 0,
                title: data.chapter.book_title,
                slug: target.book?.slug ?? '',
                cover_url: data.chapter.cover_url,
            };
            duration.value = data.duration_seconds ?? 0;
            currentTime.value = 0;
            audio.value.src = data.url;
            audio.value.playbackRate = speed.value;
            audio.value.load();

            setupMediaSession();

            if (autoplay) {
                await audio.value.play().catch(() => {
                    // Autoplay can be blocked until the first user gesture.
                    playing.value = false;
                });
            }
        } catch (e) {
            error.value = e instanceof Error ? e.message : 'Audio tidak dapat diputar.';
            playing.value = false;
        } finally {
            loading.value = false;
        }
    }

    async function toggle() {
        if (!audio.value || !chapter.value) return;

        if (playing.value) {
            audio.value.pause();
        } else {
            if (!audio.value.src) {
                await load(chapter.value.id, true);
                return;
            }
            try {
                await audio.value.play();
            } catch {
                error.value = 'Tidak dapat memutar audio. Ketuk putar lagi.';
            }
        }
    }

    function seek(seconds: number) {
        if (!audio.value) return;
        const bounded = Math.min(Math.max(0, seconds), duration.value || seconds);
        audio.value.currentTime = bounded;
        currentTime.value = bounded;
        void saveProgress();
    }

    function skip(delta: number) {
        seek(currentTime.value + delta);
    }

    function setSpeed(value: number) {
        speed.value = value;
        if (audio.value) audio.value.playbackRate = value;
        void auth.savePreferences({ playback_speed: value });
    }

    function cycleSpeed() {
        const index = SPEEDS.indexOf(speed.value as (typeof SPEEDS)[number]);
        setSpeed(SPEEDS[(index + 1) % SPEEDS.length]);
    }

    async function next() {
        if (!hasNext.value) {
            ended.value = true;
            return;
        }
        const target = queue.value[chapterIndex.value + 1];
        if (!target.audio) {
            error.value = 'Bab berikutnya belum punya audio.';
            return;
        }
        await load(target.id, true);
    }

    async function previous() {
        if (!hasPrevious.value) return;
        await load(queue.value[chapterIndex.value - 1].id, true);
    }

    function retry() {
        if (chapter.value) void load(chapter.value.id, true);
    }

    async function onEnded() {
        await saveProgress(true, 100);

        if (sleepOption.value === 'end') {
            clearSleep();
            playing.value = false;
            return;
        }

        if (hasNext.value) {
            await next();
        } else {
            playing.value = false;
            ended.value = true;
        }
    }

    function startSaveTimer() {
        stopSaveTimer();
        saveTimer = window.setInterval(() => void saveProgress(), SAVE_INTERVAL_MS);
    }

    function stopSaveTimer() {
        if (saveTimer) window.clearInterval(saveTimer);
        saveTimer = undefined;
    }

    let lastSavedSecond = -1;

    async function saveProgress(force = false, percentOverride?: number) {
        if (!chapter.value || !auth.isLoggedIn) return;

        const second = Math.floor(currentTime.value);
        if (!force && second === lastSavedSecond) return;
        lastSavedSecond = second;

        const percent = percentOverride ?? bookPercent(chapter.value.chapter_number, bookChapterCount.value || 1, progressPercent.value / 100);

        try {
            await api.put('/progress', {
                book_id: book.value?.id,
                chapter_id: chapter.value.id,
                mode: 'listen',
                position_value: second,
                progress_percent: Math.min(100, Math.round(percent * 10) / 10),
                device_id: deviceId(),
                client_updated_at: new Date().toISOString(),
            });
        } catch {
            // Offline: progress is queued implicitly by the next save.
        }
    }

    function setSleep(option: 'end' | number | null) {
        clearSleep();
        sleepOption.value = option;

        if (option === 'end') {
            sleepEndsAt.value = null;
            sleepRemaining.value = 0;
            return;
        }

        if (typeof option === 'number') {
            sleepEndsAt.value = Date.now() + option * 60000;
            sleepRemaining.value = option * 60;
            sleepTicker = window.setInterval(() => {
                const remaining = Math.max(0, Math.round(((sleepEndsAt.value ?? 0) - Date.now()) / 1000));
                sleepRemaining.value = remaining;
                if (remaining <= 0) {
                    audio.value?.pause();
                    clearSleep();
                }
            }, 1000);
        }

        void auth.savePreferences({ sleep_timer_minutes: typeof option === 'number' ? option : 0 });
    }

    function clearSleep() {
        if (sleepTicker) window.clearInterval(sleepTicker);
        sleepTicker = undefined;
        sleepOption.value = null;
        sleepEndsAt.value = null;
        sleepRemaining.value = 0;
    }

    function setupMediaSession() {
        if (!('mediaSession' in navigator) || !chapter.value) return;

        navigator.mediaSession.metadata = new MediaMetadata({
            title: chapter.value.title,
            artist: book.value?.title ?? 'Ruang Baca',
            album: `${chapter.value.chapter_number}. ${chapter.value.title}`,
            artwork: book.value?.cover_url
                ? [{ src: book.value.cover_url, sizes: '512x512', type: 'image/svg+xml' }]
                : [],
        });

        navigator.mediaSession.setActionHandler('play', () => void toggle());
        navigator.mediaSession.setActionHandler('pause', () => audio.value?.pause());
        navigator.mediaSession.setActionHandler('seekbackward', () => skip(-15));
        navigator.mediaSession.setActionHandler('seekforward', () => skip(15));
        navigator.mediaSession.setActionHandler('previoustrack', () => void previous());
        navigator.mediaSession.setActionHandler('nexttrack', () => void next());
        navigator.mediaSession.setActionHandler('seekto', (details) => {
            if (typeof details.seekTime === 'number') seek(details.seekTime);
        });
    }

    // Save on app hide/close so progress survives a closed tab.
    if (typeof document !== 'undefined') {
        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'hidden') void saveProgress(true);
        });
        window.addEventListener('pagehide', () => void saveProgress(true));
    }

    watch(speed, (value) => {
        if (audio.value) audio.value.playbackRate = value;
    });

    function close() {
        audio.value?.pause();
        if (audio.value) audio.value.removeAttribute('src');
        chapter.value = null;
        book.value = null;
        queue.value = [];
        playing.value = false;
        expanded.value = false;
        error.value = null;
        ended.value = false;
        currentTime.value = 0;
        duration.value = 0;
        clearSleep();
    }

    return {
        audio,
        chapter,
        book,
        queue,
        playing,
        loading,
        buffering,
        error,
        ended,
        currentTime,
        duration,
        speed,
        expanded,
        sleepOption,
        sleepRemaining,
        isActive,
        hasNext,
        hasPrevious,
        progressPercent,
        speeds: SPEEDS,
        attach,
        loadQueue,
        load,
        toggle,
        seek,
        skip,
        setSpeed,
        cycleSpeed,
        next,
        previous,
        retry,
        saveProgress,
        setSleep,
        clearSleep,
        close,
    };
});
