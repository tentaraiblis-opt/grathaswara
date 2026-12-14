import { computed, ref } from 'vue';
import { defineStore } from 'pinia';
import { api, ApiError, tokenStore } from '@/lib/api';
import type { ReaderPreferences, User } from '@/lib/types';

export const useAuthStore = defineStore('auth', () => {
    const user = ref<User | null>(null);
    const ready = ref(false);
    const busy = ref(false);
    const error = ref<string | null>(null);

    const isLoggedIn = computed(() => user.value !== null);

    async function init() {
        if (!tokenStore.get()) {
            ready.value = true;
            return;
        }

        try {
            const response = await api.get<User>('/me');
            user.value = response.data;
        } catch (e) {
            if (e instanceof ApiError && e.status === 401) {
                tokenStore.clear();
            }
            user.value = null;
        } finally {
            ready.value = true;
        }
    }

    async function login(email: string, password: string) {
        busy.value = true;
        error.value = null;
        try {
            const response = await api.post<{ token: string; user: User }>('/auth/login', {
                email,
                password,
                device_name: 'web',
            });
            tokenStore.set(response.data.token);
            user.value = response.data.user;
        } catch (e) {
            error.value = e instanceof Error ? e.message : 'Gagal masuk.';
            throw e;
        } finally {
            busy.value = false;
        }
    }

    async function register(name: string, email: string, password: string, passwordConfirmation: string) {
        busy.value = true;
        error.value = null;
        try {
            const response = await api.post<{ token: string; user: User }>('/auth/register', {
                name,
                email,
                password,
                password_confirmation: passwordConfirmation,
                device_name: 'web',
            });
            tokenStore.set(response.data.token);
            user.value = response.data.user;
        } catch (e) {
            error.value = e instanceof Error ? e.message : 'Gagal mendaftar.';
            throw e;
        } finally {
            busy.value = false;
        }
    }

    async function logout() {
        try {
            await api.post('/auth/logout');
        } catch {
            // Token may already be gone; local sign-out still wins.
        }
        tokenStore.clear();
        user.value = null;
    }

    async function savePreferences(partial: Partial<ReaderPreferences>) {
        if (!user.value) return;
        user.value.preferences = { ...user.value.preferences, ...partial };
        try {
            const response = await api.put<{ preferences: ReaderPreferences }>('/me/preferences', partial);
            user.value.preferences = response.data.preferences;
        } catch {
            // Offline: keep the local value, sync on the next change.
        }
    }

    function applyUserPreferences(defaults: ReaderPreferences): ReaderPreferences {
        const stored = localStorage.getItem('rb_reader');
        const local = stored ? (JSON.parse(stored) as Partial<ReaderPreferences>) : {};
        return { ...defaults, ...local, ...(user.value?.preferences ?? {}) };
    }

    return { user, ready, busy, error, isLoggedIn, init, login, register, logout, savePreferences, applyUserPreferences };
});
