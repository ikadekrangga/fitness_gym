<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import {
    UserCheck,
    Search,
    AlertCircle,
    DollarSign,
    Check,
    Printer,
    RotateCcw,
    Activity,
    ShoppingBag,
} from 'lucide-vue-next';
import { ref, onMounted, computed, watch } from 'vue';
import { toast } from 'vue-sonner';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent } from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { getCsrfToken } from '@/lib/utils';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Absensi & Check-In',
                href: '/check-in',
            },
        ],
    },
});

interface Customer {
    id: number;
    name: string;
    email: string | null;
    phone: string;
}

interface Product {
    id: number;
    name: string;
    price: number;
    duration: number;
    type: string;
    stock: number | null;
    is_active: boolean;
}

interface ActiveMembership {
    id: number;
    product_id: number;
    start_date: string;
    end_date: string;
    status: string;
    product?: {
        name: string;
    };
}

const customers = ref<Customer[]>([]);
const products = ref<Product[]>([]);
const isPageLoading = ref(true);

// Search & Autocomplete
const customerSearch = ref('');
const showAutocomplete = ref(false);
const selectedCustomer = ref<Customer | null>(null);

// Membership status
const activeMembership = ref<ActiveMembership | null>(null);
const isStatusChecking = ref(false);

// Check-In Form
const checkInForm = ref({
    product_id: '' as string | number,
    payment_method: 'cash' as 'cash' | 'transfer' | 'qris',
    action: 'register_membership' as
        | 'visit'
        | 'register_membership'
        | 'renew_membership',
});

const isSubmitting = ref(false);

// Ticket Receipt Modal
const isTicketOpen = ref(false);
const ticketDetails = ref({
    customerName: '',
    checkInTime: '',
    packageName: '',
    expiresAt: '',
    invoiceNo: '-',
    isRetail: false,
});

const allProducts = ref<Product[]>([]);
const activeTab = ref('checkin');

const retailForm = ref({
    product_id: '' as string | number,
    payment_method: 'cash',
});

const isRetailSubmitting = ref(false);

const retailProducts = computed(() => {
    return allProducts.value.filter(
        (p: Product) => p.is_active && p.type.toLowerCase() !== 'membership',
    );
});

const selectedRetailProduct = computed(() => {
    return (
        retailProducts.value.find(
            (p) => p.id === retailForm.value.product_id,
        ) || null
    );
});

const formatRupiah = (value: number) => {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
    }).format(value);
};

const formatDate = (dateString: string | null) => {
    if (!dateString) {
        return '-';
    }

    const date = new Date(dateString);

    return date.toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'long',
        year: 'numeric',
    });
};

const fetchData = async () => {
    isPageLoading.value = true;

    try {
        // Fetch all customers
        const custRes = await fetch('/api/customers?per_page=100');
        const custData = await custRes.json();

        if (custData.success) {
            customers.value = custData.data;
        }

        // Fetch products
        const prodRes = await fetch('/api/products?per_page=100&is_active=1');
        const prodData = await prodRes.json();

        if (prodData.success) {
            allProducts.value = prodData.data;
            // Filter to only active memberships (case-insensitive)
            products.value = prodData.data.filter(
                (p: Product) =>
                    p.is_active && p.type.toLowerCase() === 'membership',
            );

            if (products.value.length > 0) {
                checkInForm.value.product_id = products.value[0].id;
            }

            // Set default selected retail product
            if (retailProducts.value.length > 0) {
                retailForm.value.product_id = retailProducts.value[0].id;
            }
        }
    } catch (error) {
        console.error('Failed to load check-in data', error);
        toast.error('Gagal mengambil data operasional');
    } finally {
        isPageLoading.value = false;
    }
};

onMounted(() => {
    fetchData();
});

// Autocomplete suggestions
const filteredCustomers = computed(() => {
    if (!customerSearch.value || selectedCustomer.value) {
        return [];
    }

    const query = customerSearch.value.toLowerCase();

    return customers.value
        .filter(
            (c) =>
                c.name.toLowerCase().includes(query) ||
                c.phone.includes(query) ||
                (c.email ?? '').toLowerCase().includes(query),
        )
        .slice(0, 5); // limit to 5 suggestions
});

