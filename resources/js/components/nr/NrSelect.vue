<script setup lang="ts">
import { ChevronDown } from 'lucide-vue-next';

defineOptions({ inheritAttrs: false });

defineProps<{
    label?: string;
    error?: string;
    options: { value: string | number | null; label: string }[];
}>();

const model = defineModel<string | number | null | undefined>();
</script>

<template>
    <label class="flex flex-col gap-2 text-sm">
        <span v-if="label" class="font-medium text-nr-ink">{{ label }}</span>
        <span class="relative">
            <select
                v-model="model"
                v-bind="$attrs"
                :class="[
                    'nr-input appearance-none pr-10',
                    error && 'border-nr-danger',
                ]"
            >
                <option
                    v-for="option in options"
                    :key="String(option.value)"
                    :value="option.value"
                >
                    {{ option.label }}
                </option>
            </select>
            <ChevronDown
                class="pointer-events-none absolute top-1/2 right-3.5 h-4 w-4 -translate-y-1/2 text-nr-subtle"
            />
        </span>
        <span v-if="error" class="text-xs text-nr-danger">{{ error }}</span>
    </label>
</template>
