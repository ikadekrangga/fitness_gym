<script setup lang="ts">
import type { Component } from 'vue';

defineOptions({ inheritAttrs: false });

withDefaults(
    defineProps<{
        label?: string;
        icon?: Component;
        error?: string;
        hint?: string;
        id?: string;
    }>(),
    {},
);

const model = defineModel<string | number | null | undefined>();
</script>

<template>
    <label class="flex flex-col gap-2 text-sm" :for="id">
        <span v-if="label" class="font-medium text-nr-ink">{{ label }}</span>
        <span class="relative">
            <component
                :is="icon"
                v-if="icon"
                class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-nr-subtle"
            />
            <input
                :id="id"
                v-model="model"
                v-bind="$attrs"
                :class="[
                    'nr-input',
                    icon && 'pl-10',
                    error && 'border-nr-danger',
                ]"
            />
        </span>
        <span v-if="error" class="text-xs text-nr-danger">{{ error }}</span>
        <span v-else-if="hint" class="text-xs text-nr-muted">{{ hint }}</span>
    </label>
</template>