// Listen to customer search input
watch(customerSearch, (val) => {
    if (val && !selectedCustomer.value) {
        showAutocomplete.value = true;
    } else {
        showAutocomplete.value = false;
    }
});

const handleSelectCustomer = async (customer: Customer) => {
    selectedCustomer.value = customer;
    customerSearch.value = customer.name;
    showAutocomplete.value = false;
    isStatusChecking.value = true;
    activeMembership.value = null;
    activeTab.value = 'checkin';

    try {
        // Check active membership
        const res = await fetch(
            `/api/memberships/active?customer_id=${customer.id}`,
        );
        const result = await res.json();

        if (result.success && result.data) {
            activeMembership.value = result.data;
            // Active membership: a plain check-in, no payment.
            checkInForm.value.action = 'visit';
            checkInForm.value.product_id = result.data.product_id;
        } else {
            // Not active
            checkInForm.value.action = 'register_membership';

            if (products.value.length > 0) {
                checkInForm.value.product_id = products.value[0].id;
            }
        }
    } catch (error) {
        console.error('Failed to check membership status', error);
    } finally {
        isStatusChecking.value = false;
    }
};

const handleReset = () => {
    selectedCustomer.value = null;
    customerSearch.value = '';
    activeMembership.value = null;
    showAutocomplete.value = false;
    activeTab.value = 'checkin';
};

const handleProcessCheckIn = async () => {
    if (!selectedCustomer.value) {
        return;
    }

    isSubmitting.value = true;

    // 'visit' only records attendance; buying actions also send the package and payment method.
    const payload =
        checkInForm.value.action === 'visit'
            ? {
                  customer_id: selectedCustomer.value.id,
                  action: 'visit',
              }
            : {
                  customer_id: selectedCustomer.value.id,
                  product_id: checkInForm.value.product_id,
                  payment_method: checkInForm.value.payment_method,
                  action: checkInForm.value.action,
              };

    try {
        const res = await fetch('/api/check-in', {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
            },
            body: JSON.stringify(payload),
        });
        const result = await res.json();

        if (result.success) {
            toast.success('Check-in absensi berhasil diproses!');

            // Populate success ticket receipt
            const date = new Date();
            const timeStr =
                date.toLocaleDateString('id-ID', {
                    day: '2-digit',
                    month: 'long',
                    year: 'numeric',
                }) +
                ' ' +
                date.toLocaleTimeString('id-ID', {
                    hour: '2-digit',
                    minute: '2-digit',
                });

            // Resolve package name
            let pkgName = 'Kunjungan Harian';
            let expDate = 'Hari ini';

            if (activeMembership.value) {
                pkgName = activeMembership.value.product?.name || 'Paket Aktif';
                expDate = formatDate(activeMembership.value.end_date);
            } else {
                const selectedProduct = products.value.find(
                    (p) => p.id === checkInForm.value.product_id,
                );

                if (selectedProduct) {
                    pkgName = selectedProduct.name;
                    const exp = new Date();
                    exp.setDate(exp.getDate() + selectedProduct.duration);
                    expDate = formatDate(exp.toISOString());
                }
            }

            ticketDetails.value = {
                customerName: selectedCustomer.value.name,
                checkInTime: timeStr,
                packageName: pkgName,
                expiresAt: expDate,
                invoiceNo: result.data.payment?.invoice_number || '-',
                isRetail: false,
            };

            isTicketOpen.value = true;
            handleReset(); // reset panel for next check-in
        } else {
            toast.error(result.message || 'Check-in gagal');
        }
    } catch (error) {
        console.error('Check-in submission failed', error);
        toast.error('Gagal memproses check-in. Terjadi kesalahan koneksi.');
    } finally {
        isSubmitting.value = false;
    }
};

const selectedProductPrice = computed(() => {
    const selected = products.value.find(
        (p) => p.id === checkInForm.value.product_id,
    );

    return selected ? selected.price : 0;
});

