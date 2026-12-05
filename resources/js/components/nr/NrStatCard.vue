<script setup lang="ts">
import type { Component } from 'vue';

withDefaults(
    defineProps<{
        label: string;
        value: string | number;
        hint?: string;
        icon?: Component;
        hintTone?: 'success' | 'muted';
    }>(),
    { hintTone: 'success' },
);
</script>

<template>
    <div class="nr-card flex flex-col gap-4 p-5">
        <div class="flex items-start justify-between gap-3">
            <span class="text-sm text-nr-muted">{{ label }}</span>
            <span
                v-if="icon"
                class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-nr-green-100 text-nr-green-700"
            >
                <component :is="icon" class="h-4.5 w-4.5" />
            </span>
        </div>
        <span
            class="text-[30px] leading-none font-semibold tracking-tight text-nr-ink"
            >{{ value }}</span
        >
        <span
            v-if="hint"
            :class="[
                'text-xs',
                hintTone === 'success' ? 'text-nr-green-700' : 'text-nr-muted',
            ]"
            >{{ hint }}</span
        >
    </div>
</template>
