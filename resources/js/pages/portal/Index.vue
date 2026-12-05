<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { CalendarDays, Clock, ReceiptText, Tag } from 'lucide-vue-next';
import { computed, onMounted, ref } from 'vue';
import NrBadge from '@/components/nr/NrBadge.vue';
import NrButton from '@/components/nr/NrButton.vue';
import NrEmpty from '@/components/nr/NrEmpty.vue';
import RenewModal from '@/components/portal/RenewModal.vue';
import { useApi } from '@/composables/useApi';
import {
    formatDate,
    formatDateTime,
    formatTime,
    paymentMethodLabel,
    rupiah,
} from '@/lib/format';
import type { User } from '@/types';
import type {
    Customer,
    Membership,
    Payment,
    Visit,
    Voucher,
} from '@/types/models';

const api = useApi();
const user = computed(() => usePage().props.auth.user as User);
const firstName = computed(() => user.value.name.split(' ')[0]);

const profile = ref<Customer | null>(null);
const current = ref<Membership | null>(null);
const coveredUntil = ref<string | null>(null);
const visits = ref<Visit[]>([]);
const payments = ref<Payment[]>([]);
const vouchers = ref<Voucher[]>([]);
const renewOpen = ref(false);

const monthStart = new Date(new Date().getFullYear(), new Date().getMonth(), 1);
const visitsThisMonth = computed(() =>
    visits.value.filter((v) => new Date(v.check_in_time) >= monthStart),
);
const paymentsThisMonth = computed(() =>
    payments.value.filter(
        (p) =>
            p.status === 'paid' &&
            p.paid_at &&
            new Date(p.paid_at) >= monthStart,
    ),
);
const spentThisMonth = computed(() =>
    paymentsThisMonth.value.reduce((sum, p) => sum + p.total_amount, 0),
);
const progress = computed(() => {
    const m = current.value;

    return m ? Math.round((m.days_remaining / m.duration) * 100) : 0;
});

onMounted(async () => {
    try {
        const [p, m, v, pay, vou] = await Promise.all([
            api.get<Customer>('portal/profile'),
            api.get<{
                current: Membership | null;
                covered_until: string | null;
            }>('portal/membership'),
            api.get<Visit[]>('portal/visits', { per_page: 50 }),
            api.get<Payment[]>('portal/payments', { per_page: 50 }),
            api.get<Voucher[]>('portal/vouchers'),
        ]);
        profile.value = p.data;
        current.value = m.data.current;
        coveredUntil.value = m.data.covered_until;
        visits.value = v.data;
        payments.value = pay.data;
        vouchers.value = vou.data
            .filter(
                (x) =>
                    x.claim_state === 'available' ||
                    x.claim_state === 'claimed',
            )
            .slice(0, 3);
    } catch (error) {
        api.notifyError(error);
    }
});
</script>

