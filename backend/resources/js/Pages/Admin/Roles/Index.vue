<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import Layout from '../Layout.vue';

const props = defineProps<{
    roles: Array<any>;
    permissions: Array<{ id: number; name: string; label: string; group: string }>;
}>();

const forms = props.roles.map((role) => ({
    id: role.id,
    name: role.name,
    label: role.label,
    users: role.users_count,
    form: useForm({ permissions: role.permissions.map((p: any) => p.name) as string[] }),
}));

const groups = [...new Set(props.permissions.map((p) => p.group))];
const save = (id: number) => forms.find((f) => f.id === id)?.form.put(`/admin/roles/${id}`, { preserveScroll: true });
</script>

<template>
    <Head title="Role & Permission" />
    <Layout>
        <h1 class="text-2xl font-semibold">Role &amp; Permission</h1>
        <p class="mt-1 text-sm text-muted">Permission diperiksa di backend lewat policy dan gate, bukan hanya menu.</p>

        <div class="mt-4 space-y-4">
            <section v-for="role in forms" :key="role.id" class="rounded-2xl border border-border bg-surface p-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="font-medium">{{ role.label }} <span class="text-xs text-muted">({{ role.name }})</span></h2>
                        <p class="text-xs text-muted">{{ role.users }} pengguna</p>
                    </div>
                    <button class="rounded-xl bg-primary px-4 py-2 text-sm text-white" @click="save(role.id)">Simpan</button>
                </div>

                <div class="mt-3 grid gap-3 md:grid-cols-3">
                    <fieldset v-for="group in groups" :key="group" class="rounded-xl border border-border p-3">
                        <legend class="px-1 text-xs uppercase tracking-wide text-muted">{{ group }}</legend>
                        <label v-for="permission in permissions.filter((p) => p.group === group)" :key="permission.id" class="mt-1 flex items-start gap-2 text-xs">
                            <input v-model="role.form.permissions" type="checkbox" :value="permission.name" class="mt-0.5 size-4" />
                            <span>{{ permission.label }}</span>
                        </label>
                    </fieldset>
                </div>
            </section>
        </div>
    </Layout>
</template>
