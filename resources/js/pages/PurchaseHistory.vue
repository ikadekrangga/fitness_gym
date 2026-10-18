<script setup lang="ts">
import { ref, onMounted, computed, watch } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import { 
    Receipt, 
    Search, 
    Calendar, 
    DollarSign, 
    CreditCard, 
    XCircle, 
    CheckCircle2, 
    AlertCircle, 
    ShoppingBag, 
    Eye, 
    TrendingUp,
    RefreshCw,
    X,
    User,
    ArrowRight
} from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { 
    Dialog, 
    DialogContent, 
    DialogHeader, 
    DialogTitle, 
    DialogFooter 
} from '@/components/ui/dialog';
import { toast } from 'vue-sonner';
import { getCsrfToken } from '@/lib/utils';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Riwayat Pembelian',
                href: '/purchase-history',
            },
        ],
    },
});

interface Product {
    id: number;
    name: string;
    price: number;
    type: string;
}

interface PaymentItem {
    id: number;
    payment_id: number;
    product_id: number;
    quantity: number;
    price: number;
    subtotal: number;
    product?: Product;
}

interface Customer {
    id: number;
    name: string;
    email: string;
    phone: string;
}

interface Payment {
    id: number;
    customer_id: number;
    invoice_number: string;
    payment_method: string;
    total_amount: number;
    status: 'paid' | 'cancelled' | 'pending';
    paid_at: string | null;
    created_at: string;
    customer?: Customer;
    items?: PaymentItem[];
}

// User Context
const page = usePage();
const user = computed(() => page.props.auth.user);
const isAdmin = computed(() => user.value?.role === 'admin');

// State
const payments = ref<Payment[]>([]);
const isLoading = ref(true);
const isRefreshing = ref(false);
const searchQuery = ref('');
const activeFilter = ref<'today' | 'week' | 'month' | 'custom' | 'all'>('today');

// Custom date filters
const dateFrom = ref('');
const dateTo = ref('');

// Dialog states
const isDetailOpen = ref(false);
const selectedPayment = ref<Payment | null>(null);
const isCancelConfirmOpen = ref(false);
const isSubmittingCancel = ref(false);

// Format Rupiah helper
const formatRupiah = (value: number) => {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
        maximumFractionDigits: 0
    }).format(value);
};

// Format Date & Time helper
const formatDateTime = (dateTimeString: string | null) => {
    if (!dateTimeString) return '-';
    const date = new Date(dateTimeString);
    return date.toLocaleDateString('id-ID', { 
        year: 'numeric', 
        month: 'long', 
        day: 'numeric' 
    }) + ' ' + date.toLocaleTimeString('id-ID', { 
        hour: '2-digit', 
        minute: '2-digit' 
    });
};

// Fetch data function
const fetchPayments = async (silent = false) => {
    if (!silent) isLoading.value = true;
    else isRefreshing.value = true;

    try {
        let url = `/api/payments/history?filter=${activeFilter.value === 'all' ? '' : activeFilter.value}`;
        
        if (searchQuery.value) {
            url += `&search=${encodeURIComponent(searchQuery.value)}`;
        }
        
        if (activeFilter.value === 'custom') {
            if (dateFrom.value) url += `&date_from=${dateFrom.value}`;
            if (dateTo.value) url += `&date_to=${dateTo.value}`;
        }

        const res = await fetch(url, {
            headers: { 
                'Accept': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken()
            }
        });
        const result = await res.json();
        
        if (result.success) {
            payments.value = result.data || [];
        } else {
            toast.error(result.message || 'Gagal memuat data riwayat pembelian');
        }
    } catch (error) {
        console.error('Error fetching payments', error);
        toast.error('Terjadi kesalahan koneksi server');
    } finally {
        isLoading.value = false;
        isRefreshing.value = false;
    }
};

