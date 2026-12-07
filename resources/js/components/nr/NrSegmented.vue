<script setup lang="ts" generic="T extends string | number">
defineProps<{
    options: { value: T; label: string; count?: number }[];
    pill?: boolean;
}>();
const model = defineModel<T>();
</script>

<template>
    <div
        :class="[
            'inline-flex flex-wrap items-center gap-1',
            !pill && 'rounded-2xl border border-nr-border bg-nr-surface p-1',
        ]"
    >
        <button
            v-for="option in options"
            :key="String(option.value)"
            type="button"
            :class="[
                'inline-flex items-center gap-2 rounded-xl px-3.5 py-2 text-sm font-medium transition',
                pill && 'rounded-full border',
                model === option.value
                    ? 'border-nr-ink bg-nr-ink text-white'
                    : pill
                      ? 'border-nr-border bg-nr-surface text-nr-ink hover:bg-nr-bg'
                      : 'text-nr-muted hover:text-nr-ink',
            ]"
            @click="model = option.value"
        >
            {{ option.label }}
            <span
                v-if="option.count !== undefined"
                :class="[
                    'rounded-full px-2 py-0.5 text-xs',
                    model === option.value
                        ? 'bg-nr-green-300 text-nr-ink'
                        : 'bg-nr-green-50 text-nr-muted',
                ]"
                >{{ option.count }}</span
            >
        </button>
    </div>
</template>