<template>
    <Head title="Beranda Member" />

    <div class="flex flex-col gap-1.5">
        <h1 class="text-[32px] font-semibold tracking-tight">
            Halo, {{ firstName }}
        </h1>
        <p class="text-nr-muted">
            Senang melihatmu kembali. Ini ringkasan keanggotaanmu hari ini.
        </p>
    </div>

    <section class="grid grid-cols-[2fr_1fr] gap-5">
        <div
            class="relative flex flex-col gap-4 overflow-hidden rounded-3xl bg-nr-ink p-8 text-white"
        >
            <span
                class="absolute -top-28 -right-16 h-80 w-80 rounded-full bg-nr-green-400/80"
            />
            <span
                class="absolute right-48 -bottom-24 h-56 w-56 rounded-full bg-nr-green-700"
            />
            <div
                class="relative flex items-center gap-3 text-xs tracking-wide text-white/70 uppercase"
            >
                Keanggotaan · NRG-{{
                    String(profile?.id ?? 0).padStart(6, '0')
                }}
                <NrBadge :tone="current ? 'success' : 'danger'">{{
                    current ? 'Aktif' : 'Tidak aktif'
                }}</NrBadge>
            </div>
            <template v-if="current">
                <span class="relative text-[40px] leading-none font-bold">{{
                    current.product?.name
                }}</span>
                <span class="relative text-sm text-white/70"
                    >Berlaku {{ formatDate(current.start_date) }} –
                    {{ formatDate(current.end_date) }}</span
                >
                <div class="relative flex max-w-md flex-col gap-2">
                    <div class="flex justify-between text-xs">
                        <span class="text-white/70">Sisa masa aktif</span>
                        <span class="font-medium"
                            >{{ current.days_remaining }} dari
                            {{ current.duration }} hari</span
                        >
                    </div>
                    <div class="h-1.5 rounded-full bg-white/15">
                        <div
                            class="h-full rounded-full bg-nr-green-300"
                            :style="{ width: `${progress}%` }"
                        />
                    </div>
                    <span
                        v-if="coveredUntil && coveredUntil !== current.end_date"
                        class="text-xs text-white/60"
                    >
                        Sudah diperpanjang hingga {{ formatDate(coveredUntil) }}
                    </span>
                </div>
            </template>
            <p v-else class="relative max-w-md text-sm text-white/70">
                Kamu belum memiliki keanggotaan aktif. Pilih paket lalu bayar di
                kasir NR Gym.
            </p>
            <NrButton
                variant="secondary"
                class="relative mt-2 w-fit"
                @click="renewOpen = true"
            >
                <CalendarDays class="h-4 w-4" />
                {{ current ? 'Perpanjang Keanggotaan' : 'Lihat Paket' }}
            </NrButton>
        </div>

        <div class="flex flex-col gap-5">
            <div class="nr-card flex flex-1 flex-col justify-center gap-2 p-6">
                <span class="text-sm text-nr-muted">Kunjungan bulan ini</span>
                <span class="text-[30px] font-semibold"
                    >{{ visitsThisMonth.length }} kali</span
                >
                <span class="text-xs text-nr-muted">
                    Terakhir:
                    {{
                        visits[0]
                            ? formatDateTime(visits[0].check_in_time)
                            : 'belum ada'
                    }}
                </span>
            </div>
            <div class="nr-card flex flex-1 flex-col justify-center gap-2 p-6">
                <span class="text-sm text-nr-muted"
                    >Total belanja bulan ini</span
                >
                <span class="text-[30px] font-semibold">{{
                    rupiah(spentThisMonth)
                }}</span>
                <span class="text-xs text-nr-muted"
                    >{{ paymentsThisMonth.length }} transaksi</span
                >
            </div>
        </div>
    </section>

    <section class="flex flex-col gap-4">
        <div class="flex items-center justify-between">
            <h2 class="nr-h2">Promo untuk Kamu</h2>
            <Link
                href="/portal/promo"
                class="text-sm font-medium text-nr-green-700"
                >Lihat semua promo</Link
            >
        </div>
        <NrEmpty
            v-if="vouchers.length === 0"
            message="Belum ada promo aktif."
        />
        <div class="grid grid-cols-3 gap-5">
            <Link
                v-for="(voucher, index) in vouchers"
                :key="voucher.id"
                href="/portal/promo"
                :class="[
                    'flex flex-col gap-3 rounded-2xl p-6',
                    index === 0
                        ? 'bg-nr-green-300'
                        : index === 1
                          ? 'bg-nr-green-100'
                          : 'nr-card',
                ]"
            >
                <span
                    :class="[
                        'inline-flex w-fit items-center gap-1.5 rounded-full px-2.5 py-1 text-xs',
                        index === 0 ? 'bg-nr-ink text-white' : 'bg-nr-surface',
                    ]"
                >
                    <Tag class="h-3.5 w-3.5" /> {{ voucher.code }}
                </span>
                <span class="nr-h2">{{ voucher.name }}</span>
                <span class="text-sm text-nr-muted">{{
                    voucher.description
                }}</span>
                <span class="text-xs text-nr-muted"
                    >Berlaku s/d {{ formatDate(voucher.valid_until) }}</span
                >
            </Link>
        </div>
    </section>

    <section id="riwayat" class="grid scroll-mt-6 grid-cols-2 gap-5">
        <div class="nr-card flex flex-col gap-2 p-6">
            <h2 class="nr-h2 mb-2">Riwayat Kunjungan</h2>
            <NrEmpty
                v-if="visits.length === 0"
                message="Belum ada kunjungan."
            />
            <div
                v-for="(visit, index) in visits.slice(0, 5)"
                :key="visit.id"
                :class="[
                    'flex items-center gap-3 py-2.5',
                    index > 0 && 'border-t border-nr-border',
                ]"
            >
                <span
                    class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-nr-green-100 text-nr-green-700"
                    ><Clock class="h-4 w-4"
                /></span>
                <span class="flex flex-1 flex-col">
                    <span class="text-sm font-medium">{{
                        new Date(visit.check_in_time).toLocaleDateString(
                            'id-ID',
                            {
                                weekday: 'long',
                                day: 'numeric',
                                month: 'short',
                                year: 'numeric',
                            },
                        )
                    }}</span>
                    <span class="text-xs text-nr-muted"
                        >Masuk {{ formatTime(visit.check_in_time) }} · dicatat
                        {{ visit.recorded_by ?? 'petugas' }}</span
                    >
                </span>
                <NrBadge>Hadir</NrBadge>
            </div>
        </div>
        <div class="nr-card flex flex-col gap-2 p-6">
            <h2 class="nr-h2 mb-2">Riwayat Transaksi</h2>
            <NrEmpty
                v-if="payments.length === 0"
                message="Belum ada transaksi."
            />
            <div
                v-for="(payment, index) in payments.slice(0, 5)"
                :key="payment.id"
                :class="[
                    'flex items-center gap-3 py-2.5',
                    index > 0 && 'border-t border-nr-border',
                ]"
            >
                <span
                    class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-nr-green-100 text-nr-green-700"
                    ><ReceiptText class="h-4 w-4"
                /></span>
                <span class="flex flex-1 flex-col">
                    <span class="text-sm font-medium">{{
                        payment.items?.map((i) => i.product?.name).join(', ')
                    }}</span>
                    <span class="text-xs text-nr-muted"
                        >{{ payment.invoice_number }} ·
                        {{ paymentMethodLabel[payment.payment_method] }}</span
                    >
                </span>
                <span class="text-sm font-semibold">{{
                    rupiah(payment.total_amount)
                }}</span>
                <NrBadge
                    :tone="payment.status === 'paid' ? 'success' : 'danger'"
                    >{{
                        payment.status === 'paid' ? 'Lunas' : 'Dibatalkan'
                    }}</NrBadge
                >
            </div>
        </div>
    </section>

    <RenewModal v-model:open="renewOpen" />
</template>
