<script setup lang="ts">
import { ref, onMounted, computed } from 'vue';
import { Head, usePage, router } from '@inertiajs/vue3';
import { 
    Users, 
    CreditCard, 
    Calendar, 
    TrendingUp, 
    DollarSign, 
    RefreshCw, 
    Clock, 
    Activity, 
    Search,
    UserCheck
} from 'lucide-vue-next';
import { dashboard } from '@/routes';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: dashboard(),
            },
        ],
    },
});

interface Stats {
    total_customers: number;
    active_memberships: number;
    today_visits: number;
    today_revenue: number;
    total_revenue: number;
}

interface Visit {
    id: number;
    customer_id: number;
    membership_id: number;
    check_in_time: string;
    customer: {
        id: number;
        name: string;
        email: string;
        phone: string;
    };
    membership: {
        id: number;
        product?: {
            name: string;
        };
    };
}

const stats = ref<Stats>({
    total_customers: 0,
    active_memberships: 0,
    today_visits: 0,
    today_revenue: 0,
    total_revenue: 0,
});

const visits = ref<Visit[]>([]);
const isLoading = ref(true);
const isRefreshing = ref(false);
const searchQuerry = ref('');

const formatRupiah = (value: number) => {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
        maximumFractionDigits: 0
    }).format(value);
};

const formatTime = (dateTimeString: string) => {
    const date = new Date(dateTimeString);
    return date.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
};

const fetchData = async (silent = false) => {
    if (!silent) isLoading.value = true;
    else isRefreshing.value = true;

    try {
        // Fetch dashboard summary
        const statsRes = await fetch('/api/dashboard', {
            headers: { 'Accept': 'application/json' }
        });
        const statsData = await statsRes.json();
        if (statsData.success) {
            stats.value = statsData.data;
        }

        // Fetch today's visits list
        const visitsRes = await fetch('/api/visits/today', {
            headers: { 'Accept': 'application/json' }
        });
        const visitsData = await visitsRes.json();
        if (visitsData.success) {
            visits.value = visitsData.data;
        }
    } catch (error) {
        console.error('Failed to fetch dashboard data', error);
    } finally {
        isLoading.value = false;
        isRefreshing.value = false;
    }
};

onMounted(() => {
    const page = usePage();
    if (page.props.auth.user?.role !== 'admin') {
        router.visit('/check-in');
        return;
    }
    fetchData();
});

const filteredVisits = computed(() => {
    if (!searchQuerry.value) return visits.value;
    const query = searchQuerry.value.toLowerCase();
    return visits.value.filter(v => 
        v.customer?.name?.toLowerCase().includes(query) ||
        v.customer?.phone?.includes(query) ||
        v.membership?.product?.name?.toLowerCase().includes(query)
    );
});

// Busy rate calculator based on visits count
const busyRatePercent = computed(() => {
    const maxCapacity = 50; // Arbitrary capacity of gym
    const percent = Math.round((stats.value.today_visits / maxCapacity) * 100);
    return Math.min(percent, 100);
});

const busyRateStatus = computed(() => {
    const percent = busyRatePercent.value;
    if (percent < 30) return { label: 'Lancar', class: 'bg-[#a3e635]/20 text-[#a3e635]' };
    if (percent < 70) return { label: 'Sedang', class: 'bg-orange-500/20 text-orange-400' };
    return { label: 'Ramai', class: 'bg-red-500/20 text-red-400' };
});
</script>

