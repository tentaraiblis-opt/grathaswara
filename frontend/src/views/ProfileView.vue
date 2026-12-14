<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import { api, ApiError } from '@/lib/api';
import ReaderSettings from '@/components/ReaderSettings.vue';
import { useAuthStore } from '@/stores/auth';
import { usePlayerStore } from '@/stores/player';

interface Session {
    id: number;
    name: string;
    last_used_at: string | null;
    created_at: string | null;
    is_current: boolean;
}

const auth = useAuthStore();
const player = usePlayerStore();
const router = useRouter();

const sessions = ref<Session[]>([]);
const message = ref<string | null>(null);
const error = ref<string | null>(null);
const busy = ref(false);
const verifying = ref(false);

const profile = ref({ name: auth.user?.name ?? '', email: auth.user?.email ?? '' });
const password = ref({ current_password: '', password: '', password_confirmation: '' });
const deletePassword = ref('');
const showDelete = ref(false);

async function loadSessions() {
    try {
        const response = await api.get<Session[]>('/auth/sessions');
        sessions.value = response.data;
    } catch {
        sessions.value = [];
    }
}

async function saveProfile() {
    busy.value = true;
    message.value = null;
    error.value = null;
    try {
        const response = await api.put<{ name: string; email: string }>('/me', profile.value);
        auth.user!.name = response.data.name;
        auth.user!.email = response.data.email;
        message.value = 'Profil diperbarui.';
    } catch (e) {
        error.value = e instanceof ApiError ? (Object.values(e.errors ?? {})[0]?.[0] ?? e.message) : 'Gagal menyimpan.';
    } finally {
        busy.value = false;
    }
}

async function changePassword() {
    busy.value = true;
    message.value = null;
    error.value = null;
    try {
        await api.put('/me', password.value);
        password.value = { current_password: '', password: '', password_confirmation: '' };
        message.value = 'Kata sandi diubah. Perangkat lain telah dikeluarkan.';
        await loadSessions();
    } catch (e) {
        error.value = e instanceof ApiError ? (Object.values(e.errors ?? {})[0]?.[0] ?? e.message) : 'Gagal mengubah kata sandi.';
    } finally {
        busy.value = false;
    }
}

async function revoke(session: Session) {
    await api.del(`/auth/sessions/${session.id}`);
    await loadSessions();
}

async function resendVerification() {
    verifying.value = true;
    try {
        await api.post('/auth/email/resend');
        message.value = 'Tautan verifikasi dikirim. Cek email Anda.';
    } catch {
        error.value = 'Tidak dapat mengirim ulang tautan verifikasi.';
    } finally {
        verifying.value = false;
    }
}

async function logout() {
    player.close();
    await auth.logout();
    router.push('/');
}

async function deleteAccount() {
    busy.value = true;
    error.value = null;
    try {
        await api.del('/me', { password: deletePassword.value });
        await auth.logout();
        router.push('/');
    } catch {
        error.value = 'Kata sandi salah. Akun tidak dihapus.';
    } finally {
        busy.value = false;
    }
}

onMounted(loadSessions);
</script>

