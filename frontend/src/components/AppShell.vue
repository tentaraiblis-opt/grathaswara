<script setup lang="ts">
import { computed } from 'vue';
import { RouterLink, useRoute } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import { usePlayerStore } from '@/stores/player';

const auth = useAuthStore();
const player = usePlayerStore();
const route = useRoute();

const isReader = computed(() => route.name === 'reader');

const bottomNav = [
    { label: 'Beranda', to: '/', icon: 'M3 11 12 3l9 8v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z' },
    { label: 'Jelajah', to: '/jelajah', icon: 'M11 4a7 7 0 1 1 0 14 7 7 0 0 1 0-14zm9 16-4.35-4.35' },
    { label: 'Perpustakaan', to: '/perpustakaan', icon: 'M4 5h4v14H4zM10 5h4v14h-4zM17 6l3 12-3 1z' },
    { label: 'Profil', to: '/profil', icon: 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zm-8 9a8 8 0 0 1 16 0' },
];
</script>

<template>
    <div :class="player.isActive ? 'pb-40 md:pb-28' : 'pb-24 md:pb-8'">
        <header v-if="!isReader" class="sticky top-0 z-30 border-b border-border bg-paper/95 backdrop-blur">
            <div class="mx-auto flex max-w-6xl items-center gap-4 px-4 py-3">
                <RouterLink to="/" class="flex items-center gap-2 text-lg font-semibold tracking-tight">
                    <span class="grid size-9 place-items-center rounded-xl bg-primary text-white" aria-hidden="true">RB</span>
                    Ruang Baca
                </RouterLink>

                <nav class="ml-6 hidden items-center gap-1 md:flex" aria-label="Navigasi utama">
                    <RouterLink v-for="item in bottomNav" :key="item.to" :to="item.to" class="min-h-11 rounded-xl px-3 py-2 text-sm hover:bg-primary-soft">
                        {{ item.label }}
                    </RouterLink>
                </nav>

                <div class="ml-auto flex items-center gap-2">
                    <RouterLink v-if="!auth.isLoggedIn" to="/masuk" class="min-h-11 rounded-xl bg-primary px-4 py-2 text-sm font-medium text-white">Masuk</RouterLink>
                    <RouterLink v-else to="/profil" class="flex min-h-11 items-center gap-2 rounded-xl px-2 py-1 text-sm">
                        <span class="grid size-8 place-items-center rounded-full bg-primary-soft font-medium text-primary">
                            {{ auth.user?.name?.charAt(0).toUpperCase() }}
                        </span>
                        <span class="hidden sm:inline">{{ auth.user?.name }}</span>
                    </RouterLink>
                </div>
            </div>
        </header>

        <main id="content" class="mx-auto w-full max-w-6xl px-4 py-6">
            <slot />
        </main>

        <!-- Mobile bottom navigation -->
        <nav v-if="!isReader" class="fixed inset-x-0 bottom-0 z-30 border-t border-border bg-surface md:hidden" aria-label="Navigasi utama">
            <ul class="grid grid-cols-4" :class="player.isActive ? 'mb-[68px]' : ''">
                <li v-for="item in bottomNav" :key="item.to">
                    <RouterLink :to="item.to" class="flex min-h-12 flex-col items-center gap-1 py-2 text-xs" active-class="text-primary font-medium">
                        <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path :d="item.icon" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        {{ item.label }}
                    </RouterLink>
                </li>
            </ul>
        </nav>
    </div>
</template>
