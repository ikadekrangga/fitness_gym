<script setup lang="ts">
import { initials } from '@/lib/format';

withDefaults(
    defineProps<{
        name: string | null | undefined;
        size?: number;
        tone?: 'green' | 'pastel';
    }>(),
    {
        size: 36,
        tone: 'green',
    },
);
</script>

<template>
    <span
        :class="[
            'inline-flex shrink-0 items-center justify-center rounded-full font-semibold text-nr-ink',
            tone === 'green' ? 'bg-nr-green-100' : 'bg-nr-green-300',
        ]"
        :style="{
            width: `${size}px`,
            height: `${size}px`,
            fontSize: `${Math.round(size / 3)}px`,
        }"
    >
        {{ initials(name) }}
    </span>
</template>
