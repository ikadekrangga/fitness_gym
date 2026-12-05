<script setup lang="ts">
import { Dumbbell } from 'lucide-vue-next';

withDefaults(
    defineProps<{ dark?: boolean; subtitle?: string | null; size?: number }>(),
    { size: 38 },
);
</script>

<template>
    <span class="flex items-center gap-3">
        <span
            :class="[
                'inline-flex items-center justify-center rounded-xl',
                dark
                    ? 'bg-nr-ink text-nr-green-300'
                    : 'bg-nr-green-300 text-nr-ink',
            ]"
            :style="{ width: `${size}px`, height: `${size}px` }"
        >
            <Dumbbell class="h-5 w-5" />
        </span>
        <span class="flex flex-col leading-tight">
            <span class="text-base font-semibold">NR Gym</span>
            <span v-if="subtitle" class="text-xs opacity-70">{{
                subtitle
            }}</span>
        </span>
    </span>
</template>
