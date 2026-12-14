import { computed, ref, watch } from 'vue';
import { defineStore } from 'pinia';
import { useAuthStore } from './auth';
import type { ReaderPreferences } from '@/lib/types';

export const DEFAULT_PREFERENCES: ReaderPreferences = {
    font_size: 18,
    line_height: 1.7,
    font_family: 'literata',
    theme: 'light',
    text_width: 'medium',
    playback_speed: 1,
    sleep_timer_minutes: 0,
    locale: 'id',
};

const FONT_STACKS: Record<ReaderPreferences['font_family'], string> = {
    inter: 'Inter, system-ui, sans-serif',
    literata: 'Literata, Georgia, serif',
    lora: 'Lora, Georgia, serif',
    system: 'system-ui, sans-serif',
};

const WIDTHS: Record<ReaderPreferences['text_width'], string> = {
    narrow: '54ch',
    medium: '68ch',
    wide: '82ch',
};

export const useReaderStore = defineStore('reader', () => {
    const auth = useAuthStore();
    const preferences = ref<ReaderPreferences>({ ...DEFAULT_PREFERENCES });
    const hydrated = ref(false);

    const cssVars = computed(() => ({
        '--reader-font-size': `${preferences.value.font_size}px`,
        '--reader-line-height': String(preferences.value.line_height),
        '--reader-font-family': FONT_STACKS[preferences.value.font_family],
        '--reader-width': WIDTHS[preferences.value.text_width],
    }));

    function hydrate() {
        preferences.value = auth.applyUserPreferences(DEFAULT_PREFERENCES);
        hydrated.value = true;
    }

    function update(partial: Partial<ReaderPreferences>) {
        preferences.value = { ...preferences.value, ...partial };
    }

    function reset() {
        preferences.value = { ...DEFAULT_PREFERENCES };
    }

    // Persist locally right away, then to the account when signed in.
    watch(
        preferences,
        (value) => {
            if (!hydrated.value) return;
            localStorage.setItem('rb_reader', JSON.stringify(value));
            const { font_size, line_height, font_family, theme, text_width, playback_speed } = value;
            void auth.savePreferences({ font_size, line_height, font_family, theme, text_width, playback_speed });
        },
        { deep: true },
    );

    return { preferences, hydrated, cssVars, hydrate, update, reset };
});
