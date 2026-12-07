<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

defineProps<{ active: 'all' | 'available' | 'mine' }>();
defineEmits<{ select: [tab: 'all' | 'available'] }>();
</script>

<template>
    <div class="flex items-center gap-2">
        <template
            v-for="tab in [
                { key: 'all', label: 'Semua voucher' },
                { key: 'available', label: 'Bisa diklaim' },
            ] as const"
            :key="tab.key"
        >
            <Link
                v-if="active === 'mine'"
                :href="`/portal/promo${tab.key === 'available' ? '?tab=available' : ''}`"
                class="rounded-full border border-nr-border bg-nr-surface px-4 py-2 text-sm font-medium"
                >{{ tab.label }}</Link
            >
            <button
                v-else
                type="button"
                :class="[
                    'rounded-full border px-4 py-2 text-sm font-medium',
                    active === tab.key
                        ? 'border-nr-ink bg-nr-ink text-white'
                        : 'border-nr-border bg-nr-surface',
                ]"
                @click="$emit('select', tab.key)"
            >
                {{ tab.label }}
            </button>
        </template>
        <Link
            href="/portal/vouchers"
            :class="[
                'rounded-full border px-4 py-2 text-sm font-medium',
                active === 'mine'
                    ? 'border-nr-ink bg-nr-ink text-white'
                    : 'border-nr-border bg-nr-surface',
            ]"
            >Voucher saya</Link
        >
    </div>
</template>
