<script setup lang="ts">
import { computed, ref } from 'vue';
import { formatDuration } from '@/lib/format';
import { usePlayerStore } from '@/stores/player';

const player = usePlayerStore();
const showQueue = ref(false);

const cover = computed(() => player.book?.cover_url ?? null);
const remaining = computed(() => Math.max(0, (player.duration || 0) - player.currentTime));

const sleepLabel = computed(() => {
    if (player.sleepOption === 'end') return 'Akhir bab';
    if (typeof player.sleepOption === 'number') {
        return `${Math.ceil(player.sleepRemaining / 60)} mnt`;
    }
    return 'Timer tidur';
});

const onSeek = (event: Event) => {
    player.seek(Number((event.target as HTMLInputElement).value));
};
</script>

<template>
    <div class="fixed inset-0 z-50 flex items-end justify-center bg-ink/40 p-0 md:items-center md:p-6" role="dialog" aria-modal="true" aria-label="Pemutar audio penuh" @click.self="player.expanded = false">
        <div class="player-sheet w-full max-w-lg rounded-t-3xl bg-surface p-5 shadow-2xl md:rounded-3xl">
            <div class="flex items-center justify-between">
                <button class="min-h-11 rounded-xl px-2 text-sm text-muted" aria-label="Tutup pemutar" @click="player.expanded = false">⌄ Tutup</button>
                <p class="text-xs uppercase tracking-wide text-muted">Sedang didengarkan</p>
                <span class="w-14"></span>
            </div>

            <div class="mt-4 flex flex-col items-center">
                <img v-if="cover" :src="cover" :alt="`Sampul ${player.book?.title}`" class="size-44 rounded-2xl object-cover shadow-lg" />
                <div v-else class="size-44 rounded-2xl bg-primary-soft" aria-hidden="true"></div>

                <h2 class="mt-4 line-clamp-2 text-center text-lg font-semibold">{{ player.chapter?.title }}</h2>
                <p class="text-sm text-muted">{{ player.book?.title }} · Bab {{ player.chapter?.chapter_number }}</p>
            </div>

            <div class="mt-4">
                <input
                    type="range"
                    min="0"
                    :max="player.duration || 0"
                    step="1"
                    :value="player.currentTime"
                    class="w-full accent-[var(--color-primary)]"
                    aria-label="Posisi audio"
                    :aria-valuetext="`${formatDuration(player.currentTime)} dari ${formatDuration(player.duration)}`"
                    @input="onSeek"
                />
                <div class="flex justify-between text-xs text-muted">
                    <span>{{ formatDuration(player.currentTime) }}</span>
                    <span>-{{ formatDuration(remaining) }}</span>
                </div>
            </div>

            <div v-if="player.error" class="mt-3 rounded-xl border border-warning p-3 text-sm text-warning" role="alert">
                {{ player.error }}
                <button class="ml-2 underline" @click="player.retry()">Coba lagi</button>
            </div>

            <p v-if="player.buffering" class="mt-3 text-center text-xs text-muted" role="status">Memuat audio…</p>

            <div class="mt-4 flex items-center justify-center gap-4">
                <button class="grid size-11 place-items-center rounded-full border border-border" aria-label="Bab sebelumnya" :disabled="!player.hasPrevious" @click="player.previous()">
                    <svg viewBox="0 0 24 24" class="size-5" fill="currentColor" aria-hidden="true"><path d="M6 5h2v14H6zM20 5v14L9 12z" /></svg>
                </button>
                <button class="grid size-11 place-items-center rounded-full border border-border" aria-label="Mundur 15 detik" @click="player.skip(-15)">
                    <span class="text-xs font-semibold">15</span>
                </button>
                <button class="grid size-16 place-items-center rounded-full bg-primary text-white" :aria-label="player.playing ? 'Jeda' : 'Putar'" @click="player.toggle()">
                    <svg v-if="player.playing" viewBox="0 0 24 24" class="size-7" fill="currentColor" aria-hidden="true"><rect x="6" y="5" width="4" height="14" rx="1" /><rect x="14" y="5" width="4" height="14" rx="1" /></svg>
                    <svg v-else viewBox="0 0 24 24" class="size-7" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z" /></svg>
                </button>
                <button class="grid size-11 place-items-center rounded-full border border-border" aria-label="Maju 15 detik" @click="player.skip(15)">
                    <span class="text-xs font-semibold">15</span>
                </button>
                <button class="grid size-11 place-items-center rounded-full border border-border" aria-label="Bab berikutnya" :disabled="!player.hasNext" @click="player.next()">
                    <svg viewBox="0 0 24 24" class="size-5" fill="currentColor" aria-hidden="true"><path d="M16 5h2v14h-2zM4 5v14l11-7z" /></svg>
                </button>
            </div>

            <div class="mt-4 flex items-center justify-between gap-2">
                <button class="min-h-11 rounded-xl border border-border px-3 text-sm" :aria-label="`Kecepatan ${player.speed} kali`" @click="player.cycleSpeed()">
                    {{ player.speed }}×
                </button>

                <div class="flex items-center gap-2">
                    <button class="min-h-11 rounded-xl border border-border px-3 text-sm" :aria-label="`Timer tidur: ${sleepLabel}`" @click="player.setSleep(player.sleepOption ? null : 30)">
                        {{ sleepLabel }}
                    </button>
                    <select
                        class="min-h-11 rounded-xl border border-border bg-surface px-2 text-sm"
                        aria-label="Pilih timer tidur"
                        :value="player.sleepOption === null ? '' : String(player.sleepOption)"
                        @change="player.setSleep(($event.target as HTMLSelectElement).value === 'end' ? 'end' : ($event.target as HTMLSelectElement).value ? Number(($event.target as HTMLSelectElement).value) : null)"
                    >
                        <option value="">Tanpa timer</option>
                        <option value="15">15 menit</option>
                        <option value="30">30 menit</option>
                        <option value="45">45 menit</option>
                        <option value="60">60 menit</option>
                        <option value="end">Akhir bab</option>
                    </select>
                </div>

                <button class="min-h-11 rounded-xl border border-border px-3 text-sm" @click="showQueue = !showQueue">
                    {{ showQueue ? 'Sembunyikan' : 'Daftar bab' }}
                </button>
            </div>

            <div v-if="player.ended" class="mt-3 rounded-xl bg-primary-soft p-3 text-center text-sm text-primary" role="status">
                Bab terakhir selesai. Pilih bab lain atau tutup pemutar.
            </div>

            <ol v-if="showQueue" class="mt-3 max-h-56 space-y-1 overflow-y-auto">
                <li v-for="item in player.queue" :key="item.id">
                    <button
                        class="flex w-full items-center justify-between gap-2 rounded-xl px-3 py-2 text-left text-sm"
                        :class="item.id === player.chapter?.id ? 'bg-primary-soft text-primary' : 'hover:bg-paper'"
                        :disabled="!item.audio"
                        @click="player.load(item.id, true)"
                    >
                        <span class="truncate">{{ item.chapter_number }}. {{ item.title }}</span>
                        <span class="shrink-0 text-xs text-muted">{{ item.audio ? formatDuration(item.audio.duration_seconds) : 'tanpa audio' }}</span>
                    </button>
                </li>
            </ol>
        </div>
    </div>
</template>
