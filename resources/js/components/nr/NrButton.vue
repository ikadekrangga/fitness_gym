<script setup lang="ts">
import { Loader2 } from 'lucide-vue-next';
import { computed } from 'vue';
import { cn } from '@/lib/utils';

const props = withDefaults(
    defineProps<{
        variant?: 'primary' | 'secondary' | 'outline' | 'danger' | 'ghost';
        size?: 'md' | 'sm';
        type?: 'button' | 'submit';
        disabled?: boolean;
        loading?: boolean;
        block?: boolean;
        class?: string;
    }>(),
    { variant: 'primary', size: 'md', type: 'button' },
);

const classes = computed(() =>
    cn(
        'inline-flex items-center justify-center gap-2 rounded-xl font-medium whitespace-nowrap transition disabled:cursor-not-allowed disabled:opacity-50',
        props.size === 'md' ? 'h-11 px-5 text-sm' : 'h-9 px-3.5 text-[13px]',
        {
            primary: 'bg-nr-ink text-white hover:bg-nr-ink-soft',
            secondary: 'bg-nr-green-300 text-nr-ink hover:bg-nr-green-400',
            outline:
                'border border-nr-border bg-nr-surface text-nr-ink hover:bg-nr-bg',
            danger: 'bg-nr-danger text-white hover:brightness-95',
            ghost: 'text-nr-muted hover:bg-nr-bg hover:text-nr-ink',
        }[props.variant],
        props.block && 'w-full',
        props.class,
    ),
);
</script>

<template>
    <button :type="type" :class="classes" :disabled="disabled || loading">
        <Loader2 v-if="loading" class="h-4 w-4 animate-spin" />
        <slot />
    </button>
</template>
