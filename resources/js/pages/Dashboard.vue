<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    ArrowRight,
    CalendarDays,
    Check,
    ScanLine,
    TrendingUp,
    Users,
    Wallet,
} from 'lucide-vue-next';
import { computed, onMounted, ref } from 'vue';
import AdminTopbar from '@/components/admin/AdminTopbar.vue';
import MembershipBadge from '@/components/admin/MembershipBadge.vue';
import NrAvatar from '@/components/nr/NrAvatar.vue';
import NrBadge from '@/components/nr/NrBadge.vue';
import NrButton from '@/components/nr/NrButton.vue';
import NrEmpty from '@/components/nr/NrEmpty.vue';
import NrStatCard from '@/components/nr/NrStatCard.vue';
import { useApi } from '@/composables/useApi';
import {
    daysUntil,
    formatDate,
    formatTime,
    rupiah,
    rupiahShort,
} from '@/lib/format';
import type { User } from '@/types';
import type { Membership, Visit } from '@/types/models';

interface Summary {
    total_customers: number;
    new_customers_this_month: number;
    active_memberships: number;
    expiring_memberships: number;
    today_visits: number;
    yesterday_visits: number;
    low_stock_products: number;
    today_revenue?: number;
    yesterday_revenue?: number;
    revenue_last_7_days?: { date: string; total: number }[];
}

const api = useApi();
const user = computed(() => usePage().props.auth.user as User);
const summary = ref<Summary | null>(null);
const expiring = ref<Membership[]>([]);
const visits = ref<Visit[]>([]);

const percentChange = (today: number, yesterday: number): string => {
    if (!yesterday) {
        return today ? 'Naik dari kemarin' : 'Sama dengan kemarin';
    }

    const change = Math.round(((today - yesterday) / yesterday) * 100);

    return `${change >= 0 ? '+' : ''}${change}% dari kemarin`;
};

const chart = computed(() => {
    const days = summary.value?.revenue_last_7_days ?? [];
    const max = Math.max(1, ...days.map((d) => d.total));

    return days.map((d, i) => ({
        ...d,
        label: new Date(d.date)
            .toLocaleDateString('id-ID', { weekday: 'short' })
            .replace('.', ''),
        height: Math.max(6, Math.round((d.total / max) * 100)),
        isToday: i === days.length - 1,
    }));
});
const weekTotal = computed(() =>
    chart.value.reduce((sum, d) => sum + d.total, 0),
);
const todayLabel = new Date().toLocaleDateString('id-ID', {
    weekday: 'long',
    day: 'numeric',
    month: 'long',
    year: 'numeric',
});

onMounted(async () => {
    try {
        const [s, m, v] = await Promise.all([
            api.get<Summary>('dashboard'),
            api.get<Membership[]>('memberships', {
                expiring_within_days: 7,
                per_page: 4,
            }),
            api.get<Visit[]>('visits/today'),
        ]);
        summary.value = s.data;
        expiring.value = m.data;
        visits.value = v.data;
    } catch (error) {
        api.notifyError(error);
    }
});
</script>

