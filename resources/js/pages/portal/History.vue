<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { onMounted, ref, watch } from 'vue';
import NrPagination from '@/components/nr/NrPagination.vue';
import NrSegmented from '@/components/nr/NrSegmented.vue';
import PaymentList from '@/components/portal/PaymentList.vue';
import VisitList from '@/components/portal/VisitList.vue';
import { useApi } from '@/composables/useApi';
import type { Payment, Visit } from '@/types/models';

type Tab = 'visits' | 'payments';

const PER_PAGE = 10;
const api = useApi();
const tab = ref<Tab>(
    new URLSearchParams(window.location.search).get('tab') === 'payments'
        ? 'payments'
        : 'visits',
);
const visits = ref<Visit[]>([]);
const payments = ref<Payment[]>([]);
const emptyMeta = () => ({
    current_page: 1,
    last_page: 1,
    total: 0,
    per_page: PER_PAGE,
});
const meta = ref({ visits: emptyMeta(), payments: emptyMeta() });

const load = async (which: Tab, page = 1) => {
    const query = { page, per_page: PER_PAGE };

    try {
        if (which === 'visits') {
            const res = await api.get<Visit[]>('portal/visits', query);
            visits.value = res.data;
            meta.value.visits = res.meta ?? emptyMeta();
        } else {
            const res = await api.get<Payment[]>('portal/payments', query);
            payments.value = res.data;
            meta.value.payments = res.meta ?? emptyMeta();
        }
    } catch (error) {
        api.notifyError(error);
    }
};

// Keep the tab in the URL so a refresh or shared link lands on the same list.
watch(tab, (value) => {
    const url = new URL(window.location.href);
    url.searchParams.set('tab', value);
    window.history.replaceState(window.history.state, '', url);
});

onMounted(() => Promise.all([load('visits'), load('payments')]));
</script>

<template>
    <Head title="Riwayat" />

    <div class="flex flex-col gap-1.5">
        <h1 class="text-[32px] font-semibold tracking-tight">Riwayat</h1>
        <p class="text-nr-muted">Semua kunjungan dan transaksimu di NR Gym.</p>
    </div>

    <NrSegmented
        v-model="tab"
        :options="[
            {
                value: 'visits',
                label: 'Kunjungan',
                count: meta.visits.total,
            },
            {
                value: 'payments',
                label: 'Transaksi',
                count: meta.payments.total,
            },
        ]"
        class="w-fit"
    />

    <div class="nr-card flex flex-col">
        <div class="flex flex-col px-6 py-4">
            <VisitList v-if="tab === 'visits'" :visits="visits" />
            <PaymentList v-else :payments="payments" show-date />
        </div>
        <NrPagination
            :page="meta[tab].current_page"
            :last-page="meta[tab].last_page"
            :total="meta[tab].total"
            :per-page="meta[tab].per_page"
            :noun="tab === 'visits' ? 'kunjungan' : 'transaksi'"
            @change="(p) => load(tab, p)"
        />
    </div>
</template>
