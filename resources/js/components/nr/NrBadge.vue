<script setup lang="ts">
withDefaults(
    defineProps<{
        tone?: 'success' | 'warning' | 'danger' | 'neutral' | 'dark';
        dot?: boolean;
    }>(),
    { tone: 'success', dot: true },
);

const tones = {
    success: 'bg-nr-green-100 text-nr-green-700',
    warning: 'bg-nr-warning-soft text-nr-warning',
    danger: 'bg-nr-danger-soft text-nr-danger',
    neutral: 'bg-nr-bg text-nr-muted',
    dark: 'bg-nr-ink text-white',
};
</script>

<template>
    <span
        :class="[
            'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium whitespace-nowrap',
            tones[tone],
        ]"
    >
        <span v-if="dot" class="h-1.5 w-1.5 rounded-full bg-current" />
        <slot />
    </span>
</template>
