<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Tag } from 'lucide-vue-next';
import { computed, onMounted, ref } from 'vue';
import NrBadge from '@/components/nr/NrBadge.vue';
import NrButton from '@/components/nr/NrButton.vue';
import NrEmpty from '@/components/nr/NrEmpty.vue';
import NrIconChip from '@/components/nr/NrIconChip.vue';
import NrModal from '@/components/nr/NrModal.vue';
import VoucherTabs from '@/components/portal/VoucherTabs.vue';
import { useApi } from '@/composables/useApi';
import { formatDate } from '@/lib/format';
import type { VoucherClaim } from '@/types/models';

const api = useApi();
const claims = ref<VoucherClaim[]>([]);
const showing = ref<VoucherClaim | null>(null);
const showOpen = ref(false);

// A claim past its expiry counts as expired even before the hourly job marks it.
const stateOf = (c: VoucherClaim) =>
    c.status === 'claimed' && new Date(c.expires_at) <= new Date()
        ? 'expired'
        : c.status;
const counts = computed(() => ({
    claimed: claims.value.filter((c) => stateOf(c) === 'claimed').length,
    used: claims.value.filter((c) => stateOf(c) === 'used').length,
    expired: claims.value.filter((c) => stateOf(c) === 'expired').length,
}));
const badge = {
    claimed: { tone: 'success' as const, label: 'Aktif' },
    used: { tone: 'neutral' as const, label: 'Dipakai' },
    expired: { tone: 'danger' as const, label: 'Kedaluwarsa' },
};
const meta = (c: VoucherClaim) =>
    ({
        claimed: `Diklaim ${formatDate(c.claimed_at)} · berlaku s/d ${formatDate(c.expires_at)}`,
        used: `Dipakai ${formatDate(c.used_at)}`,
        expired: `Lewat masa berlaku ${formatDate(c.expires_at)} · booking stok dilepas`,
    })[stateOf(c)];

onMounted(async () => {
    try {
        claims.value = (
            await api.get<VoucherClaim[]>('portal/voucher-claims')
        ).data;
    } catch (error) {
        api.notifyError(error);
    }
});
</script>

<template>
    <Head title="Voucher Saya" />

    <div class="flex flex-col gap-1.5">
        <h1 class="text-[32px] font-semibold tracking-tight">Voucher Saya</h1>
        <p class="text-nr-muted">
            Voucher yang sudah Anda klaim. Tunjukkan kode aktif ke kasir sebelum
            masa berlakunya habis.
        </p>
    </div>

    <VoucherTabs active="mine" />

    <section class="flex gap-3">
        <div
            v-for="(value, key) in {
                Aktif: counts.claimed,
                Dipakai: counts.used,
                Kedaluwarsa: counts.expired,
            }"
            :key="key"
            class="nr-card flex w-44 flex-col gap-1 px-5 py-4"
        >
            <span class="text-[30px] leading-none font-semibold">{{
                value
            }}</span>
            <span class="text-xs text-nr-muted">{{ key }}</span>
        </div>
    </section>

    <section class="nr-card px-6 py-2">
        <NrEmpty
            v-if="claims.length === 0"
            message="Belum ada voucher yang diklaim."
        />
        <div
            v-for="(claim, index) in claims"
            :key="claim.id"
            :class="[
                'flex items-center gap-4 py-4',
                index > 0 && 'border-t border-nr-border',
            ]"
        >
            <span
                :class="[
                    'inline-flex h-11 w-32 items-center justify-center rounded-xl border border-dashed text-sm font-medium',
                    stateOf(claim) === 'claimed'
                        ? 'border-nr-green-700 bg-nr-green-50 text-nr-green-700'
                        : 'border-nr-border bg-nr-bg text-nr-subtle',
                ]"
                >{{ claim.voucher?.code }}</span
            >
            <span class="flex flex-1 flex-col">
                <span
                    :class="[
                        'nr-h3',
                        stateOf(claim) !== 'claimed' && 'text-nr-muted',
                    ]"
                    >{{ claim.voucher?.name }}</span
                >
                <span class="text-xs text-nr-muted">{{ meta(claim) }}</span>
            </span>
            <NrBadge :tone="badge[stateOf(claim)].tone">{{
                badge[stateOf(claim)].label
            }}</NrBadge>
            <NrButton
                v-if="stateOf(claim) === 'claimed'"
                variant="secondary"
                size="sm"
                @click="((showing = claim), (showOpen = true))"
                >Lihat Kode</NrButton
            >
            <span v-else class="w-[92px]" />
        </div>
    </section>

    <NrModal v-model:open="showOpen" :width="420" center>
        <NrIconChip :icon="Tag" />
        <h2 class="nr-h2">Kode voucher</h2>
        <div
            class="flex w-full flex-col items-center gap-1 rounded-2xl border border-dashed border-nr-green-700 bg-nr-green-50 py-4"
        >
            <span class="text-[30px] font-semibold">{{
                showing?.voucher?.code
            }}</span>
            <span class="text-xs text-nr-muted"
                >{{ showing?.voucher?.name }} · s/d
                {{ formatDate(showing?.expires_at) }}</span
            >
        </div>
        <p class="text-sm text-nr-muted">
            Tunjukkan kode ini ke kasir saat membayar.
        </p>
        <NrButton block @click="showOpen = false">Tutup</NrButton>
    </NrModal>
</template>
