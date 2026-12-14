<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import Layout from '../Layout.vue';

defineProps<{
    logs: { data: Array<any>; links: Array<{ url: string | null; label: string; active: boolean }> };
    filters: { action?: string };
}>();

const filter = (event: Event) => {
    router.get('/admin/audit', { action: (event.target as HTMLInputElement).value }, { preserveState: true });
};
</script>

<template>
    <Head title="Audit Log" />
    <Layout>
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-semibold">Audit Log</h1>
            <input placeholder="Filter aksi, mis. book." aria-label="Filter aksi" class="rounded-xl border border-border px-3 py-2 text-sm" @change="filter" />
        </div>

        <div class="mt-4 overflow-x-auto rounded-2xl border border-border bg-surface">
            <table class="w-full text-sm">
                <thead class="bg-paper text-left">
                    <tr><th class="p-3">Waktu</th><th class="p-3">Aktor</th><th class="p-3">Aksi</th><th class="p-3">Target</th><th class="p-3">Metadata</th></tr>
                </thead>
                <tbody>
                    <tr v-for="log in logs.data" :key="log.id" class="border-t border-border">
                        <td class="p-3 whitespace-nowrap">{{ new Date(log.created_at).toLocaleString('id-ID') }}</td>
                        <td class="p-3">{{ log.actor?.name ?? 'Sistem' }}</td>
                        <td class="p-3">{{ log.action }}</td>
                        <td class="p-3 text-muted">{{ log.target_type }} #{{ log.target_id }}</td>
                        <td class="p-3 text-xs text-muted">{{ JSON.stringify(log.metadata) }}</td>
                    </tr>
                    <tr v-if="!logs.data.length"><td colspan="5" class="p-6 text-center text-muted">Belum ada catatan.</td></tr>
                </tbody>
            </table>
        </div>

        <nav class="mt-4 flex flex-wrap gap-1 text-sm">
            <a v-for="(link, index) in logs.links" :key="index" :href="link.url ?? '#'" class="rounded-lg border border-border px-3 py-2" :class="link.active ? 'bg-primary text-white' : 'bg-surface'" v-html="link.label" />
        </nav>
    </Layout>
</template>
