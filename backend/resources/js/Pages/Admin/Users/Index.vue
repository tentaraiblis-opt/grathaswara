<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import Layout from '../Layout.vue';

const props = defineProps<{
    users: { data: Array<any>; links: Array<{ url: string | null; label: string; active: boolean }> };
    roles: Array<{ id: number; name: string; label: string }>;
    statuses: Array<{ value: string; label: string }>;
    filters: { q?: string };
}>();

const forms = props.users.data.map((user) => ({
    id: user.id,
    form: useForm({
        status: user.status,
        roles: user.roles?.map((role: any) => role.name) ?? [],
    }),
}));

const save = (id: number) => forms.find((f) => f.id === id)?.form.put(`/admin/users/${id}`, { preserveScroll: true });

const search = (event: Event) => {
    const value = (event.target as HTMLInputElement).value;
    router.get('/admin/users', { q: value }, { preserveState: true });
};
</script>

<template>
    <Head title="Pengguna" />
    <Layout>
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-semibold">Pengguna</h1>
            <input placeholder="Cari nama atau email" aria-label="Cari pengguna" class="rounded-xl border border-border px-3 py-2 text-sm" @change="search" />
        </div>

        <div class="mt-4 space-y-3">
            <div v-for="entry in forms" :key="entry.id" class="flex flex-wrap items-center gap-3 rounded-2xl border border-border bg-surface p-4">
                <div class="min-w-0 flex-1">
                    <p class="truncate font-medium">{{ users.data.find((u) => u.id === entry.id)?.name }}</p>
                    <p class="text-xs text-muted">{{ users.data.find((u) => u.id === entry.id)?.email }}</p>
                </div>
                <select v-model="entry.form.status" :aria-label="`Status pengguna ${entry.id}`" class="rounded-xl border border-border px-3 py-2 text-sm">
                    <option v-for="status in statuses" :key="status.value" :value="status.value">{{ status.label }}</option>
                </select>
                <div class="flex flex-wrap gap-2">
                    <label v-for="role in roles" :key="role.id" class="flex items-center gap-1 text-xs">
                        <input v-model="entry.form.roles" type="checkbox" :value="role.name" class="size-4" />
                        {{ role.label }}
                    </label>
                </div>
                <button class="rounded-xl bg-primary px-4 py-2 text-sm text-white" @click="save(entry.id)">Simpan</button>
            </div>
        </div>

        <nav class="mt-4 flex flex-wrap gap-1 text-sm">
            <a v-for="(link, index) in users.links" :key="index" :href="link.url ?? '#'" class="rounded-lg border border-border px-3 py-2" :class="link.active ? 'bg-primary text-white' : 'bg-surface'" v-html="link.label" />
        </nav>
    </Layout>
</template>
