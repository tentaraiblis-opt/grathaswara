<script setup lang="ts">
import { ref } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import { ApiError } from '@/lib/api';
import { useAuthStore } from '@/stores/auth';

const auth = useAuthStore();
const router = useRouter();

const name = ref('');
const email = ref('');
const password = ref('');
const confirmation = ref('');
const localError = ref<string | null>(null);

async function submit() {
    localError.value = null;

    if (password.value !== confirmation.value) {
        localError.value = 'Kata sandi dan konfirmasi tidak sama.';
        return;
    }

    try {
        await auth.register(name.value, email.value, password.value, confirmation.value);
        router.push('/');
    } catch (e) {
        localError.value = e instanceof ApiError ? (Object.values(e.errors ?? {})[0]?.[0] ?? e.message) : 'Gagal mendaftar.';
    }
}
</script>

<template>
    <div class="mx-auto max-w-md py-8">
        <h1 class="text-2xl font-semibold">Buat akun</h1>
        <p class="mt-1 text-sm text-muted">Gratis. Progres baca dan dengar tersimpan otomatis.</p>

        <form class="mt-6 space-y-4 rounded-2xl border border-border bg-surface p-5" @submit.prevent="submit">
            <div>
                <label for="name" class="text-sm font-medium">Nama</label>
                <input id="name" v-model="name" required minlength="2" class="mt-1 w-full rounded-xl border border-border px-3 py-3" />
            </div>
            <div>
                <label for="email" class="text-sm font-medium">Email</label>
                <input id="email" v-model="email" type="email" required autocomplete="email" class="mt-1 w-full rounded-xl border border-border px-3 py-3" />
            </div>
            <div>
                <label for="password" class="text-sm font-medium">Kata sandi</label>
                <input id="password" v-model="password" type="password" required minlength="8" autocomplete="new-password" class="mt-1 w-full rounded-xl border border-border px-3 py-3" />
                <p class="mt-1 text-xs text-muted">Minimal 8 karakter, berisi huruf dan angka.</p>
            </div>
            <div>
                <label for="confirmation" class="text-sm font-medium">Ulangi kata sandi</label>
                <input id="confirmation" v-model="confirmation" type="password" required class="mt-1 w-full rounded-xl border border-border px-3 py-3" />
            </div>

            <p v-if="localError" class="text-sm text-warning" role="alert">{{ localError }}</p>

            <button type="submit" :disabled="auth.busy" class="w-full min-h-12 rounded-xl bg-primary px-4 py-3 font-medium text-white disabled:opacity-60">
                {{ auth.busy ? 'Memproses…' : 'Daftar' }}
            </button>

            <p class="text-sm text-muted">
                Sudah punya akun?
                <RouterLink to="/masuk" class="font-medium text-primary">Masuk</RouterLink>
            </p>
        </form>
    </div>
</template>
