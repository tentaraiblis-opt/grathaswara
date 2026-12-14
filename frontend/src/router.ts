import { createRouter, createWebHistory } from 'vue-router';
import { tokenStore } from '@/lib/api';

const routes = [
    { path: '/', name: 'home', component: () => import('@/views/HomeView.vue') },
    { path: '/jelajah', name: 'browse', component: () => import('@/views/BrowseView.vue') },
    { path: '/buku/:slug', name: 'book', component: () => import('@/views/BookDetailView.vue') },
    { path: '/baca/:chapterId', name: 'reader', component: () => import('@/views/ReaderView.vue') },
    { path: '/perpustakaan', name: 'library', component: () => import('@/views/LibraryView.vue'), meta: { requiresAuth: true } },
    { path: '/profil', name: 'profile', component: () => import('@/views/ProfileView.vue'), meta: { requiresAuth: true } },
    { path: '/masuk', name: 'login', component: () => import('@/views/LoginView.vue') },
    { path: '/daftar', name: 'register', component: () => import('@/views/RegisterView.vue') },
    { path: '/:pathMatch(.*)*', name: 'not-found', component: () => import('@/views/NotFoundView.vue') },
];

export const router = createRouter({
    history: createWebHistory(),
    routes,
    scrollBehavior(to, from, saved) {
        if (saved) return saved;
        if (to.name === 'reader') return { top: 0 };
        return { top: 0 };
    },
});

router.beforeEach((to) => {
    if (to.meta.requiresAuth && !tokenStore.get()) {
        return { name: 'login', query: { redirect: to.fullPath } };
    }
    return true;
});