// Handle filter change
const setFilter = (filterType: 'today' | 'week' | 'month' | 'custom' | 'all') => {
    activeFilter.value = filterType;
    if (filterType !== 'custom') {
        dateFrom.value = '';
        dateTo.value = '';
        fetchPayments();
    }
};

// Debounced search handling
let searchTimeout: any = null;
watch(searchQuery, () => {
    if (searchTimeout) clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        fetchPayments();
    }, 450);
});

// Watch custom dates to automatically query when both are filled or if one changes
watch([dateFrom, dateTo], () => {
    if (activeFilter.value === 'custom') {
        fetchPayments();
    }
});

// Summary stats calculation
const totalTransactions = computed(() => payments.value.length);

const totalRevenue = computed(() => {
    return payments.value
        .filter(p => p.status === 'paid')
        .reduce((sum, p) => sum + Number(p.total_amount), 0);
});

const itemsSold = computed(() => {
    return payments.value.reduce((sum, p) => {
        const itemQty = p.items?.reduce((itemSum, item) => itemSum + item.quantity, 0) || 0;
        return sum + itemQty;
    }, 0);
});

// Modal views
const viewDetail = (payment: Payment) => {
    selectedPayment.value = payment;
    isDetailOpen.value = true;
};

const openCancelConfirmation = () => {
    isDetailOpen.value = false;
    isCancelConfirmOpen.value = true;
};

const cancelPayment = async () => {
    if (!selectedPayment.value) return;
    isSubmittingCancel.value = true;

    try {
        const res = await fetch('/api/payments/cancel', {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken()
            },
            body: JSON.stringify({
                payment_id: selectedPayment.value.id
            })
        });

        const result = await res.json();
        if (result.success) {
            toast.success('Pembayaran berhasil dibatalkan!');
            isCancelConfirmOpen.value = false;
            selectedPayment.value = null;
            fetchPayments();
        } else {
            toast.error(result.message || 'Gagal membatalkan pembayaran');
        }
    } catch (error) {
        console.error('Error cancelling payment', error);
        toast.error('Terjadi kesalahan koneksi server');
    } finally {
        isSubmittingCancel.value = false;
    }
};

onMounted(() => {
    fetchPayments();
});
</script>

