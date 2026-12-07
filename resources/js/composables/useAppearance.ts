import type { ComputedRef, Ref } from 'vue';
import { computed, ref } from 'vue';
import type { Appearance, ResolvedAppearance } from '@/types';

export type { Appearance, ResolvedAppearance };

export type UseAppearanceReturn = {
    appearance: Ref<Appearance>;
    resolvedAppearance: ComputedRef<ResolvedAppearance>;
    updateAppearance: (value: Appearance) => void;
};

/*
 * The NR Gym design tokens (--color-nr-*) only exist in a light variant, so
 * the app is locked to light mode. Letting `.dark` through turned inherited
 * text white on the always-white NR surfaces (cards, modals, option rows).
 */
export function updateTheme(): void {
    if (typeof document === 'undefined') {
        return;
    }

    document.documentElement.classList.remove('dark');
}

export function initializeTheme(): void {
    updateTheme();
}

const appearance = ref<Appearance>('light');

export function useAppearance(): UseAppearanceReturn {
    return {
        appearance,
        resolvedAppearance: computed<ResolvedAppearance>(() => 'light'),
        updateAppearance: () => updateTheme(),
    };
}
