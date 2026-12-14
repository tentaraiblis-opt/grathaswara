<script setup lang="ts">
import { computed, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';

const page = usePage<any>();
const user = computed(() => page.props.auth?.user);
const permissions = computed<string[]>(() => user.value?.permissions ?? []);
const flash = computed(() => page.props.flash ?? {});
const mobileOpen = ref(false);

const can = (permission: string | null) => !permission || permissions.value.includes(permission);

const nav = [
    { label: 'Dashboard', href: '/admin', permission: null },
    { label: 'Buku', href: '/admin/books', permission: 'books.view' },
    { label: 'Penulis', href: '/admin/authors', permission: 'books.view' },
    { label: 'Genre', href: '/admin/genres', permission: 'books.view' },
    { label: 'Audio Bab', href: '/admin/audio', permission: 'chapters.view' },
    { label: 'Publikasi', href: '/admin/publications', permission: 'books.view' },
    { label: 'Pengguna', href: '/admin/users', permission: 'users.manage' },
    { label: 'Role & Permission', href: '/admin/roles', permission: 'roles.manage' },
    { label: 'Laporan', href: '/admin/reports', permission: 'reports.view' },
    { label: 'Audit Log', href: '/admin/audit', permission: 'audit.view' },
    { label: 'Pengaturan', href: '/admin/settings', permission: 'settings.manage' },
];

const logout = () => router.post('/admin/logout');
</script>

<template>
    <div class="min-h-full bg-paper">
        <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:p-3 focus:bg-surface">Lewati ke konten</a>

        <header class="border-b border-border bg-surface">
            <div class="mx-auto flex max-w-7xl items-center gap-4 px-4 py-3">
                <button class="rounded-lg border border-border px-3 py-2 text-sm md:hidden" @click="mobileOpen = !mobileOpen" aria-label="Buka menu">
                    Menu
                </button>
                <Link href="/admin" class="font-semibold text-ink">{{ page.props.appName }} <span class="text-muted">· Admin</span></Link>
                <div class="ml-auto flex items-center gap-3 text-sm">
                    <span class="hidden text-muted sm:inline">{{ user?.name }}</span>
                    <a :href="page.props.frontendUrl ?? '/'" class="hidden rounded-lg border border-border px-3 py-2 sm:inline">Lihat situs</a>
                    <button class="rounded-lg bg-ink px-3 py-2 text-surface" @click="logout">Keluar</button>
                </div>
            </div>
        </header>

        <div class="mx-auto flex max-w-7xl gap-6 px-4 py-6">
            <nav :class="mobileOpen ? 'block' : 'hidden'" class="w-full shrink-0 md:block md:w-56" aria-label="Navigasi admin">
                <ul class="space-y-1">
                    <li v-for="item in nav.filter((i) => can(i.permission))" :key="item.href">
                        <Link
                            :href="item.href"
                            class="block rounded-xl px-3 py-2 text-sm text-ink hover:bg-primary-soft"
                            :class="page.url.startsWith(item.href) && item.href !== '/admin' ? 'bg-primary-soft font-medium' : (page.url === '/admin' && item.href === '/admin' ? 'bg-primary-soft font-medium' : '')"
                        >
                            {{ item.label }}
                        </Link>
                    </li>
                </ul>
            </nav>

            <main id="main" class="min-w-0 flex-1">
                <div v-if="flash.success" class="mb-4 rounded-xl border border-success bg-surface px-4 py-3 text-sm text-success" role="status">
                    {{ flash.success }}
                </div>
                <div v-if="flash.error" class="mb-4 rounded-xl border border-warning bg-surface px-4 py-3 text-sm text-warning" role="alert">
                    {{ flash.error }}
                </div>
                <slot />
            </main>
        </div>
    </div>
</template>