<template>
    <Head title="Dashboard" />

    <div class="flex h-full flex-1 flex-col gap-6 p-6">
        <!-- Welcome banner featuring brand identity -->
        <div class="relative overflow-hidden rounded-2xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-950 p-6 shadow-sm">
            <div class="absolute -right-16 -top-16 opacity-10 dark:opacity-5">
                <img src="/NRGYM-LOGO.png" alt="NR GYM Watermark" class="w-64 h-64 object-contain filter invert dark:invert-0" />
            </div>
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Selamat Datang di <span class="text-[#a3e635] drop-shadow-[0_0_10px_rgba(163,230,53,0.15)]">NR GYM</span> Fitness Center</h1>
                    <p class="mt-1 text-sm text-muted-foreground">Monitor operasional harian, pendaftaran pelanggan, dan pendapatan secara real-time.</p>
                </div>
                <button 
                    @click="fetchData(true)" 
                    :disabled="isRefreshing"
                    class="flex items-center gap-2 rounded-xl bg-zinc-100 dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 px-4 py-2 text-sm font-medium hover:bg-zinc-200 dark:hover:bg-zinc-800 transition disabled:opacity-50"
                >
                    <RefreshCw class="w-4 h-4" :class="{ 'animate-spin': isRefreshing }" />
                    Refresh Data
                </button>
            </div>
        </div>

        <!-- Skeleton Loading State -->
        <div v-if="isLoading" class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
            <div v-for="i in 4" :key="i" class="h-32 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 animate-pulse"></div>
        </div>

        <!-- Stats Grid with Neon Lime accent glow -->
        <div v-else class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <!-- Total Customers -->
            <div class="relative overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 p-6 shadow-sm hover:border-[#a3e635]/40 transition group">
                <div class="flex items-center justify-between">
                    <span class="text-sm font-medium text-muted-foreground">Total Pelanggan</span>
                    <div class="rounded-lg bg-zinc-100 dark:bg-zinc-800 p-2 text-muted-foreground group-hover:bg-[#a3e635]/10 group-hover:text-[#a3e635] transition">
                        <Users class="w-5 h-5" />
                    </div>
                </div>
                <div class="mt-4">
                    <h2 class="text-3xl font-bold tracking-tight">{{ stats.total_customers }}</h2>
                    <p class="mt-1 text-xs text-muted-foreground">Member terdaftar di sistem</p>
                </div>
            </div>

            <!-- Active Memberships -->
            <div class="relative overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 p-6 shadow-sm hover:border-[#a3e635]/40 transition group">
                <div class="flex items-center justify-between">
                    <span class="text-sm font-medium text-muted-foreground">Membership Aktif</span>
                    <div class="rounded-lg bg-zinc-100 dark:bg-zinc-800 p-2 text-muted-foreground group-hover:bg-[#a3e635]/10 group-hover:text-[#a3e635] transition">
                        <CreditCard class="w-5 h-5" />
                    </div>
                </div>
                <div class="mt-4">
                    <h2 class="text-3xl font-bold tracking-tight text-[#a3e635] drop-shadow-[0_0_12px_rgba(163,230,53,0.15)]">
                        {{ stats.active_memberships }}
                    </h2>
                    <p class="mt-1 text-xs text-muted-foreground">Masa berlaku belum kedaluwarsa</p>
                </div>
            </div>

            <!-- Today's Visits -->
            <div class="relative overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 p-6 shadow-sm hover:border-[#a3e635]/40 transition group">
                <div class="flex items-center justify-between">
                    <span class="text-sm font-medium text-muted-foreground">Kunjungan Hari Ini</span>
                    <div class="rounded-lg bg-zinc-100 dark:bg-zinc-800 p-2 text-muted-foreground group-hover:bg-[#a3e635]/10 group-hover:text-[#a3e635] transition">
                        <Calendar class="w-5 h-5" />
                    </div>
                </div>
                <div class="mt-4">
                    <h2 class="text-3xl font-bold tracking-tight">{{ stats.today_visits }}</h2>
                    <p class="mt-1 text-xs text-muted-foreground">Check-in absensi hari ini</p>
                </div>
            </div>

            <!-- Today's Revenue -->
            <div class="relative overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 p-6 shadow-sm hover:border-[#a3e635]/40 transition group">
                <div class="flex items-center justify-between">
                    <span class="text-sm font-medium text-muted-foreground">Pendapatan Hari Ini</span>
                    <div class="rounded-lg bg-zinc-100 dark:bg-zinc-800 p-2 text-muted-foreground group-hover:bg-[#a3e635]/10 group-hover:text-[#a3e635] transition">
                        <TrendingUp class="w-5 h-5" />
                    </div>
                </div>
                <div class="mt-4">
                    <h2 class="text-2xl font-bold tracking-tight text-[#a3e635]">
                        {{ formatRupiah(stats.today_revenue) }}
                    </h2>
                    <p class="mt-1 text-xs text-muted-foreground">Total penjualan & paket hari ini</p>
                </div>
            </div>
        </div>

        <!-- Charts and Lists Layout -->
        <div class="grid gap-6 md:grid-cols-3">
            <!-- Left panel: Occupancy / Gym Status -->
            <div class="rounded-xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 p-6 shadow-sm flex flex-col justify-between">
                <div>
                    <div class="flex items-center gap-2">
                        <Activity class="w-5 h-5 text-[#a3e635]" />
                        <h3 class="font-semibold text-lg">Tingkat Okupansi Gym</h3>
                    </div>
                    <p class="text-xs text-muted-foreground mt-1">Estimasi kepadatan ruangan gym secara real-time.</p>

                    <!-- Large round meter or dynamic bars -->
                    <div class="mt-8 flex flex-col items-center justify-center">
                        <div class="relative flex items-center justify-center w-36 h-36 rounded-full border-8 border-zinc-100 dark:border-zinc-800">
                            <div 
                                class="absolute inset-0 rounded-full border-8 border-transparent border-t-[#a3e635] border-r-[#a3e635] transition-all duration-1000"
                                :style="{ transform: `rotate(${busyRatePercent * 3.6}deg)` }"
                            ></div>
                            <div class="text-center">
                                <span class="text-3xl font-extrabold">{{ busyRatePercent }}%</span>
                                <p class="text-xs text-muted-foreground mt-1">Kapasitas</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-6 space-y-4">
                    <div class="flex items-center justify-between border-t border-zinc-100 dark:border-zinc-800 pt-4">
                        <span class="text-sm text-muted-foreground">Status Kepadatan</span>
                        <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full" :class="busyRateStatus.class">
                            {{ busyRateStatus.label }}
                        </span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-muted-foreground">Total Omset Pendapatan</span>
                        <span class="text-sm font-bold text-zinc-900 dark:text-zinc-100">
                            {{ formatRupiah(stats.total_revenue) }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Right panel (occupies 2/3): Today's visitor lists -->
            <div class="md:col-span-2 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 p-6 shadow-sm flex flex-col gap-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-zinc-100 dark:border-zinc-800 pb-4">
                    <div>
                        <h3 class="font-semibold text-lg flex items-center gap-2">
                            <UserCheck class="w-5 h-5 text-[#a3e635]" />
                            Kunjungan Member Hari Ini
                        </h3>
                        <p class="text-xs text-muted-foreground mt-0.5">Daftar pelanggan yang masuk berlatih hari ini.</p>
                    </div>

                    <!-- Search within today's visitors -->
                    <div class="relative w-full sm:w-64">
                        <Search class="absolute left-3 top-2.5 w-4 h-4 text-muted-foreground" />
                        <input 
                            v-model="searchQuerry"
                            type="text" 
                            placeholder="Cari member / paket..." 
                            class="w-full pl-9 pr-4 py-2 bg-zinc-50 dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl text-sm focus:outline-none focus:border-[#a3e635] transition"
                        />
                    </div>
                </div>

                <!-- Visitors List container -->
                <div class="flex-1 min-h-[300px] overflow-y-auto max-h-[360px] pr-2">
                    <div v-if="isLoading" class="space-y-3">
                        <div v-for="i in 3" :key="i" class="h-16 rounded-xl bg-zinc-100 dark:bg-zinc-800 animate-pulse"></div>
                    </div>

                    <div v-else-if="filteredVisits.length === 0" class="flex flex-col items-center justify-center h-full py-12 text-center text-muted-foreground gap-2">
                        <Clock class="w-10 h-10 opacity-30" />
                        <p class="text-sm">Belum ada kunjungan terdaftar hari ini.</p>
                    </div>

                    <div v-else class="space-y-3">
                        <div 
                            v-for="visit in filteredVisits" 
                            :key="visit.id"
                            class="flex items-center justify-between p-4 rounded-xl border border-zinc-100 dark:border-zinc-800 bg-zinc-50/50 dark:bg-zinc-950/30 hover:border-[#a3e635]/20 hover:bg-zinc-50 dark:hover:bg-zinc-950/60 transition group"
                        >
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-full bg-[#a3e635]/10 border border-[#a3e635]/20 flex items-center justify-center text-[#a3e635] font-bold text-sm">
                                    {{ visit.customer?.name ? visit.customer.name.substring(0, 2).toUpperCase() : '?' }}
                                </div>
                                <div>
                                    <h4 class="font-medium text-sm text-zinc-900 dark:text-zinc-100">{{ visit.customer?.name || 'N/A' }}</h4>
                                    <div class="flex items-center gap-2 mt-1">
                                        <span class="text-xs text-muted-foreground flex items-center gap-1">
                                            <Clock class="w-3 h-3" />
                                            {{ formatTime(visit.check_in_time) }}
                                        </span>
                                        <span class="text-[10px] bg-zinc-200 dark:bg-zinc-800 px-2 py-0.5 rounded-full text-zinc-600 dark:text-zinc-400">
                                            {{ visit.membership?.product?.name || 'Harian/Visit' }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <span class="text-xs font-medium px-2 py-1 rounded-lg bg-green-500/10 text-green-500 dark:text-green-400 border border-green-500/10">
                                Di Gym
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
