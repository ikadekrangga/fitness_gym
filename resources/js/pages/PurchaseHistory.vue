<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import {
    CalendarDays,
    Download,
    ReceiptText,
    Trash2,
    Wallet,
} from 'lucide-vue-next';
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import AdminTopbar from '@/components/admin/AdminTopbar.vue';
import NrBadge from '@/components/nr/NrBadge.vue';
import NrButton from '@/components/nr/NrButton.vue';
import NrConfirm from '@/components/nr/NrConfirm.vue';
import NrEmpty from '@/components/nr/NrEmpty.vue';
import NrModal from '@/components/nr/NrModal.vue';
import NrPagination from '@/components/nr/NrPagination.vue';
import NrSegmented from '@/components/nr/NrSegmented.vue';
import { useApi } from '@/composables/useApi';
import {
    formatDate,
    formatDateTime,
    paymentMethodLabel,
    rupiah,
} from '@/lib/format';
import type { User } from '@/types';
import type { Payment, PaymentStatus } from '@/types/models';

type Period = 'today' | 'week' | 'month' | 'custom';

const api = useApi();
const isAdmin = computed(
    () => (usePage().props.auth.user as User).role === 'admin',
);
const today = new Date().toISOString().slice(0, 10);

const filters = reactive({
    period: 'today' as Period,
    date_from: today,
    date_to: today,
    search: '',
    page: 1,
});
const payments = ref<Payment[]>([]);
const meta = ref({ current_page: 1, last_page: 1, total: 0, per_page: 10 });
const summary = ref({ count: 0, revenue: 0, cancelled: 0 });
const loading = ref(true);
const showRange = ref(false);

const periods = computed(() => [
    { value: 'today' as Period, label: 'Hari ini' },
    { value: 'week' as Period, label: 'Minggu ini' },
    { value: 'month' as Period, label: 'Bulan ini' },
    {
        value: 'custom' as Period,
        label:
            filters.period === 'custom'
                ? `${formatDate(filters.date_from)} – ${formatDate(filters.date_to)}`
                : 'Pilih tanggal',
    },
]);
const tableTitle = computed(
    () =>
        ({
            today: 'Transaksi Hari Ini',
            week: 'Transaksi Minggu Ini',
            month: 'Transaksi Bulan Ini',
            custom: 'Transaksi Periode Terpilih',
        })[filters.period],
);

const query = () => ({
    period: filters.period,
    date_from: filters.period === 'custom' ? filters.date_from : null,
    date_to: filters.period === 'custom' ? filters.date_to : null,
    search: filters.search,
});

const load = async () => {
    loading.value = true;

    try {
        const [list, s] = await Promise.all([
            api.get<Payment[]>('payments', {
                ...query(),
                page: filters.page,
                per_page: 10,
            }),
            api.get<typeof summary.value>('payments/summary', query()),
        ]);
        payments.value = list.data;
        meta.value = list.meta!;
        summary.value = s.data;
    } catch (error) {
        api.notifyError(error);
    } finally {
        loading.value = false;
    }
};

watch(
    () => filters.period,
    (period) => {
        showRange.value = period === 'custom';
    },
);
watch(
    () => [filters.period, filters.date_from, filters.date_to, filters.search],
    () => {
        filters.page = 1;
        load();
    },
);

let timer: ReturnType<typeof setTimeout> | undefined;
const onSearch = (value: string) => {
    clearTimeout(timer);
    timer = setTimeout(() => (filters.search = value), 300);
};

const download = () => {
    window.location.href = api.exportUrl('payments/export', query());
};

const statusBadge = (status: PaymentStatus) =>
    ({
        paid: { tone: 'success' as const, label: 'Lunas' },
        pending: { tone: 'warning' as const, label: 'Tertunda' },
        cancelled: { tone: 'danger' as const, label: 'Dibatalkan' },
    })[status];

const itemSummary = (payment: Payment) =>
    (payment.items ?? [])
        .map((i) =>
            i.quantity > 1
                ? `${i.product?.name} ×${i.quantity}`
                : i.product?.name,
        )
        .join(', ');

/* ---- Detail & pembatalan ---- */
const detail = ref<Payment | null>(null);
const detailOpen = ref(false);
const cancelOpen = ref(false);
const cancelling = ref(false);
const reason = ref('');