<template>
    <AdminTopbar
        title="Dasbor"
        :subtitle="`Selamat datang kembali, ${user.name} · ${todayLabel}`"
    />

    <section class="grid grid-cols-4 gap-5">
        <NrStatCard
            label="Total Pelanggan"
            :value="summary?.total_customers ?? '–'"
            :hint="
                summary
                    ? `+${summary.new_customers_this_month} pelanggan bulan ini`
                    : undefined
            "
            :icon="Users"
        />
        <NrStatCard
            label="Keanggotaan Aktif"
            :value="summary?.active_memberships ?? '–'"
            :hint="
                summary?.total_customers
                    ? `${Math.round((summary.active_memberships / summary.total_customers) * 100)}% dari total pelanggan`
                    : undefined
            "
            :icon="Check"
        />
        <NrStatCard
            label="Kunjungan Hari Ini"
            :value="summary?.today_visits ?? '–'"
            :hint="
                summary
                    ? percentChange(
                          summary.today_visits,
                          summary.yesterday_visits,
                      )
                    : undefined
            "
            :icon="TrendingUp"
        />
        <NrStatCard
            v-if="summary?.today_revenue !== undefined"
            label="Pendapatan Hari Ini"
            :value="rupiah(summary.today_revenue)"
            :hint="
                percentChange(
                    summary.today_revenue,
                    summary.yesterday_revenue ?? 0,
                )
            "
            :icon="Wallet"
        />
        <NrStatCard
            v-else
            label="Stok Menipis"
            :value="summary?.low_stock_products ?? '–'"
            hint="produk perlu ditambah stoknya"
            hint-tone="muted"
            :icon="Wallet"
        />
    </section>

    <section class="grid grid-cols-[1.5fr_1fr] gap-5">
        <div
            v-if="summary?.revenue_last_7_days"
            class="nr-card flex flex-col gap-6 p-6"
        >
            <div class="flex items-start justify-between">
                <div class="flex flex-col gap-1">
                    <h2 class="nr-h2">Pendapatan 7 Hari Terakhir</h2>
                    <span class="text-sm text-nr-muted"
                        >Total {{ rupiah(weekTotal) }}</span
                    >
                </div>
                <Link href="/purchase-history">
                    <NrButton variant="outline" size="sm"
                        ><CalendarDays class="h-4 w-4" /> Minggu ini</NrButton
                    >
                </Link>
            </div>
            <div class="flex h-56 items-end justify-between gap-4">
                <div
                    v-for="bar in chart"
                    :key="bar.date"
                    class="flex h-full flex-1 flex-col items-center justify-end gap-2"
                >
                    <span
                        :class="[
                            'text-xs',
                            bar.isToday
                                ? 'font-semibold text-nr-ink'
                                : 'text-nr-muted',
                        ]"
                        >{{ rupiahShort(bar.total) }}</span
                    >
                    <span
                        :class="[
                            'w-full max-w-[44px] rounded-lg',
                            bar.isToday
                                ? 'bg-nr-ink'
                                : bar.height > 60
                                  ? 'bg-nr-green-400'
                                  : 'bg-nr-green-200',
                        ]"
                        :style="{ height: `${bar.height}%` }"
                    />
                    <span
                        :class="[
                            'text-sm capitalize',
                            bar.isToday ? 'font-semibold' : 'text-nr-muted',
                        ]"
                        >{{ bar.label }}</span
                    >
                </div>
            </div>
        </div>

        <div
            :class="[
                'nr-card flex flex-col gap-4 p-6',
                !summary?.revenue_last_7_days && 'col-span-2',
            ]"
        >
            <div class="flex flex-col gap-1">
                <h2 class="nr-h2">Keanggotaan Segera Berakhir</h2>
                <span class="text-sm text-nr-muted">7 hari ke depan</span>
            </div>
            <NrEmpty
                v-if="expiring.length === 0"
                message="Tidak ada keanggotaan yang segera berakhir."
            />
            <div
                v-for="m in expiring"
                :key="m.id"
                class="flex items-center gap-3"
            >
                <NrAvatar :name="m.customer?.name" />
                <div class="flex min-w-0 flex-1 flex-col">
                    <span class="truncate text-sm font-medium">{{
                        m.customer?.name
                    }}</span>
                    <span class="text-xs text-nr-muted"
                        >Paket {{ m.product?.name }}</span
                    >
                </div>
                <NrBadge
                    :tone="daysUntil(m.end_date) <= 2 ? 'danger' : 'warning'"
                >
                    {{ daysUntil(m.end_date) }} hari lagi
                </NrBadge>
            </div>
            <Link href="/customers?status=expiring" class="mt-auto">
                <NrButton variant="outline" block
                    ><ArrowRight class="h-4 w-4" /> Lihat semua</NrButton
                >
            </Link>
        </div>
    </section>

    <section class="nr-card overflow-hidden">
        <div class="flex items-center justify-between p-6">
            <h2 class="nr-h2">Kunjungan Hari Ini</h2>
            <Link href="/check-in"
                ><NrButton
                    ><ScanLine class="h-4 w-4" /> Catat Presensi</NrButton
                ></Link
            >
        </div>
        <table class="nr-table">
            <thead>
                <tr>
                    <th>Pelanggan</th>
                    <th>Paket</th>
                    <th>Jam Masuk</th>
                    <th>Berlaku s/d</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="visit in visits" :key="visit.id">
                    <td>
                        <div class="flex items-center gap-3">
                            <NrAvatar :name="visit.customer?.name" />
                            <div class="flex flex-col">
                                <span class="font-medium">{{
                                    visit.customer?.name
                                }}</span>
                                <span class="text-xs text-nr-muted">{{
                                    visit.customer?.phone
                                }}</span>
                            </div>
                        </div>
                    </td>
                    <td>{{ visit.membership?.product?.name }}</td>
                    <td>{{ formatTime(visit.check_in_time) }}</td>
                    <td>{{ formatDate(visit.membership?.end_date) }}</td>
                    <td><MembershipBadge :membership="visit.membership" /></td>
                </tr>
            </tbody>
        </table>
        <NrEmpty
            v-if="visits.length === 0"
            message="Belum ada kunjungan hari ini."
        />
    </section>
</template>