<template>
    <Head title="Riwayat Pembelian" />

    <div class="flex flex-col gap-6 p-6">
        <!-- Top Title and Action Section -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-zinc-900 dark:text-zinc-100 flex items-center gap-2">
                    <Receipt class="w-6 h-6 text-[#a3e635]" />
                    Riwayat Pembelian & Transaksi
                </h1>
                <p class="text-sm text-muted-foreground mt-1">
                    Kelola dan pantau seluruh transaksi masuk dari registrasi membership, kunjungan harian, dan retail produk.
                </p>
            </div>
            
            <Button 
                variant="outline" 
                size="sm" 
                @click="fetchPayments(true)"
                class="flex items-center gap-2 self-start md:self-auto border-zinc-200 dark:border-zinc-800 rounded-xl"
                :disabled="isRefreshing"
            >
                <RefreshCw class="w-4 h-4" :class="{ 'animate-spin': isRefreshing }" />
                Segarkan Data
            </Button>
        </div>

        <!-- Metric Summary Cards -->
        <div class="grid gap-4 sm:grid-cols-3">
            <!-- Summary card 1 -->
            <div class="rounded-xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 p-6 shadow-sm flex items-center justify-between gap-4">
                <div>
                    <span class="text-xs text-muted-foreground font-medium uppercase tracking-wider">Total Transaksi</span>
                    <h3 class="text-3xl font-extrabold text-zinc-900 dark:text-zinc-100 mt-2">
                        {{ totalTransactions }}
                    </h3>
                    <p class="text-xs text-muted-foreground mt-1">Dalam rentang filter terpilih</p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-[#a3e635]/10 flex items-center justify-center text-[#a3e635]">
                    <Receipt class="w-6 h-6" />
                </div>
            </div>

            <!-- Summary card 2 -->
            <div class="rounded-xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 p-6 shadow-sm flex items-center justify-between gap-4">
                <div>
                    <span class="text-xs text-muted-foreground font-medium uppercase tracking-wider">Total Omset Sukses</span>
                    <h3 class="text-3xl font-extrabold text-zinc-900 dark:text-zinc-100 mt-2">
                        {{ formatRupiah(totalRevenue) }}
                    </h3>
                    <p class="text-xs text-green-500 flex items-center gap-1 mt-1 font-medium">
                        <TrendingUp class="w-3.5 h-3.5" />
                        Pembayaran berstatus 'Paid'
                    </p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-[#a3e635]/10 flex items-center justify-center text-[#a3e635]">
                    <DollarSign class="w-6 h-6" />
                </div>
            </div>

            <!-- Summary card 3 -->
            <div class="rounded-xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 p-6 shadow-sm flex items-center justify-between gap-4">
                <div>
                    <span class="text-xs text-muted-foreground font-medium uppercase tracking-wider">Total Item Terjual</span>
                    <h3 class="text-3xl font-extrabold text-zinc-900 dark:text-zinc-100 mt-2">
                        {{ itemsSold }}
                    </h3>
                    <p class="text-xs text-muted-foreground mt-1">Produk & paket terdaftar</p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-[#a3e635]/10 flex items-center justify-center text-[#a3e635]">
                    <ShoppingBag class="w-6 h-6" />
                </div>
            </div>
        </div>

        <!-- Filter and Search Controls bar -->
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 bg-zinc-50 dark:bg-zinc-950/40 p-4 rounded-xl border border-zinc-150 dark:border-zinc-800/60">
            <!-- Filter Pills -->
            <div class="flex flex-wrap items-center gap-1.5">
                <button 
                    @click="setFilter('today')"
                    class="px-4 py-2 text-xs font-semibold rounded-xl transition-all"
                    :class="activeFilter === 'today' 
                        ? 'bg-[#a3e635] text-black shadow-sm font-bold' 
                        : 'bg-white dark:bg-zinc-900 hover:bg-zinc-100 dark:hover:bg-zinc-850 text-zinc-700 dark:text-zinc-300 border border-zinc-200 dark:border-zinc-800'"
                >
                    Hari Ini
                </button>
                <button 
                    @click="setFilter('week')"
                    class="px-4 py-2 text-xs font-semibold rounded-xl transition-all"
                    :class="activeFilter === 'week' 
                        ? 'bg-[#a3e635] text-black shadow-sm font-bold' 
                        : 'bg-white dark:bg-zinc-900 hover:bg-zinc-100 dark:hover:bg-zinc-850 text-zinc-700 dark:text-zinc-300 border border-zinc-200 dark:border-zinc-800'"
                >
                    Minggu Ini
                </button>
                <button 
                    @click="setFilter('month')"
                    class="px-4 py-2 text-xs font-semibold rounded-xl transition-all"
                    :class="activeFilter === 'month' 
                        ? 'bg-[#a3e635] text-black shadow-sm font-bold' 
                        : 'bg-white dark:bg-zinc-900 hover:bg-zinc-100 dark:hover:bg-zinc-850 text-zinc-700 dark:text-zinc-300 border border-zinc-200 dark:border-zinc-800'"
                >
                    Bulan Ini
                </button>
                <button 
                    @click="setFilter('all')"
                    class="px-4 py-2 text-xs font-semibold rounded-xl transition-all"
                    :class="activeFilter === 'all' 
                        ? 'bg-[#a3e635] text-black shadow-sm font-bold' 
                        : 'bg-white dark:bg-zinc-900 hover:bg-zinc-100 dark:hover:bg-zinc-850 text-zinc-700 dark:text-zinc-300 border border-zinc-200 dark:border-zinc-800'"
                >
                    Semua
                </button>
                <button 
                    @click="setFilter('custom')"
                    class="px-4 py-2 text-xs font-semibold rounded-xl transition-all"
                    :class="activeFilter === 'custom' 
                        ? 'bg-[#a3e635] text-black shadow-sm font-bold' 
                        : 'bg-white dark:bg-zinc-900 hover:bg-zinc-100 dark:hover:bg-zinc-850 text-zinc-700 dark:text-zinc-300 border border-zinc-200 dark:border-zinc-800'"
                >
                    Rentang Kustom
                </button>
            </div>

            <!-- Search Bar -->
            <div class="relative w-full lg:w-80">
                <Search class="absolute left-3 top-2.5 w-4 h-4 text-muted-foreground" />
                <input 
                    v-model="searchQuery"
                    type="text" 
                    placeholder="Cari member / no. invoice..." 
                    class="w-full pl-9 pr-4 py-2 bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 rounded-xl text-sm focus:outline-none focus:border-[#a3e635] transition"
                />
            </div>
        </div>

        <!-- Custom Date Range pickers (only visible when custom range filter is active) -->
        <div 
            v-if="activeFilter === 'custom'" 
            class="grid grid-cols-1 sm:grid-cols-2 gap-4 bg-zinc-50 dark:bg-zinc-950/20 p-4 rounded-xl border border-zinc-150 dark:border-zinc-800/40 transition-all duration-350"
        >
            <div class="flex flex-col gap-1.5">
                <Label for="date_from" class="text-xs font-medium text-zinc-650 dark:text-zinc-350">Mulai Tanggal</Label>
                <div class="relative">
                    <Calendar class="absolute left-3 top-2.5 w-4 h-4 text-muted-foreground pointer-events-none" />
                    <input 
                        id="date_from"
                        v-model="dateFrom"
                        type="date"
                        class="w-full pl-9 pr-4 py-2 bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 rounded-xl text-sm focus:outline-none focus:border-[#a3e635] transition"
                    />
                </div>
            </div>
            <div class="flex flex-col gap-1.5">
                <Label for="date_to" class="text-xs font-medium text-zinc-650 dark:text-zinc-350">Sampai Tanggal</Label>
                <div class="relative">
                    <Calendar class="absolute left-3 top-2.5 w-4 h-4 text-muted-foreground pointer-events-none" />
                    <input 
                        id="date_to"
                        v-model="dateTo"
                        type="date"
                        class="w-full pl-9 pr-4 py-2 bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 rounded-xl text-sm focus:outline-none focus:border-[#a3e635] transition"
                    />
                </div>
            </div>
        </div>

        <!-- Payments Table Card -->
        <div class="rounded-xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-b border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950/40 text-muted-foreground font-medium">
                            <th class="px-6 py-4">No. Invoice</th>
                            <th class="px-6 py-4">Nama Pelanggan</th>
                            <th class="px-6 py-4">Metode Bayar</th>
                            <th class="px-6 py-4">Waktu Transaksi</th>
                            <th class="px-6 py-4">Jumlah Pembayaran</th>
                            <th class="px-6 py-4">Status</th>
                            <th class="px-6 py-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                        <tr v-if="isLoading">
                            <td colspan="7" class="px-6 py-16 text-center text-muted-foreground">
                                <span class="inline-block animate-pulse text-[#a3e635] font-semibold">
                                    Menghubungkan ke server & mengambil data riwayat...
                                </span>
                            </td>
                        </tr>
                        
                        <tr v-else-if="payments.length === 0" class="text-zinc-500">
                            <td colspan="7" class="px-6 py-16 text-center text-muted-foreground">
                                <div class="flex flex-col items-center gap-3">
                                    <ShoppingBag class="w-12 h-12 opacity-30 text-[#a3e635]" />
                                    <h3 class="font-semibold text-zinc-700 dark:text-zinc-300">Tidak ada transaksi ditemukan</h3>
                                    <p class="text-xs max-w-sm">
                                        Tidak ada pembelian dalam rentang filter ini atau coba ganti kata kunci pencarian Anda.
                                    </p>
                                </div>
                            </td>
                        </tr>
                        
                        <tr 
                            v-else 
                            v-for="payment in payments" 
                            :key="payment.id"
                            class="hover:bg-zinc-50/50 dark:hover:bg-zinc-950/20 cursor-pointer transition group"
                            @click="viewDetail(payment)"
                        >
                            <td class="px-6 py-4 font-mono text-xs font-semibold text-zinc-950 dark:text-zinc-150">
                                {{ payment.invoice_number }}
                            </td>
                            
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-full bg-[#a3e635]/10 border border-[#a3e635]/20 flex items-center justify-center text-[#a3e635] font-bold text-xs">
                                        {{ payment.customer?.name ? payment.customer.name.substring(0, 2).toUpperCase() : '?' }}
                                    </div>
                                    <span class="font-medium text-zinc-900 dark:text-zinc-100 group-hover:text-[#a3e635] transition">
                                        {{ payment.customer?.name || 'Umum / Walk-in' }}
                                    </span>
                                </div>
                            </td>
                            
                            <td class="px-6 py-4">
                                <span class="capitalize inline-flex items-center gap-1.5 text-xs text-muted-foreground">
                                    <CreditCard class="w-3.5 h-3.5 text-zinc-400" />
                                    {{ payment.payment_method ? payment.payment_method.replace('_', ' ') : '-' }}
                                </span>
                            </td>
                            
                            <td class="px-6 py-4 text-xs text-muted-foreground">
                                {{ formatDateTime(payment.paid_at || payment.created_at) }}
                            </td>
                            
                            <td class="px-6 py-4 font-bold text-zinc-900 dark:text-zinc-100">
                                {{ formatRupiah(payment.total_amount) }}
                            </td>
                            
                            <td class="px-6 py-4">
                                <span 
                                    v-if="payment.status === 'paid'" 
                                    class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-green-500/10 text-green-650 dark:bg-green-500/20 dark:text-green-400 border border-green-500/20"
                                >
                                    <CheckCircle2 class="w-3 h-3" />
                                    Sukses / Paid
                                </span>
                                <span 
                                    v-else-if="payment.status === 'cancelled'" 
                                    class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-red-500/10 text-red-650 dark:bg-red-500/20 dark:text-red-400 border border-red-500/20"
                                >
                                    <XCircle class="w-3 h-3" />
                                    Dibatalkan
                                </span>
                                <span 
                                    v-else 
                                    class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-yellow-500/10 text-yellow-650 dark:bg-yellow-500/20 dark:text-yellow-400 border border-yellow-500/20"
                                >
                                    <AlertCircle class="w-3 h-3" />
                                    Pending
                                </span>
                            </td>
                            
                            <td class="px-6 py-4 text-right" @click.stop>
                                <Button 
                                    variant="ghost" 
                                    size="icon" 
                                    class="hover:bg-[#a3e635]/10 hover:text-[#a3e635] transition rounded-lg"
                                    @click="viewDetail(payment)"
                                    title="Lihat Detail Transaksi"
                                >
                                    <Eye class="w-4 h-4" />
                                </Button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Payment Detail Dialog -->
    <Dialog :open="isDetailOpen" @update:open="isDetailOpen = $event">
        <DialogContent class="max-w-lg rounded-2xl border-zinc-200 dark:border-zinc-800">
            <DialogHeader>
                <div class="flex items-center justify-between">
                    <DialogTitle class="text-lg font-bold flex items-center gap-2">
                        <Receipt class="w-5 h-5 text-[#a3e635]" />
                        Detail Invoice
                    </DialogTitle>
                </div>
            </DialogHeader>

            <div v-if="selectedPayment" class="space-y-6 my-2 text-zinc-800 dark:text-zinc-200">
                <!-- Meta Invoice Header Card -->
                <div class="p-4 bg-zinc-50 dark:bg-zinc-950/40 border border-zinc-250/10 rounded-xl space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-xs text-muted-foreground">Nomor Invoice</span>
                        <span class="font-mono text-sm font-bold">{{ selectedPayment.invoice_number }}</span>
                    </div>
                    <div class="flex items-center justify-between border-t border-zinc-200 dark:border-zinc-800 pt-2.5">
                        <span class="text-xs text-muted-foreground">Status Transaksi</span>
                        <span 
                            v-if="selectedPayment.status === 'paid'" 
                            class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-green-500/10 text-green-650 dark:text-green-400"
                        >
                            <CheckCircle2 class="w-3 h-3" /> Sukses
                        </span>
                        <span 
                            v-else-if="selectedPayment.status === 'cancelled'" 
                            class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-red-500/10 text-red-650 dark:text-red-400"
                        >
                            <XCircle class="w-3 h-3" /> Dibatalkan
                        </span>
                        <span 
                            v-else 
                            class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-yellow-500/10 text-yellow-650 dark:text-yellow-400"
                        >
                            <AlertCircle class="w-3 h-3" /> Pending
                        </span>
                    </div>
                    <div class="flex items-center justify-between border-t border-zinc-200 dark:border-zinc-800 pt-2.5">
                        <span class="text-xs text-muted-foreground">Waktu Bayar</span>
                        <span class="text-xs font-medium">
                            {{ formatDateTime(selectedPayment.paid_at || selectedPayment.created_at) }}
                        </span>
                    </div>
                    <div class="flex items-center justify-between border-t border-zinc-200 dark:border-zinc-800 pt-2.5">
                        <span class="text-xs text-muted-foreground">Metode Pembayaran</span>
                        <span class="text-xs font-bold capitalize">
                            {{ selectedPayment.payment_method ? selectedPayment.payment_method.replace('_', ' ') : '-' }}
                        </span>
                    </div>
                </div>

                <!-- Customer Info -->
                <div class="space-y-2">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-muted-foreground">Pelanggan / Member</h4>
                    <div class="flex items-center gap-3 p-3 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900">
                        <div class="w-9 h-9 rounded-full bg-[#a3e635]/10 border border-[#a3e635]/20 flex items-center justify-center text-[#a3e635] font-bold text-xs">
                            <User class="w-4 h-4" />
                        </div>
                        <div>
                            <p class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">
                                {{ selectedPayment.customer?.name || 'Umum / Walk-in' }}
                            </p>
                            <p class="text-xs text-muted-foreground mt-0.5">
                                {{ selectedPayment.customer?.phone || 'Tanpa Kontak Telepon' }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Items Breakdown -->
                <div class="space-y-3.5">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-muted-foreground">Detail Produk / Paket</h4>
                    <div class="rounded-xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 overflow-hidden divide-y divide-zinc-200 dark:divide-zinc-800">
                        <!-- Heading row -->
                        <div class="p-3 bg-zinc-50 dark:bg-zinc-950/20 text-xs font-bold flex items-center justify-between text-muted-foreground">
                            <span>Nama Item</span>
                            <div class="flex items-center gap-6">
                                <span>Qty</span>
                                <span class="w-24 text-right">Subtotal</span>
                            </div>
                        </div>

                        <!-- Item list -->
                        <div 
                            v-for="item in selectedPayment.items" 
                            :key="item.id"
                            class="p-3.5 text-sm flex items-center justify-between hover:bg-zinc-50/40 dark:hover:bg-zinc-950/10 transition"
                        >
                            <div class="flex flex-col gap-0.5">
                                <span class="font-semibold text-zinc-900 dark:text-zinc-100">
                                    {{ item.product?.name || 'Produk' }}
                                </span>
                                <span class="text-xs text-muted-foreground">
                                    @ {{ formatRupiah(item.price) }}
                                </span>
                            </div>
                            <div class="flex items-center gap-6">
                                <span class="text-xs font-bold bg-zinc-100 dark:bg-zinc-800 px-2 py-0.5 rounded text-zinc-700 dark:text-zinc-300">
                                    {{ item.quantity }}x
                                </span>
                                <span class="w-24 text-right font-bold text-zinc-950 dark:text-zinc-100">
                                    {{ formatRupiah(item.subtotal) }}
                                </span>
                            </div>
                        </div>

                        <!-- Total row -->
                        <div class="p-4 bg-zinc-50 dark:bg-zinc-950/20 flex items-center justify-between font-bold text-zinc-900 dark:text-zinc-100 border-t-2 border-zinc-200 dark:border-zinc-850">
                            <span>Total Seluruhnya</span>
                            <span class="text-lg font-extrabold text-[#a3e635] tracking-tight">
                                {{ formatRupiah(selectedPayment.total_amount) }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <DialogFooter class="flex flex-col sm:flex-row gap-2 mt-4">
                <!-- Admin cancel option -->
                <Button 
                    v-if="isAdmin && selectedPayment?.status === 'paid'" 
                    variant="destructive"
                    @click="openCancelConfirmation"
                    class="rounded-xl flex items-center gap-2 order-2 sm:order-1"
                >
                    <XCircle class="w-4 h-4" />
                    Batalkan Transaksi
                </Button>
                
                <Button 
                    variant="outline"
                    @click="isDetailOpen = false"
                    class="rounded-xl border-zinc-200 dark:border-zinc-800 hover:bg-zinc-50 dark:hover:bg-zinc-900 flex-1 order-1 sm:order-2"
                >
                    Tutup
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>

    <!-- Confirmation Cancel Payment Dialog -->
    <Dialog :open="isCancelConfirmOpen" @update:open="isCancelConfirmOpen = $event">
        <DialogContent class="max-w-md rounded-2xl border-zinc-200 dark:border-zinc-800">
            <DialogHeader class="text-center sm:text-left">
                <DialogTitle class="text-lg font-bold text-red-650 flex items-center gap-2 justify-center sm:justify-start">
                    <AlertCircle class="w-5 h-5 text-red-500" />
                    Konfirmasi Pembatalan Transaksi
                </DialogTitle>
            </DialogHeader>

            <div class="space-y-4 my-2 text-zinc-800 dark:text-zinc-200 text-center sm:text-left">
                <p class="text-sm">
                    Apakah Anda yakin ingin membatalkan transaksi dengan nomor invoice 
                    <strong class="font-mono text-zinc-950 dark:text-zinc-100">{{ selectedPayment?.invoice_number }}</strong>?
                </p>
                <div class="p-3 bg-red-500/10 border border-red-500/20 rounded-xl flex items-start gap-3 text-red-650 dark:text-red-400 text-xs">
                    <XCircle class="w-4 h-4 shrink-0 mt-0.5" />
                    <div>
                        <strong class="font-semibold block mb-0.5">Peringatan:</strong>
                        Tindakan ini tidak dapat dibatalkan. Mengubah status transaksi menjadi dibatalkan akan memotong total omset pendapatan harian.
                    </div>
                </div>
            </div>

            <DialogFooter class="flex flex-col sm:flex-row gap-2 mt-4">
                <Button 
                    variant="ghost"
                    @click="isCancelConfirmOpen = false; isDetailOpen = true;"
                    class="rounded-xl border-zinc-200 dark:border-zinc-800 hover:bg-zinc-50 dark:hover:bg-zinc-900"
                    :disabled="isSubmittingCancel"
                >
                    Kembali
                </Button>
                <Button 
                    variant="destructive"
                    @click="cancelPayment"
                    class="rounded-xl flex items-center gap-2"
                    :disabled="isSubmittingCancel"
                >
                    <span v-if="isSubmittingCancel" class="inline-block animate-pulse">Memproses...</span>
                    <span v-else class="flex items-center gap-2">
                        <XCircle class="w-4 h-4" />
                        Ya, Batalkan Transaksi
                    </span>
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
