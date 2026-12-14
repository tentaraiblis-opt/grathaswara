<script setup lang="ts">
import { computed } from 'vue';
import { RouterLink } from 'vue-router';
import type { Book } from '@/lib/types';

const props = defineProps<{ book: Book; compact?: boolean }>();

const genres = computed(() => (props.book.genres ?? []).slice(0, 2));
const coverFallback = computed(() => `https://placehold.co/320x480/E7E5EE/77778A?text=${encodeURIComponent(props.book.title.slice(0, 24))}`);
</script>

<template>
    <article class="group">
        <RouterLink :to="`/buku/${book.slug}`" class="block rounded-2xl focus-visible:outline-none">
            <div class="overflow-hidden rounded-2xl border border-border bg-surface shadow-sm">
                <img
                    :src="book.cover_url ?? coverFallback"
                    :alt="`Sampul ${book.title}`"
                    loading="lazy"
                    class="aspect-[2/3] w-full object-cover transition group-hover:opacity-95"
                />
            </div>
            <h3 class="mt-2 line-clamp-2 text-sm font-semibold leading-snug sm:text-base">{{ book.title }}</h3>
            <p class="text-xs text-muted sm:text-sm">{{ book.author?.name ?? 'Penulis tidak diketahui' }}</p>

            <div v-if="!compact" class="mt-1 flex flex-wrap items-center gap-1.5 text-[11px]">
                <span v-for="genre in genres" :key="genre.id" class="rounded-lg bg-primary-soft px-2 py-0.5 text-primary">{{ genre.name }}</span>
                <span class="rounded-lg border border-border px-2 py-0.5 text-muted">{{ book.is_completed ? 'Tamat' : 'Berjalan' }}</span>
            </div>

            <div v-if="!compact" class="mt-1 flex items-center gap-2 text-[11px] text-muted" aria-label="Format tersedia">
                <span v-if="book.formats?.text" class="flex items-center gap-1">
                    <svg viewBox="0 0 24 24" class="size-3.5" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 5h7v14H4zM13 5h7v14h-7z" /></svg>
                    Baca
                </span>
                <span v-if="book.formats?.audio" class="flex items-center gap-1">
                    <svg viewBox="0 0 24 24" class="size-3.5" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 10v4M8 7v10M12 5v14M16 8v8M20 10v4" stroke-linecap="round" /></svg>
                    Dengar
                </span>
            </div>
        </RouterLink>
    </article>
</template>