const openDetail = async (payment: Payment) => {
    detail.value = payment;
    detailOpen.value = true;

    try {
        detail.value = (await api.get<Payment>(`payments/${payment.id}`)).data;
    } catch (error) {
        api.notifyError(error);
    }
};

const cancel = async () => {
    cancelling.value = true;

    try {
        const result = await api.post<Payment>(
            `payments/${detail.value!.id}/cancel`,
            { reason: reason.value || null },
        );
        toast.success(result.message);
        cancelOpen.value = false;
        detailOpen.value = false;
        reason.value = '';
        await load();
    } catch (error) {
        api.notifyError(error);
    } finally {
        cancelling.value = false;
    }
};

onMounted(load);
</script>

<template>
    <AdminTopbar
        title="Riwayat Transaksi"
        subtitle="Pantau seluruh pembayaran keanggotaan dan penjualan produk"
        search-placeholder="Cari faktur atau pelanggan…"
        @search="onSearch"
    />

    <div class="flex items-start justify-between gap-4">
        <div class="flex flex-col gap-3">
            <NrSegmented v-model="filters.period" :options="periods" pill />
            <div v-if="showRange" class="flex items-center gap-2 text-sm">
                <CalendarDays class="h-4 w-4 text-nr-muted" />
                <input
                    v-model="filters.date_from"
                    type="date"
                    class="nr-input h-9 w-auto"
                    :max="filters.date_to"
                />
                <span class="text-nr-muted">–</span>
                <input
                    v-model="filters.date_to"
                    type="date"
                    class="nr-input h-9 w-auto"
                    :min="filters.date_from"
                />
            </div>
        </div>
        <NrButton variant="outline" @click="download"
            ><Download class="h-4 w-4" /> Unduh Laporan</NrButton
        >
    </div>

    <section class="grid grid-cols-3 gap-5">
        <div class="nr-card flex items-center gap-4 p-5">
            <span
                class="inline-flex h-11 w-11 items-center justify-center rounded-xl bg-nr-green-100 text-nr-green-700"
                ><ReceiptText class="h-5 w-5"
            /></span>
            <span class="flex flex-col"
                ><span class="text-sm text-nr-muted">Jumlah transaksi</span
                ><span class="text-lg font-semibold"
                    >{{ summary.count }} transaksi</span
                ></span
            >
        </div>
        <div class="nr-card flex items-center gap-4 p-5">
            <span
                class="inline-flex h-11 w-11 items-center justify-center rounded-xl bg-nr-green-100 text-nr-green-700"
                ><Wallet class="h-5 w-5"
            /></span>
            <span class="flex flex-col"
                ><span class="text-sm text-nr-muted">Total pendapatan</span
                ><span class="text-lg font-semibold">{{
                    rupiah(summary.revenue)
                }}</span></span
            >
        </div>
        <div class="nr-card flex items-center gap-4 p-5">
            <span
                class="inline-flex h-11 w-11 items-center justify-center rounded-xl bg-nr-danger-soft text-nr-danger"
                ><Trash2 class="h-5 w-5"
            /></span>
            <span class="flex flex-col"
                ><span class="text-sm text-nr-muted">Transaksi dibatalkan</span
                ><span class="text-lg font-semibold"
                    >{{ summary.cancelled }} transaksi</span
                ></span
            >
        </div>
    </section>

    <section class="nr-card overflow-hidden">
        <div class="flex items-center justify-between p-6">
            <h2 class="nr-h2">{{ tableTitle }}</h2>
            <span class="text-sm text-nr-muted"
                >Klik baris untuk melihat detail faktur</span
            >
        </div>
        <table class="nr-table">
            <thead>
                <tr>
                    <th>No. Faktur</th>
                    <th>Waktu</th>
                    <th>Pelanggan</th>
                    <th>Item</th>
                    <th>Metode</th>
                    <th>Total</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <tr
                    v-for="payment in payments"
                    :key="payment.id"
                    class="cursor-pointer hover:bg-nr-bg"
                    @click="openDetail(payment)"
                >
                    <td class="font-medium">{{ payment.invoice_number }}</td>
                    <td class="text-nr-muted">
                        {{ formatDateTime(payment.paid_at) }}
                    </td>
                    <td>{{ payment.customer?.name }}</td>
                    <td class="max-w-[220px] truncate">
                        {{ itemSummary(payment) }}
                    </td>
                    <td>{{ paymentMethodLabel[payment.payment_method] }}</td>
                    <td class="font-semibold">
                        {{ rupiah(payment.total_amount) }}
                    </td>
                    <td>
                        <NrBadge :tone="statusBadge(payment.status).tone">{{
                            statusBadge(payment.status).label
                        }}</NrBadge>
                    </td>
                </tr>
            </tbody>
        </table>
        <NrEmpty
            v-if="!loading && payments.length === 0"
            message="Tidak ada transaksi pada periode ini."
        />
        <NrPagination
            :page="meta.current_page"
            :last-page="meta.last_page"
            :total="meta.total"
            :per-page="meta.per_page"
            noun="transaksi"
            @change="(p) => ((filters.page = p), load())"
        />
    </section>

    <NrModal v-model:open="detailOpen" :width="520">
        <template v-if="detail">
            <div class="flex items-start justify-between gap-3">
                <div class="flex flex-col gap-1">
                    <h2 class="nr-h2">Detail Transaksi</h2>
                    <span class="text-sm text-nr-muted"
                        >{{ detail.invoice_number }} ·
                        {{ formatDateTime(detail.paid_at) }}</span
                    >
                </div>
                <NrBadge :tone="statusBadge(detail.status).tone">{{
                    statusBadge(detail.status).label
                }}</NrBadge>
            </div>
            <div class="flex flex-col gap-2.5 rounded-2xl bg-nr-bg p-4 text-sm">
                <div class="flex justify-between">
                    <span class="text-nr-muted">Pelanggan</span
                    ><span class="font-medium">{{
                        detail.customer?.name
                    }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-nr-muted">Dicatat oleh</span
                    ><span class="font-medium">{{
                        detail.cashier?.name ?? '—'
                    }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-nr-muted">Metode</span
                    ><span class="font-medium">{{
                        paymentMethodLabel[detail.payment_method]
                    }}</span>
                </div>
                <hr class="border-nr-border" />
                <div
                    v-for="item in detail.items"
                    :key="item.id"
                    class="flex justify-between gap-3"
                >
                    <span class="text-nr-muted">
                        {{ item.product?.name }} ×{{ item.quantity }}
                        <span v-if="item.voucher_code" class="text-nr-green-700"
                            >({{ item.voucher_code }})</span
                        >
                    </span>
                    <span class="font-medium">{{ rupiah(item.subtotal) }}</span>
                </div>
                <hr class="border-nr-border" />
                <div class="flex justify-between text-base">
                    <span class="font-medium">Total</span
                    ><span class="font-semibold">{{
                        rupiah(detail.total_amount)
                    }}</span>
                </div>
            </div>
            <p
                v-if="detail.status === 'cancelled'"
                class="rounded-xl bg-nr-danger-soft p-3 text-xs text-nr-danger"
            >
                Dibatalkan {{ formatDateTime(detail.cancelled_at)
                }}{{ detail.cancel_reason ? ` · ${detail.cancel_reason}` : '' }}
            </p>
            <p
                v-else-if="isAdmin"
                class="rounded-xl bg-nr-warning-soft p-3 text-xs text-nr-warning"
            >
                Pembatalan hanya dapat dilakukan Admin dan akan mengembalikan
                stok produk.
            </p>
            <div class="flex justify-end gap-3">
                <NrButton
                    v-if="isAdmin && detail.status === 'paid'"
                    variant="outline"
                    class="text-nr-danger"
                    @click="cancelOpen = true"
                >
                    Batalkan Transaksi
                </NrButton>
                <NrButton @click="detailOpen = false">Tutup</NrButton>
            </div>
        </template>
    </NrModal>

    <NrConfirm
        v-model:open="cancelOpen"
        :icon="Trash2"
        title="Batalkan transaksi?"
        :message="`${detail?.invoice_number ?? ''} akan dibatalkan. Stok dikembalikan dan membership yang dibayar ikut dibatalkan.`"
        confirm-label="Batalkan"
        :loading="cancelling"
        @confirm="cancel"
    />
</template>
