<script setup lang="ts">
import { useReaderStore } from '@/stores/reader';

const reader = useReaderStore();
</script>

<template>
    <div class="grid gap-4 rounded-2xl border border-border bg-surface p-4 text-sm">
        <div>
            <label for="font-size" class="font-medium">Ukuran huruf</label>
            <input
                id="font-size"
                type="range"
                min="14"
                max="30"
                step="1"
                class="mt-2 w-full accent-[var(--color-primary)]"
                :value="reader.preferences.font_size"
                @input="reader.update({ font_size: Number(($event.target as HTMLInputElement).value) })"
            />
            <p class="text-xs text-muted">{{ reader.preferences.font_size }} px</p>
        </div>

        <div>
            <label for="line-height" class="font-medium">Tinggi baris</label>
            <input
                id="line-height"
                type="range"
                min="1.3"
                max="2.2"
                step="0.1"
                class="mt-2 w-full accent-[var(--color-primary)]"
                :value="reader.preferences.line_height"
                @input="reader.update({ line_height: Number(($event.target as HTMLInputElement).value) })"
            />
        </div>

        <fieldset>
            <legend class="font-medium">Jenis huruf</legend>
            <div class="mt-2 flex flex-wrap gap-2">
                <button
                    v-for="family in (['literata', 'lora', 'inter', 'system'] as const)"
                    :key="family"
                    class="min-h-11 rounded-xl border px-3 capitalize"
                    :class="reader.preferences.font_family === family ? 'border-primary bg-primary-soft text-primary' : 'border-border'"
                    @click="reader.update({ font_family: family })"
                >
                    {{ family }}
                </button>
            </div>
        </fieldset>

        <fieldset>
            <legend class="font-medium">Tema baca</legend>
            <div class="mt-2 flex gap-2">
                <button
                    v-for="theme in (['light', 'sepia', 'dark'] as const)"
                    :key="theme"
                    class="min-h-11 rounded-xl border px-3 capitalize"
                    :class="reader.preferences.theme === theme ? 'border-primary bg-primary-soft text-primary' : 'border-border'"
                    @click="reader.update({ theme })"
                >
                    {{ theme === 'light' ? 'Terang' : theme === 'sepia' ? 'Sepia' : 'Gelap' }}
                </button>
            </div>
        </fieldset>

        <fieldset>
            <legend class="font-medium">Lebar teks</legend>
            <div class="mt-2 flex gap-2">
                <button
                    v-for="width in (['narrow', 'medium', 'wide'] as const)"
                    :key="width"
                    class="min-h-11 rounded-xl border px-3 capitalize"
                    :class="reader.preferences.text_width === width ? 'border-primary bg-primary-soft text-primary' : 'border-border'"
                    @click="reader.update({ text_width: width })"
                >
                    {{ width === 'narrow' ? 'Sempit' : width === 'medium' ? 'Sedang' : 'Lebar' }}
                </button>
            </div>
        </fieldset>
    </div>
</template>
