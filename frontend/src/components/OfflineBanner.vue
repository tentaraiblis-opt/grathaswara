<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue';

const offline = ref(typeof navigator !== 'undefined' ? !navigator.onLine : false);

const update = () => (offline.value = !navigator.onLine);

onMounted(() => {
    window.addEventListener('online', update);
    window.addEventListener('offline', update);
});

onBeforeUnmount(() => {
    window.removeEventListener('online', update);
    window.removeEventListener('offline', update);
});
</script>

<template>
    <div v-if="offline" class="bg-warning px-4 py-2 text-center text-sm text-white" role="status">
        Anda sedang offline. Perpustakaan dan progres akan disinkronkan saat koneksi kembali.
    </div>
</template>