const handleProcessRetailSale = async () => {
    if (!selectedCustomer.value || !retailForm.value.product_id) {
        return;
    }

    isRetailSubmitting.value = true;

    const payload = {
        customer_id: selectedCustomer.value.id,
        payment_method: retailForm.value.payment_method,
        items: [{ product_id: retailForm.value.product_id, quantity: 1 }],
    };

    try {
        const res = await fetch('/api/payments', {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
            },
            body: JSON.stringify(payload),
        });
        const result = await res.json();

        if (result.success) {
            toast.success('Pembelian produk berhasil diproses!');

            const selectedProduct = retailProducts.value.find(
                (p) => p.id === retailForm.value.product_id,
            );
            const date = new Date();
            const timeStr =
                date.toLocaleDateString('id-ID', {
                    day: '2-digit',
                    month: 'long',
                    year: 'numeric',
                }) +
                ' ' +
                date.toLocaleTimeString('id-ID', {
                    hour: '2-digit',
                    minute: '2-digit',
                });

            ticketDetails.value = {
                customerName: selectedCustomer.value.name,
                checkInTime: timeStr,
                packageName: selectedProduct?.name || 'Produk Gym',
                expiresAt: 'Pembelian Produk/Retail',
                invoiceNo: result.data.invoice_number || 'INV-PROD',
                isRetail: true,
            };

            isTicketOpen.value = true;

            // Reset retail form
            if (retailProducts.value.length > 0) {
                retailForm.value.product_id = retailProducts.value[0].id;
            }

            retailForm.value.payment_method = 'cash';
        } else {
            toast.error(result.message || 'Gagal memproses pembelian');
        }
    } catch (error) {
        console.error('Error processing retail sale', error);
        toast.error('Terjadi kesalahan koneksi server');
    } finally {
        isRetailSubmitting.value = false;
    }
};
</script>

