<script setup lang="ts">
import { ref } from 'vue';
import { RouterLink, useRoute, useRouter } from 'vue-router';
import { useAuthStore } from '@/stores/auth';

const auth = useAuthStore();
const route = useRoute();
const router = useRouter();

const email = ref('');
const password = ref('');
const localError = ref<string | null>(null);

async function submit() {
    localError.value = null;
    try {
        await auth.login(email.value, password.value);
        router.push(String(route.query.redirect ?? '/perpustakaan'));
    } catch {
        localError.value = auth.error;
    }
}
</script>

<template>
    <div class="mx-auto max-w-md py-8">
        <h1 class="text-2xl font-semibold">Masuk</h1>
        <p class="mt-1 text-sm text-muted">Lanjutkan membaca dan mendengarkan dari perangkat mana pun.</p>

        <form class="mt-6 space-y-4 rounded-2xl border border-border bg-surface p-5" @submit.prevent="submit">
            <div>
                <label for="email" class="text-sm font-medium">Email</label>
                <input id="email" v-model="email" type="email" required autocomplete="email" class="mt-1 w-full rounded-xl border border-border px-3 py-3" />
            </div>
            <div>
                <label for="password" class="text-sm font-medium">Kata sandi</label>
                <input id="password" v-model="password" type="password" required autocomplete="current-password" class="mt-1 w-full rounded-xl border border-border px-3 py-3" />
            </div>

            <p v-if="localError" class="text-sm text-warning" role="alert">{{ localError }}</p>

            <button type="submit" :disabled="auth.busy" class="w-full min-h-12 rounded-xl bg-primary px-4 py-3 font-medium text-white disabled:opacity-60">
                {{ auth.busy ? 'Memproses…' : 'Masuk' }}
            </button>

            <p class="text-sm text-muted">
                Belum punya akun?
                <RouterLink to="/daftar" class="font-medium text-primary">Daftar gratis</RouterLink>
            </p>
        </form>
    </div>
</template>
