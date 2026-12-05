<script setup lang="ts">
import { computed } from 'vue';
import NrBadge from '@/components/nr/NrBadge.vue';
import { daysUntil } from '@/lib/format';
import type { Membership } from '@/types/models';

/** Status of a customer's current membership, as shown in the Figma tables. */
const props = defineProps<{ membership: Membership | null | undefined }>();

const state = computed(() => {
    const m = props.membership;

    if (!m) {
        return { tone: 'danger' as const, label: 'Tidak aktif' };
    }

    if ((m.product?.duration ?? m.duration) <= 1) {
        return { tone: 'neutral' as const, label: 'Harian' };
    }

    if (daysUntil(m.end_date) <= 7) {
        return { tone: 'warning' as const, label: 'Segera berakhir' };
    }

    return { tone: 'success' as const, label: 'Aktif' };
});
</script>

<template>
    <NrBadge :tone="state.tone">{{ state.label }}</NrBadge>
</template>
