/// <reference types="vitest/config" />
import { defineConfig } from 'vite';
import vue from '@vitejs/plugin-vue';
import tailwindcss from '@tailwindcss/vite';
import { VitePWA } from 'vite-plugin-pwa';

export default defineConfig({
    plugins: [
        vue(),
        tailwindcss(),
        VitePWA({
            registerType: 'autoUpdate',
            includeAssets: ['icon.svg'],
            manifest: {
                name: 'Ruang Baca · Perpustakaan Digital',
                short_name: 'Ruang Baca',
                description: 'Baca dan dengarkan buku per bab, lanjutkan dari perangkat mana pun.',
                lang: 'id',
                start_url: '/',
                display: 'standalone',
                background_color: '#F7F6F2',
                theme_color: '#6254D8',
                icons: [
                    { src: '/icon-192.png', sizes: '192x192', type: 'image/png' },
                    { src: '/icon-512.png', sizes: '512x512', type: 'image/png' },
                ],
            },
            workbox: {
                navigateFallbackDenylist: [/^\/api/],
                runtimeCaching: [
                    {
                        urlPattern: /^https?:\/\/.*\/storage\/.*/,
                        handler: 'CacheFirst',
                        options: { cacheName: 'covers', expiration: { maxEntries: 200 } },
                    },
                ],
            },
        }),
    ],
    resolve: {
        alias: { '@': new URL('./src', import.meta.url).pathname },
    },
    server: {
        host: '0.0.0.0',
        port: 3000,
        // Hostnames come from the environment per runner: the preview hostname
        // changes between sandboxes. Never commit a blanket allow-all here.
        allowedHosts: (process.env.VITE_ALLOWED_HOSTS ?? '')
            .split(',')
            .map((host) => host.trim())
            .filter(Boolean),
        proxy: {
            '/api': { target: 'http://127.0.0.1:8000', changeOrigin: true },
            '/storage': { target: 'http://127.0.0.1:8000', changeOrigin: true },
        },
    },
    test: {
        environment: 'jsdom',
        globals: true,
    },
});
