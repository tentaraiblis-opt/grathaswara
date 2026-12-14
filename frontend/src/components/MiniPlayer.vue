<script setup lang="ts">
import { computed } from 'vue';
import { usePlayerStore } from '@/stores/player';

const player = usePlayerStore();
const cover = computed(() => player.book?.cover_url ?? null);
</script>

<template>
    <div class="fixed inset-x-0 bottom-[57px] z-40 md:bottom-4" role="region" aria-label="Pemutar mini">
        <div class="mx-auto flex max-w-6xl items-center gap-3 border-t border-border bg-surface px-3 py-2 md:rounded-2xl md:border md:shadow-lg">
            <button class="flex min-w-0 flex-1 items-center gap-3 text-left" @click="player.expanded = true" aria-label="Buka pemutar penuh">
                <img v-if="cover" :src="cover" alt="" class="size-11 rounded-lg object-cover" />
                <span v-else class="size-11 rounded-lg bg-primary-soft" aria-hidden="true"></span>
                <span class="min-w-0">
                    <span class="block truncate text-sm font-medium">{{ player.chapter?.title ?? 'Audio' }}</span>
                    <span class="block truncate text-xs text-muted">{{ player.book?.title }}</span>
                </span>
            </button>

            <span v-if="player.buffering" class="text-xs text-muted" role="status">Buffering…</span>

            <button
                class="grid size-11 place-items-center rounded-full bg-primary text-white"
                :aria-label="player.playing ? 'Jeda' : 'Putar'"
                @click="player.toggle()"
            >
                <svg v-if="player.playing" viewBox="0 0 24 24" class="size-5" fill="currentColor" aria-hidden="true"><rect x="6" y="5" width="4" height="14" rx="1" /><rect x="14" y="5" width="4" height="14" rx="1" /></svg>
                <svg v-else viewBox="0 0 24 24" class="size-5" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z" /></svg>
            </button>

            <button class="grid size-9 place-items-center rounded-full text-muted" aria-label="Tutup pemutar" @click="player.close()">
                <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18" /></svg>
            </button>
        </div>

        <div v-if="player.error" class="mx-auto mt-1 max-w-6xl bg-warning px-3 py-1 text-xs text-white" role="alert">
            {{ player.error }}
            <button class="ml-2 underline" @click="player.retry()">Coba lagi</button>
        </div>
    </div>
</template>
