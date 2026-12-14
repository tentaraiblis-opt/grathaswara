<script setup lang="ts">
defineProps<{ title: string; description?: string; tone?: 'empty' | 'error' }>();
</script>

<template>
    <div class="rounded-2xl border border-border bg-surface p-8 text-center" :role="tone === 'error' ? 'alert' : 'status'">
        <p class="font-medium">{{ title }}</p>
        <p v-if="description" class="mx-auto mt-1 max-w-md text-sm text-muted">{{ description }}</p>
        <div class="mt-4 flex justify-center gap-2">
            <slot />
        </div>
    </div>
</template>
