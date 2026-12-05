<script setup lang="ts">
import type { Component } from 'vue';

withDefaults(
    defineProps<{
        icon: Component;
        tone?: 'success' | 'warning' | 'danger' | 'dark';
        size?: number;
    }>(),
    { tone: 'success', size: 56 },
);

const tones = {
    success: 'bg-nr-green-100 text-nr-green-700',
    warning: 'bg-nr-warning-soft text-nr-warning',
    danger: 'bg-nr-danger-soft text-nr-danger',
    dark: 'bg-nr-ink text-white',
};
</script>

<template>
    <span
        :class="[
            'inline-flex shrink-0 items-center justify-center rounded-full',
            tones[tone],
        ]"
        :style="{ width: `${size}px`, height: `${size}px` }"
    >
        <component
            :is="icon"
            :style="{ width: `${size * 0.4}px`, height: `${size * 0.4}px` }"
        />
    </span>
</template>
