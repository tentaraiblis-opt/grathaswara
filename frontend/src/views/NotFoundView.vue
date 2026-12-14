<script setup lang="ts">
import { RouterLink } from 'vue-router';
</script>

<template>
    <div class="py-16 text-center">
        <p class="text-sm font-semibold uppercase tracking-widest text-primary">404</p>
        <h1 class="mt-2 text-2xl font-semibold">Halaman tidak ditemukan</h1>
        <p class="mt-2 text-sm text-muted">Tautan mungkin sudah berubah atau buku telah diarsipkan.</p>
        <RouterLink to="/" class="mt-6 inline-flex min-h-11 items-center rounded-xl bg-primary px-5 py-2 text-sm text-white">Kembali ke beranda</RouterLink>
    </div>
</template>