<template>
    <div class="mx-auto max-w-2xl space-y-8">
        <header>
            <h1 class="text-2xl font-semibold">Profil</h1>
            <p class="mt-1 text-sm text-muted">{{ auth.user?.name }} · {{ auth.user?.email }}</p>
        </header>

        <p v-if="message" class="rounded-xl border border-success p-3 text-sm text-success" role="status">{{ message }}</p>
        <p v-if="error" class="rounded-xl border border-warning p-3 text-sm text-warning" role="alert">{{ error }}</p>

        <section v-if="!auth.user?.email_verified_at" class="rounded-2xl border border-warning p-4 text-sm">
            <p class="font-medium text-warning">Email belum terverifikasi.</p>
            <p class="mt-1 text-muted">Verifikasi agar dapat memulihkan akun saat lupa kata sandi.</p>
            <button class="mt-2 min-h-11 rounded-xl border border-warning px-4 py-2" :disabled="verifying" @click="resendVerification">
                {{ verifying ? 'Mengirim…' : 'Kirim ulang tautan verifikasi' }}
            </button>
        </section>

        <section class="rounded-2xl border border-border bg-surface p-4">
            <h2 class="font-medium">Data akun</h2>
            <form class="mt-3 grid gap-3" @submit.prevent="saveProfile">
                <div>
                    <label for="name" class="text-sm">Nama</label>
                    <input id="name" v-model="profile.name" required class="mt-1 w-full rounded-xl border border-border px-3 py-2" />
                </div>
                <div>
                    <label for="email" class="text-sm">Email</label>
                    <input id="email" v-model="profile.email" type="email" required class="mt-1 w-full rounded-xl border border-border px-3 py-2" />
                </div>
                <button class="w-fit min-h-11 rounded-xl bg-primary px-5 py-2 text-sm text-white" :disabled="busy">Simpan</button>
            </form>
        </section>

        <section class="rounded-2xl border border-border bg-surface p-4">
            <h2 class="font-medium">Preferensi baca &amp; dengar</h2>
            <p class="mt-1 text-sm text-muted">Tersimpan di akun Anda dan dipakai di semua perangkat.</p>
            <div class="mt-3"><ReaderSettings /></div>
            <div class="mt-4">
                <label for="speed" class="text-sm">Kecepatan audio</label>
                <select
                    id="speed"
                    class="mt-1 min-h-11 w-full rounded-xl border border-border px-3"
                    :value="String(auth.user?.preferences.playback_speed ?? 1)"
                    @change="player.setSpeed(Number(($event.target as HTMLSelectElement).value))"
                >
                    <option v-for="rate in [0.75, 1, 1.25, 1.5, 1.75, 2]" :key="rate" :value="String(rate)">{{ rate }}×</option>
                </select>
            </div>
        </section>

        <section class="rounded-2xl border border-border bg-surface p-4">
            <h2 class="font-medium">Perangkat &amp; sesi</h2>
            <ul class="mt-3 divide-y divide-border text-sm">
                <li v-for="session in sessions" :key="session.id" class="flex items-center justify-between gap-3 py-2">
                    <span class="min-w-0">
                        <span class="block truncate">{{ session.name }}</span>
                        <span class="block text-xs text-muted">{{ session.last_used_at ? new Date(session.last_used_at).toLocaleString('id-ID') : 'belum dipakai' }}</span>
                    </span>
                    <span v-if="session.is_current" class="rounded-lg bg-primary-soft px-2 py-1 text-xs text-primary">Perangkat ini</span>
                    <button v-else class="min-h-9 rounded-lg border border-border px-3 text-xs" @click="revoke(session)">Cabut</button>
                </li>
                <li v-if="!sessions.length" class="py-2 text-muted">Tidak ada sesi lain.</li>
            </ul>
        </section>

        <section class="rounded-2xl border border-border bg-surface p-4">
            <h2 class="font-medium">Ubah kata sandi</h2>
            <form class="mt-3 grid gap-3" @submit.prevent="changePassword">
                <input v-model="password.current_password" type="password" required placeholder="Kata sandi saat ini" aria-label="Kata sandi saat ini" class="rounded-xl border border-border px-3 py-2" />
                <input v-model="password.password" type="password" required placeholder="Kata sandi baru" aria-label="Kata sandi baru" class="rounded-xl border border-border px-3 py-2" />
                <input v-model="password.password_confirmation" type="password" required placeholder="Ulangi kata sandi baru" aria-label="Ulangi kata sandi baru" class="rounded-xl border border-border px-3 py-2" />
                <button class="w-fit min-h-11 rounded-xl bg-ink px-5 py-2 text-sm text-white" :disabled="busy">Ubah kata sandi</button>
            </form>
        </section>

        <section class="rounded-2xl border border-border bg-surface p-4">
            <h2 class="font-medium">Keluar</h2>
            <button class="mt-2 min-h-11 rounded-xl border border-border px-5 py-2 text-sm" @click="logout">Keluar dari perangkat ini</button>
        </section>

        <section class="rounded-2xl border border-warning p-4">
            <h2 class="font-medium text-warning">Hapus akun</h2>
            <p class="mt-1 text-sm text-muted">Menghapus akun akan menghapus progres, bookmark, dan data perpustakaan Anda.</p>
            <button class="mt-2 min-h-11 rounded-xl border border-warning px-4 py-2 text-sm text-warning" @click="showDelete = !showDelete">
                {{ showDelete ? 'Batal' : 'Hapus akun saya' }}
            </button>
            <form v-if="showDelete" class="mt-3 flex flex-wrap items-end gap-2" @submit.prevent="deleteAccount">
                <div class="flex-1">
                    <label for="delete-password" class="text-sm">Konfirmasi dengan kata sandi</label>
                    <input id="delete-password" v-model="deletePassword" type="password" required class="mt-1 w-full rounded-xl border border-border px-3 py-2" />
                </div>
                <button class="min-h-11 rounded-xl bg-warning px-4 py-2 text-sm text-white" :disabled="busy">Hapus permanen</button>
            </form>
        </section>
    </div>
</template>
