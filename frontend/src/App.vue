<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { RouterView } from 'vue-router';
import AppShell from '@/components/AppShell.vue';
import MiniPlayer from '@/components/MiniPlayer.vue';
import FullPlayer from '@/components/FullPlayer.vue';
import OfflineBanner from '@/components/OfflineBanner.vue';
import { usePlayerStore } from '@/stores/player';
import { useReaderStore } from '@/stores/reader';

const player = usePlayerStore();
const reader = useReaderStore();
const audioElement = ref<HTMLAudioElement | null>(null);

const theme = computed(() => reader.preferences.theme);

onMounted(() => {
    if (audioElement.value) player.attach(audioElement.value);
    document.documentElement.dataset.theme = theme.value === 'dark' ? 'dark' : 'light';
});

const playerOpen = computed(() => player.isActive);

defineExpose({ audioElement });
</script>

<template>
    <div class="min-h-screen bg-paper text-ink" :data-reader-theme="theme">
        <a href="#content" class="sr-only-focusable fixed left-3 top-3 z-50 rounded-lg bg-surface px-3 py-2">Lewati ke konten</a>

        <OfflineBanner />

        <AppShell>
            <RouterView v-slot="{ Component }">
                <component :is="Component" />
            </RouterView>
        </AppShell>

        <MiniPlayer v-if="playerOpen" />
        <FullPlayer v-if="playerOpen && player.expanded" />

        <!-- One shared audio element for the whole app: playback survives navigation. -->
        <audio ref="audioElement" preload="metadata" class="hidden"></audio>
    </div>
</template>
