<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';

const form = useForm({ email: '', password: '', remember: false });

const submit = () => form.post('/admin/login', { onFinish: () => form.reset('password') });
</script>

<template>
    <Head title="Masuk Panel Admin" />
    <main class="flex min-h-screen items-center justify-center bg-paper px-4">
        <div class="w-full max-w-sm rounded-2xl border border-border bg-surface p-8">
            <h1 class="text-xl font-semibold text-ink">Masuk Panel Admin</h1>
            <p class="mt-1 text-sm text-muted">Kelola buku, bab, audio, dan publikasi.</p>

            <form class="mt-6 space-y-4" @submit.prevent="submit">
                <div>
                    <label for="email" class="block text-sm font-medium">Email</label>
                    <input id="email" v-model="form.email" type="email" autocomplete="username" required class="mt-1 w-full rounded-xl border border-border px-3 py-3" />
                    <p v-if="form.errors.email" class="mt-1 text-sm text-warning">{{ form.errors.email }}</p>
                </div>
                <div>
                    <label for="password" class="block text-sm font-medium">Kata sandi</label>
                    <input id="password" v-model="form.password" type="password" autocomplete="current-password" required class="mt-1 w-full rounded-xl border border-border px-3 py-3" />
                    <p v-if="form.errors.password" class="mt-1 text-sm text-warning">{{ form.errors.password }}</p>
                </div>
                <label class="flex items-center gap-2 text-sm">
                    <input v-model="form.remember" type="checkbox" class="size-4" />
                    Ingat saya
                </label>
                <button type="submit" :disabled="form.processing" class="w-full rounded-xl bg-primary px-4 py-3 font-medium text-white disabled:opacity-60">
                    Masuk
                </button>
            </form>
        </div>
    </main>
</template>