<template>
    <Head title="Check-In Kasir Gym" />

    <div class="flex flex-col items-start gap-6 p-6 md:flex-row">
        <!-- Left Panel: Search & Customer Selection (Takes 3/5 width) -->
        <div class="flex w-full flex-col gap-6 md:w-3/5">
            <!-- Autocomplete search card -->
            <div
                class="relative rounded-xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900"
            >
                <div class="flex items-center gap-2">
                    <UserCheck class="h-5 w-5 text-[#a3e635]" />
                    <h2 class="text-lg font-semibold">Cari Pelanggan Gym</h2>
                </div>
                <p class="mt-0.5 text-xs text-muted-foreground">
                    Ketikkan nama member, email, atau nomor telepon untuk
                    memulai absensi.
                </p>

                <div class="relative mt-4">
                    <Search
                        class="absolute top-3 left-3.5 h-4.5 w-4.5 text-muted-foreground"
                    />
                    <input
                        v-model="customerSearch"
                        type="text"
                        placeholder="Nama member, No. WA, atau email..."
                        class="w-full rounded-xl border border-zinc-200 bg-zinc-50 py-2.5 pr-4 pl-10 text-sm transition focus:border-[#a3e635] focus:outline-none dark:border-zinc-800 dark:bg-zinc-950"
                        @focus="
                            showAutocomplete =
                                customerSearch.length > 0 && !selectedCustomer
                        "
                    />

                    <!-- Suggestions list -->
                    <div
                        v-if="showAutocomplete && filteredCustomers.length > 0"
                        class="absolute top-12 right-0 left-0 z-50 mt-2 animate-in divide-y divide-zinc-100 overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-lg fade-in slide-in-from-top-1 dark:divide-zinc-900 dark:border-zinc-800 dark:bg-zinc-950"
                    >
                        <div
                            v-for="cust in filteredCustomers"
                            :key="cust.id"
                            class="flex cursor-pointer items-center justify-between px-4 py-3 text-sm transition hover:bg-zinc-50 dark:hover:bg-zinc-900"
                            @click="handleSelectCustomer(cust)"
                        >
                            <div class="flex flex-col gap-0.5">
                                <span
                                    class="font-medium text-zinc-900 dark:text-zinc-100"
                                    >{{ cust.name }}</span
                                >
                                <span class="text-xs text-muted-foreground">{{
                                    cust.phone
                                }}</span>
                            </div>
                            <span
                                class="rounded bg-zinc-100 px-2 py-0.5 text-[10px] font-medium text-zinc-500 dark:bg-zinc-800"
                                >Select</span
                            >
                        </div>
                    </div>

                    <div
                        v-else-if="
                            showAutocomplete && customerSearch.length > 0
                        "
                        class="absolute top-12 right-0 left-0 z-50 mt-2 rounded-xl border border-zinc-200 bg-white p-4 text-center text-xs text-muted-foreground shadow-lg dark:border-zinc-800 dark:bg-zinc-950"
                    >
                        Pelanggan tidak ditemukan. Pastikan sudah didaftarkan di
                        halaman Pelanggan.
                    </div>
                </div>
            </div>

            <!-- Detail & Status Selection Panel -->
            <div
                v-if="selectedCustomer"
                class="flex animate-in flex-col gap-6 rounded-xl border bg-white p-6 shadow-sm duration-150 zoom-in-95 fade-in dark:bg-zinc-900"
                :class="
                    activeMembership
                        ? 'border-zinc-200 dark:border-zinc-800'
                        : 'border-orange-500/20'
                "
            >
                <div
                    class="flex items-start justify-between border-b border-zinc-100 pb-4 dark:border-zinc-800"
                >
                    <div class="flex items-center gap-3">
                        <div
                            class="flex h-11 w-11 items-center justify-center rounded-full border border-[#a3e635]/35 bg-[#a3e635]/15 text-sm font-extrabold text-[#a3e635]"
                        >
                            {{
                                selectedCustomer.name
                                    .substring(0, 2)
                                    .toUpperCase()
                            }}
                        </div>
                        <div>
                            <h3
                                class="text-base font-bold text-zinc-900 dark:text-zinc-100"
                            >
                                {{ selectedCustomer.name }}
                            </h3>
                            <p class="text-xs text-muted-foreground">
                                {{ selectedCustomer.phone }}
                            </p>
                        </div>
                    </div>
                    <Button
                        variant="ghost"
                        size="sm"
                        @click="handleReset"
                        class="flex items-center gap-1 rounded-lg text-xs text-muted-foreground hover:text-zinc-900 dark:hover:text-zinc-100"
                    >
                        <RotateCcw class="h-3.5 w-3.5" />
                        Ganti Member
                    </Button>
                </div>

                <!-- Tabs for Action: Check-in / Retail Sale -->
                <div class="flex border-b border-zinc-100 dark:border-zinc-800">
                    <button
                        @click="activeTab = 'checkin'"
                        class="flex-1 border-b-2 pb-3 text-center text-xs font-bold uppercase transition-all duration-200"
                        :class="
                            activeTab === 'checkin'
                                ? 'border-[#a3e635] text-[#a3e635]'
                                : 'border-transparent text-zinc-400 hover:text-zinc-300'
                        "
                    >
                        Absensi & Membership
                    </button>
                    <button
                        @click="activeTab = 'retail'"
                        class="flex-1 border-b-2 pb-3 text-center text-xs font-bold uppercase transition-all duration-200"
                        :class="
                            activeTab === 'retail'
                                ? 'border-[#a3e635] text-[#a3e635]'
                                : 'border-transparent text-zinc-400 hover:text-zinc-300'
                        "
                    >
                        Minuman & Suplemen
                    </button>
                </div>

                <div
                    v-if="activeTab === 'checkin'"
                    class="animate-in space-y-4 duration-200 fade-in"
                >
                    <!-- Membership status notification -->
                    <div
                        v-if="isStatusChecking"
                        class="animate-pulse py-4 text-center text-xs text-[#a3e635]"
                    >
                        Memeriksa keaktifan membership...
                    </div>

                    <!-- Case A: Active Membership -->
                    <div
                        v-else-if="activeMembership"
                        class="flex flex-col gap-4"
                    >
                        <div
                            class="flex items-start gap-3 rounded-xl border border-[#a3e635]/25 bg-[#a3e635]/10 p-4"
                        >
                            <Check class="mt-0.5 h-5 w-5 text-[#a3e635]" />
                            <div class="text-sm">
                                <span
                                    class="block font-bold text-[#a3e635] drop-shadow-[0_0_8px_rgba(163,230,53,0.15)]"
                                    >MEMBERSHIP AKTIF</span
                                >
                                <p class="mt-1 text-xs text-muted-foreground">
                                    Pelanggan memiliki paket keanggotaan
                                    <span
                                        class="font-semibold text-zinc-900 dark:text-zinc-200"
                                        >{{
                                            activeMembership.product?.name
                                        }}</span
                                    >
                                    yang berlaku sampai
                                    <span
                                        class="font-semibold text-zinc-900 dark:text-zinc-200"
                                        >{{
                                            formatDate(
                                                activeMembership.end_date,
                                            )
                                        }}</span
                                    >.
                                </p>
                            </div>
                        </div>

                        <!-- Instant Check-in Action -->
                        <div class="mt-4 flex flex-col gap-3">
                            <Button
                                @click="handleProcessCheckIn"
                                :disabled="isSubmitting"
                                class="flex w-full items-center justify-center gap-2 rounded-xl bg-[#a3e635] py-6 font-bold text-black shadow-[0_0_15px_rgba(163,230,53,0.15)] transition hover:bg-[#8ecb2d]"
                            >
                                <Sparkles class="h-4.5 w-4.5" />
                                {{
                                    isSubmitting
                                        ? 'Memproses Absensi...'
                                        : 'Lakukan Check-In Absensi'
                                }}
                            </Button>
                            <p
                                class="text-center text-[10px] text-muted-foreground"
                            >
                                Log kunjungan baru akan dicatat langsung tanpa
                                memungut pembayaran tambahan.
                            </p>
                        </div>
                    </div>

                    <!-- Case B: Inactive / Expired Membership -->
                    <div v-else class="flex flex-col gap-5">
                        <div
                            class="flex items-start gap-3 rounded-xl border border-orange-500/20 bg-orange-500/10 p-4"
                        >
                            <AlertCircle
                                class="mt-0.5 h-5 w-5 text-orange-400"
                            />
                            <div class="text-sm">
                                <span class="block font-bold text-orange-400"
                                    >MEMBERSHIP TIDAK AKTIF</span
                                >
                                <p class="mt-1 text-xs text-muted-foreground">
                                    Pelanggan tidak memiliki membership yang
                                    aktif saat ini. Anda perlu mendaftarkan
                                    paket membership baru untuk melakukan
                                    check-in.
                                </p>
                            </div>
                        </div>

                        <!-- Payment Transaction Form -->
                        <div
                            class="space-y-4 border-t border-zinc-100 pt-4 text-sm dark:border-zinc-800"
                        >
                            <h4
                                class="text-xs font-semibold tracking-wider text-zinc-400 uppercase"
                            >
                                Pembayaran Paket Baru
                            </h4>

                            <div class="grid grid-cols-2 gap-4">
                                <!-- Package Select -->
                                <div class="space-y-1">
                                    <Label for="product_id" class="text-xs"
                                        >Pilih Paket Membership</Label
                                    >
                                    <select
                                        id="product_id"
                                        v-model="checkInForm.product_id"
                                        class="h-10 w-full rounded-xl border border-zinc-200 bg-zinc-50 px-3 text-xs transition focus:border-[#a3e635] focus:outline-none dark:border-zinc-800 dark:bg-zinc-950"
                                    >
                                        <option
                                            v-for="p in products"
                                            :key="p.id"
                                            :value="p.id"
                                        >
                                            {{ p.name }} ({{ p.duration }} hari)
                                        </option>
                                    </select>
                                </div>

                                <!-- Payment Method Select -->
                                <div class="space-y-1">
                                    <Label for="payment_method" class="text-xs"
                                        >Metode Pembayaran</Label
                                    >
                                    <select
                                        id="payment_method"
                                        v-model="checkInForm.payment_method"
                                        class="h-10 w-full rounded-xl border border-zinc-200 bg-zinc-50 px-3 text-xs transition focus:border-[#a3e635] focus:outline-none dark:border-zinc-800 dark:bg-zinc-950"
                                    >
                                        <option value="cash">
                                            Tunai (Cash)
                                        </option>
                                        <option value="transfer">
                                            Transfer Bank
                                        </option>
                                        <option value="qris">QRIS</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Action selector -->
                            <div class="space-y-1">
                                <Label for="action" class="text-xs"
                                    >Tindakan</Label
                                >
                                <select
                                    id="action"
                                    v-model="checkInForm.action"
                                    class="h-10 w-full rounded-xl border border-zinc-200 bg-zinc-50 px-3 text-xs transition focus:border-[#a3e635] focus:outline-none dark:border-zinc-800 dark:bg-zinc-950"
                                >
                                    <option value="register_membership">
                                        Registrasi Member Baru
                                    </option>
                                    <option value="renew_membership">
                                        Perpanjang Masa Membership
                                    </option>
                                </select>
                            </div>

                            <!-- Price display -->
                            <div
                                class="mt-2 flex items-center justify-between rounded-xl border border-zinc-100 bg-zinc-50 p-4 dark:border-zinc-800 dark:bg-zinc-950/40"
                            >
                                <span class="text-xs text-muted-foreground"
                                    >Total Tagihan</span
                                >
                                <span
                                    class="text-lg font-extrabold text-[#a3e635]"
                                    >{{
                                        formatRupiah(selectedProductPrice)
                                    }}</span
                                >
                            </div>
                        </div>

                        <!-- Process Renew & Check-In Action -->
                        <div class="flex flex-col gap-3">
                            <Button
                                @click="handleProcessCheckIn"
                                :disabled="isSubmitting"
                                class="flex w-full items-center justify-center gap-2 rounded-xl bg-[#a3e635] py-6 font-bold text-black shadow-[0_0_15px_rgba(163,230,53,0.15)] transition hover:bg-[#8ecb2d]"
                            >
                                <DollarSign class="h-4.5 w-4.5" />
                                {{
                                    isSubmitting
                                        ? 'Memproses Transaksi...'
                                        : 'Bayar & Check-In Absensi'
                                }}
                            </Button>
                        </div>
                    </div>
                </div>

                <div
                    v-else-if="activeTab === 'retail'"
                    class="animate-in space-y-4 duration-200 fade-in"
                >
                    <div
                        class="flex items-start gap-3 rounded-xl border border-[#a3e635]/25 bg-[#a3e635]/10 p-4"
                    >
                        <ShoppingBag class="mt-0.5 h-5 w-5 text-[#a3e635]" />
                        <div class="text-sm">
                            <span
                                class="block font-bold text-[#a3e635] drop-shadow-[0_0_8px_rgba(163,230,53,0.15)]"
                                >PEMBELIAN MINUMAN & SUPLEMEN</span
                            >
                            <p class="mt-1 text-xs text-muted-foreground">
                                Pelanggan ingin membeli produk retail (air
                                mineral, minuman isotonic, suplemen, dll).
                            </p>
                        </div>
                    </div>

                    <!-- Payment Transaction Form for Retail -->
                    <div
                        class="space-y-4 border-t border-zinc-100 pt-4 text-sm dark:border-zinc-800"
                    >
                        <h4
                            class="text-xs font-semibold tracking-wider text-zinc-400 uppercase"
                        >
                            Detail Pembelian Produk
                        </h4>

                        <div class="grid grid-cols-2 gap-4">
                            <!-- Product Select -->
                            <div class="space-y-1">
                                <Label for="retail_product_id" class="text-xs"
                                    >Pilih Produk</Label
                                >
                                <select
                                    id="retail_product_id"
                                    v-model="retailForm.product_id"
                                    class="h-10 w-full rounded-xl border border-zinc-200 bg-zinc-50 px-3 text-xs transition focus:border-[#a3e635] focus:outline-none dark:border-zinc-800 dark:bg-zinc-950"
                                >
                                    <option
                                        v-for="p in retailProducts"
                                        :key="p.id"
                                        :value="p.id"
                                    >
                                        {{ p.name }} -
                                        {{ formatRupiah(p.price) }} (Stok:
                                        {{ p.stock ?? 'Tersedia' }})
                                    </option>
                                </select>
                            </div>

                            <!-- Payment Method Select -->
                            <div class="space-y-1">
                                <Label
                                    for="retail_payment_method"
                                    class="text-xs"
                                    >Metode Pembayaran</Label
                                >
                                <select
                                    id="retail_payment_method"
                                    v-model="retailForm.payment_method"
                                    class="h-10 w-full rounded-xl border border-zinc-200 bg-zinc-50 px-3 text-xs transition focus:border-[#a3e635] focus:outline-none dark:border-zinc-800 dark:bg-zinc-950"
                                >
                                    <option value="cash">Tunai (Cash)</option>
                                    <option value="transfer">
                                        Transfer Bank
                                    </option>
                                    <option value="qris">QRIS</option>
                                </select>
                            </div>
                        </div>

                        <!-- Price display -->
                        <div
                            class="mt-2 flex items-center justify-between rounded-xl border border-zinc-100 bg-zinc-50 p-4 dark:border-zinc-800 dark:bg-zinc-950/40"
                        >
                            <span class="text-xs text-muted-foreground"
                                >Total Pembayaran</span
                            >
                            <span class="text-lg font-extrabold text-[#a3e635]">
                                {{
                                    selectedRetailProduct
                                        ? formatRupiah(
                                              selectedRetailProduct.price,
                                          )
                                        : 'Rp 0'
                                }}
                            </span>
                        </div>
                    </div>

                    <!-- Process Retail Sale Action -->
                    <div class="flex flex-col gap-3">
                        <Button
                            @click="handleProcessRetailSale"
                            :disabled="
                                isRetailSubmitting || !retailForm.product_id
                            "
                            class="flex w-full items-center justify-center gap-2 rounded-xl bg-[#a3e635] py-6 font-bold text-black shadow-[0_0_15px_rgba(163,230,53,0.15)] transition hover:bg-[#8ecb2d]"
                        >
                            <DollarSign class="h-4.5 w-4.5" />
                            {{
                                isRetailSubmitting
                                    ? 'Memproses Transaksi...'
                                    : 'Bayar & Konfirmasi Pembelian'
                            }}
                        </Button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Panel: Rules & Information (Takes 2/5 width) -->
        <div
            class="w-full space-y-4 rounded-xl border border-zinc-200 bg-white p-6 shadow-sm md:w-2/5 dark:border-zinc-800 dark:bg-zinc-900"
        >
            <h3 class="flex items-center gap-2 text-lg font-semibold">
                <Activity class="h-5 w-5 text-[#a3e635]" />
                Petunjuk Meja Resepsionis
            </h3>
            <div
                class="space-y-3 text-xs leading-relaxed text-muted-foreground"
            >
                <p>
                    1. **Identifikasi Member**: Mintalah pelanggan menyebutkan
                    nama lengkap atau nomor telepon terdaftar.
                </p>
                <p>
                    2. **Pencarian Kilat**: Gunakan kotak pencarian di sisi
                    kiri. Sistem akan langsung memfilter daftar pelanggan.
                </p>
                <p>
                    3. **Validasi Membership**: Sistem secara cerdas akan
                    mengecek apakah pelanggan memiliki keanggotaan aktif atau
                    tidak.
                </p>
                <div>
                    <strong>4.Aksi Absen:</strong>
                    <ul class="mt-1 list-disc space-y-1 pl-4">
                        <li>
                            **Jika Aktif**: Tekan tombol "Lakukan Check-In"
                            untuk mencatat kunjungan tanpa dipungut biaya.
                        </li>
                        <li>
                            **Jika Tidak/Expired**: Masukkan paket pilihan,
                            metode bayar, lalu tekan "Bayar & Check-In" untuk
                            memproses pembayaran dan mengaktifkan member secara
                            instan.
                        </li>
                    </ul>
                </div>
                <p>
                    5. **Struk Transaksi**: Struk digital karcis masuk akan
                    otomatis muncul setelah transaksi berhasil diproses.
                </p>
            </div>
        </div>

        <!-- Digital Ticket Receipt Dialog (CSS styled karcis) -->
        <Dialog v-model:open="isTicketOpen">
            <DialogContent
                class="max-w-xs overflow-hidden rounded-3xl border border-zinc-200 bg-white p-0 shadow-2xl dark:border-zinc-800 dark:bg-zinc-950"
            >
                <!-- Receipt Border Pattern -->
                <div class="h-3 w-full bg-[#a3e635]"></div>

                <div class="flex flex-col gap-6 p-6 text-sm">
                    <!-- Ticket Header -->
                    <div
                        class="flex flex-col items-center gap-1.5 border-b border-dashed border-zinc-200 pb-4 text-center dark:border-zinc-800"
                    >
                        <img
                            src="/NRGYM-LOGO.png"
                            alt="NR GYM Logo"
                            class="h-16 w-16 object-contain"
                        />
                        <h2
                            class="text-base font-extrabold tracking-tight text-zinc-950 dark:text-zinc-50"
                        >
                            NR_GYM
                        </h2>
                        <span class="text-[10px] text-muted-foreground"
                            >FITNESS CENTER - INVOICE</span
                        >
                    </div>

                    <!-- Ticket Details -->
                    <div class="space-y-3">
                        <div class="flex justify-between">
                            <span class="text-xs text-muted-foreground"
                                >Pelanggan:</span
                            >
                            <span
                                class="text-right font-semibold text-zinc-950 dark:text-zinc-100"
                                >{{ ticketDetails.customerName }}</span
                            >
                        </div>
                        <div class="flex justify-between">
                            <span class="text-xs text-muted-foreground">{{
                                ticketDetails.isRetail
                                    ? 'Waktu Pembelian:'
                                    : 'Waktu Check-In:'
                            }}</span>
                            <span
                                class="text-right text-xs text-zinc-800 dark:text-zinc-200"
                                >{{ ticketDetails.checkInTime }}</span
                            >
                        </div>
                        <div class="flex justify-between">
                            <span class="text-xs text-muted-foreground">{{
                                ticketDetails.isRetail
                                    ? 'Produk/Suplemen:'
                                    : 'Paket Keanggotaan:'
                            }}</span>
                            <span
                                class="text-right font-medium text-zinc-800 dark:text-zinc-200"
                                >{{ ticketDetails.packageName }}</span
                            >
                        </div>
                        <div class="flex justify-between">
                            <span class="text-xs text-muted-foreground"
                                >Invoice No:</span
                            >
                            <span
                                class="text-right font-mono text-xs text-zinc-950 dark:text-zinc-100"
                                >{{ ticketDetails.invoiceNo }}</span
                            >
                        </div>
                        <div
                            class="flex justify-between border-t border-dashed border-zinc-200 pt-3 dark:border-zinc-800"
                        >
                            <span class="text-xs text-muted-foreground">{{
                                ticketDetails.isRetail
                                    ? 'Keterangan:'
                                    : 'Masa Berlaku S/d:'
                            }}</span>
                            <span class="text-right font-bold text-[#a3e635]">{{
                                ticketDetails.expiresAt
                            }}</span>
                        </div>
                    </div>

                    <!-- Simulated CSS barcode for premium vibe -->
                    <div
                        class="flex flex-col items-center gap-2 border-t border-dashed border-zinc-200 pt-4 dark:border-zinc-800"
                    >
                        <div
                            class="flex h-10 w-full items-center justify-around overflow-hidden rounded bg-zinc-950 px-2 opacity-80 dark:bg-zinc-900"
                        >
                            <div
                                v-for="i in 28"
                                :key="i"
                                class="h-full bg-zinc-300"
                                :style="{
                                    width: `${[1, 2, 4, 1, 3, 2, 1][i % 7]}px`,
                                }"
                            ></div>
                        </div>
                        <span
                            class="font-mono text-[9px] tracking-widest text-muted-foreground"
                            >{{ ticketDetails.invoiceNo }}</span
                        >
                    </div>

                    <!-- Simulated print actions -->
                    <div class="flex gap-2">
                        <Button
                            class="flex flex-1 items-center justify-center gap-1.5 rounded-xl bg-zinc-900 py-5 text-xs font-semibold text-white hover:bg-zinc-800 dark:bg-zinc-800 dark:hover:bg-zinc-700"
                            @click="isTicketOpen = false"
                        >
                            <Printer class="h-3.5 w-3.5" />
                            Cetak Struk
                        </Button>
                        <Button
                            variant="outline"
                            class="rounded-xl border-zinc-200 py-5 text-xs dark:border-zinc-800"
                            @click="isTicketOpen = false"
                        >
                            Tutup
                        </Button>
                    </div>
                </div>
            </DialogContent>
        </Dialog>
    </div>
</template>
