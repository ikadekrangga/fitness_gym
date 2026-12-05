<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Tag } from 'lucide-vue-next';
import { computed, onMounted, ref } from 'vue';
import NrButton from '@/components/nr/NrButton.vue';
import NrEmpty from '@/components/nr/NrEmpty.vue';
import NrIconChip from '@/components/nr/NrIconChip.vue';
import NrModal from '@/components/nr/NrModal.vue';
import VoucherTabs from '@/components/portal/VoucherTabs.vue';
import { useApi } from '@/composables/useApi';
import { formatDate } from '@/lib/format';
import type { Voucher, VoucherClaim } from '@/types/models';

const api = useApi();
const vouchers = ref<Voucher[]>([]);
const tab = ref<'all' | 'available'>(
    new URLSearchParams(window.location.search).get('tab') === 'available'
        ? 'available'
        : 'all',
);
const claiming = ref<number | null>(null);
const claimed = ref<VoucherClaim | null>(null);
const claimedOpen = ref(false);

const shown = computed(() =>
    tab.value === 'all'
        ? vouchers.value
        : vouchers.value.filter((v) => v.claim_state === 'available'),
);

const load = async () => {
    vouchers.value = (await api.get<Voucher[]>('portal/vouchers')).data;
};

const claim = async (voucher: Voucher) => {
    claiming.value = voucher.id;

    try {
        claimed.value = (
            await api.post<VoucherClaim>(
                `portal/vouchers/${voucher.code}/claim`,
            )
        ).data;
        claimedOpen.value = true;
    } catch (error) {
        api.notifyError(error);
    } finally {
        claiming.value = null;
        await load();
    }
};

const usedPercent = (v: Voucher) =>
    Math.round((v.claimed_count / v.quota) * 100);

onMounted(() => load().catch(api.notifyError));
</script>

<template>
    <Head title="Promo & Voucher" />

    <div class="flex flex-col gap-1.5">
        <h1 class="text-[32px] font-semibold tracking-tight">
            Promo &amp; Voucher
        </h1>
        <p class="text-nr-muted">
            Klaim voucher sebelum kuota habis. Setiap voucher hanya bisa diklaim
            1× per akun.
        </p>
    </div>

    <VoucherTabs :active="tab" @select="(t) => (tab = t)" />

    <NrEmpty
        v-if="shown.length === 0"
        message="Belum ada voucher yang bisa diklaim."
    />
    <section class="grid grid-cols-3 gap-5">
        <article
            v-for="voucher in shown"
            :key="voucher.id"
            :class="[
                'nr-card flex flex-col gap-4 p-6',
                voucher.claim_state === 'sold_out' && 'opacity-60',
            ]"
        >
            <div class="flex items-center justify-between">
                <span
                    class="inline-flex items-center gap-1.5 rounded-full border border-nr-border px-2.5 py-1 text-xs text-nr-green-700"
                >
                    <Tag class="h-3.5 w-3.5" /> VOUCHER
                </span>
                <span class="text-sm font-medium text-nr-green-700">{{
                    voucher.code
                }}</span>
            </div>
            <div class="flex flex-col gap-1">
                <h2 class="nr-h2">{{ voucher.name }}</h2>
                <p class="text-sm text-nr-muted">{{ voucher.description }}</p>
            </div>
            <div class="flex flex-col gap-2">
                <div class="flex justify-between text-xs">
                    <span
                        :class="
                            voucher.claim_state === 'sold_out'
                                ? 'text-nr-danger'
                                : voucher.claim_state === 'out_of_stock'
                                  ? 'text-nr-warning'
                                  : 'text-nr-muted'
                        "
                    >
                        {{
                            voucher.claim_state === 'sold_out'
                                ? 'Kuota habis'
                                : voucher.claim_state === 'out_of_stock'
                                  ? `Kuota tersisa ${voucher.remaining_quota} dari ${voucher.quota} · stok promo habis`
                                  : `Tersisa ${voucher.remaining_quota} dari ${voucher.quota}`
                        }}
                    </span>
                    <span class="text-nr-subtle"
                        >s/d {{ formatDate(voucher.valid_until) }}</span
                    >
                </div>
                <div class="h-1.5 rounded-full bg-nr-green-100">
                    <div
                        :class="[
                            'h-full rounded-full',
                            voucher.claim_state === 'sold_out'
                                ? 'bg-nr-danger'
                                : voucher.claim_state === 'out_of_stock'
                                  ? 'bg-nr-warning'
                                  : 'bg-nr-green-700',
                        ]"
                        :style="{ width: `${usedPercent(voucher)}%` }"
                    />
                </div>
            </div>
            <p
                v-if="voucher.claim_state === 'out_of_stock'"
                class="rounded-xl bg-nr-warning-soft p-3 text-xs text-nr-warning"
            >
                Semua unit sedang dibooking klaim lain. Klaim bisa dibuka lagi
                jika ada voucher yang kedaluwarsa.
            </p>
            <NrButton
                v-if="voucher.claim_state === 'available'"
                block
                class="mt-auto"
                :loading="claiming === voucher.id"
                @click="claim(voucher)"
            >
                Klaim Voucher
            </NrButton>
            <NrButton
                v-else-if="voucher.claim_state === 'claimed'"
                variant="secondary"
                block
                class="mt-auto"
                @click="router.visit('/portal/vouchers')"
            >
                Sudah diklaim · Lihat kode
            </NrButton>
            <NrButton v-else variant="outline" block disabled class="mt-auto">
                {{
                    voucher.claim_state === 'sold_out'
                        ? 'Kuota Habis'
                        : 'Stok Promo Habis'
                }}
            </NrButton>
        </article>
    </section>

    <NrModal v-model:open="claimedOpen" :width="420" center>
        <NrIconChip :icon="Tag" />
        <div class="flex flex-col gap-1.5">
            <h2 class="nr-h2">Voucher berhasil diklaim</h2>
            <p class="text-sm text-nr-muted">
                Tunjukkan kode ini ke kasir saat membeli produk promo. Berlaku
                1× per akun.
            </p>
        </div>
        <div
            class="flex w-full flex-col items-center gap-1 rounded-2xl border border-dashed border-nr-green-700 bg-nr-green-50 py-4"
        >
            <span class="text-[30px] font-semibold">{{
                claimed?.voucher?.code
            }}</span>
            <span class="text-xs text-nr-muted"
                >{{ claimed?.voucher?.name }} · s/d
                {{ formatDate(claimed?.expires_at) }}</span
            >
        </div>
        <NrButton block @click="claimedOpen = false">Tutup</NrButton>
    </NrModal>
</template>
