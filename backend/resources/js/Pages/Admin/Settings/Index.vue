<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import Layout from '../Layout.vue';

const props = defineProps<{
    settings: Record<string, string | null>;
    environment: Record<string, string | number | boolean>;
}>();

const form = useForm({
    site_tagline: props.settings.site_tagline ?? '',
    support_email: props.settings.support_email ?? '',
    maintenance_notice: props.settings.maintenance_notice ?? '',
});

const save = () => form.put('/admin/settings', { preserveScroll: true });
</script>

<template>
    <Head title="Pengaturan" />
    <Layout>
        <h1 class="text-2xl font-semibold">Pengaturan</h1>

        <form class="mt-4 grid gap-3 rounded-2xl border border-border bg-surface p-4" @submit.prevent="save">
            <div>
                <label for="tagline" class="block text-sm font-medium">Tagline situs</label>
                <input id="tagline" v-model="form.site_tagline" class="mt-1 w-full rounded-xl border border-border px-3 py-2" />
            </div>
            <div>
                <label for="support" class="block text-sm font-medium">Email dukungan</label>
                <input id="support" v-model="form.support_email" type="email" class="mt-1 w-full rounded-xl border border-border px-3 py-2" />
            </div>
            <div>
                <label for="maintenance" class="block text-sm font-medium">Pemberitahuan</label>
                <textarea id="maintenance" v-model="form.maintenance_notice" rows="3" class="mt-1 w-full rounded-xl border border-border px-3 py-2"></textarea>
            </div>
            <button type="submit" :disabled="form.processing" class="w-fit rounded-xl bg-primary px-5 py-3 text-white disabled:opacity-60">Simpan</button>
        </form>

        <section class="mt-6 rounded-2xl border border-border bg-surface p-4 text-sm">
            <h2 class="font-medium">Konfigurasi environment</h2>
            <p class="mt-1 text-muted">Nilai berikut dibaca dari environment, bukan dari database. Ubah lewat .env atau secret manager.</p>
            <dl class="mt-3 grid gap-2 sm:grid-cols-2">
                <div v-for="(value, key) in environment" :key="key" class="rounded-xl border border-border p-3">
                    <dt class="text-xs uppercase tracking-wide text-muted">{{ key }}</dt>
                    <dd class="mt-1 break-words">{{ String(value) }}</dd>
                </div>
            </dl>
        </section>
    </Layout>
</template>
