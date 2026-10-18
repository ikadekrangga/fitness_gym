<script setup lang="ts">
import { ref, onMounted, computed, watch } from 'vue';
import { Head } from '@inertiajs/vue3';
import { 
    UserCheck, 
    Search, 
    User, 
    CreditCard, 
    Calendar, 
    Sparkles, 
    AlertCircle, 
    DollarSign, 
    Check, 
    Printer, 
    RotateCcw,
    Activity,
    ShoppingBag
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
                title: 'Absensi & Check-In',
                href: '/check-in',
            },
        ],
    },
});

interface Customer {
    id: number;
    name: string;
    email: string;
    phone: string;
}

interface Product {
    id: number;
    name: string;
    price: number;
    duration: number;
    type: string;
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
    payment_method: 'cash' as 'cash' | 'card',
    action: 'register_membership' as 'register_membership' | 'renew_membership' | 'cancel_membership'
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
    isRetail: false
});

const allProducts = ref<Product[]>([]);
const activeTab = ref('checkin');

const retailForm = ref({
    product_id: '' as string | number,
    payment_method: 'cash'
});

const isRetailSubmitting = ref(false);

const retailProducts = computed(() => {
    return allProducts.value.filter((p: Product) => p.is_active && p.type.toLowerCase() !== 'membership');
});

const selectedRetailProduct = computed(() => {
    return retailProducts.value.find(p => p.id === retailForm.value.product_id) || null;
});

const formatRupiah = (value: number) => {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0
    }).format(value);
};

const formatDate = (dateString: string | null) => {
    if (!dateString) return '-';
    const date = new Date(dateString);
    return date.toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' });
};

const fetchData = async () => {
    isPageLoading.value = true;
    try {
        // Fetch all customers
        const custRes = await fetch('/api/customers');
        const custData = await custRes.json();
        if (custData.success) {
            customers.value = custData.data;
        }

        // Fetch products
        const prodRes = await fetch('/api/products');
        const prodData = await prodRes.json();
        if (prodData.success) {
            allProducts.value = prodData.data;
            // Filter to only active memberships (case-insensitive)
            products.value = prodData.data.filter((p: Product) => p.is_active && p.type.toLowerCase() === 'membership');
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
    if (!customerSearch.value || selectedCustomer.value) return [];
    const query = customerSearch.value.toLowerCase();
    return customers.value.filter(c => 
        c.name.toLowerCase().includes(query) || 
        c.phone.includes(query) ||
        c.email.toLowerCase().includes(query)
    ).slice(0, 5); // limit to 5 suggestions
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
        const res = await fetch(`/api/memberships/active?customer_id=${customer.id}`);
        const result = await res.json();
        if (result.success && result.data) {
            activeMembership.value = result.data;
            checkInForm.value.action = 'renew_membership';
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
    if (!selectedCustomer.value) return;

    isSubmitting.value = true;

    // Build payload. Note: controller requires all fields to pass validation
    // Even if membership is active (where backend doesn't make payments), we still submit dummy valid values.
    const payload = {
        customer_id: selectedCustomer.value.id,
        product_id: activeMembership.value ? activeMembership.value.product_id : checkInForm.value.product_id,
        payment_method: checkInForm.value.payment_method,
        action: checkInForm.value.action
    };

    try {
        const res = await fetch('/api/check-in', {
            method: 'POST',
            headers: { 
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken()
            },
            body: JSON.stringify(payload)
        });
        const result = await res.json();

        if (result.success) {
            toast.success('Check-in absensi berhasil diproses!');
            
            // Populate success ticket receipt
            const date = new Date();
            const timeStr = date.toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' }) + ' ' + date.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
            
            // Resolve package name
            let pkgName = 'Kunjungan Harian';
            let expDate = 'Hari ini';

            if (activeMembership.value) {
                pkgName = activeMembership.value.product?.name || 'Paket Aktif';
                expDate = formatDate(activeMembership.value.end_date);
            } else {
                const selectedProduct = products.value.find(p => p.id === checkInForm.value.product_id);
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
                invoiceNo: result.data.invoice_number || 'TRX-' + Math.floor(100000 + Math.random() * 900000),
                isRetail: false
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
    const selected = products.value.find(p => p.id === checkInForm.value.product_id);
    return selected ? selected.price : 0;
});

const handleProcessRetailSale = async () => {
    if (!selectedCustomer.value || !retailForm.value.product_id) return;
    
    isRetailSubmitting.value = true;
    
    const payload = {
        customer_id: selectedCustomer.value.id,
        product_id: retailForm.value.product_id,
        payment_method: retailForm.value.payment_method
    };
    
    try {
        const res = await fetch('/api/payments', {
            method: 'POST',
            headers: { 
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken()
            },
            body: JSON.stringify(payload)
        });
        const result = await res.json();
        
        if (result.success) {
            toast.success('Pembelian produk berhasil diproses!');
            
            const selectedProduct = retailProducts.value.find(p => p.id === retailForm.value.product_id);
            const date = new Date();
            const timeStr = date.toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' }) + ' ' + date.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
            
            ticketDetails.value = {
                customerName: selectedCustomer.value.name,
                checkInTime: timeStr,
                packageName: selectedProduct?.name || 'Produk Gym',
                expiresAt: 'Pembelian Produk/Retail',
                invoiceNo: result.data.invoice_number || 'INV-PROD',
                isRetail: true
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

    <div class="flex flex-col md:flex-row gap-6 p-6 items-start">
        
        <!-- Left Panel: Search & Customer Selection (Takes 3/5 width) -->
        <div class="w-full md:w-3/5 flex flex-col gap-6">
            <!-- Autocomplete search card -->
            <div class="rounded-xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 p-6 shadow-sm relative">
                <div class="flex items-center gap-2">
                    <UserCheck class="w-5 h-5 text-[#a3e635]" />
                    <h2 class="font-semibold text-lg">Cari Pelanggan Gym</h2>
                </div>
                <p class="text-xs text-muted-foreground mt-0.5">Ketikkan nama member, email, atau nomor telepon untuk memulai absensi.</p>

                <div class="relative mt-4">
                    <Search class="absolute left-3.5 top-3 w-4.5 h-4.5 text-muted-foreground" />
                    <input 
                        v-model="customerSearch"
                        type="text" 
                        placeholder="Nama member, No. WA, atau email..." 
                        class="w-full pl-10 pr-4 py-2.5 bg-zinc-50 dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl text-sm focus:outline-none focus:border-[#a3e635] transition"
                        @focus="showAutocomplete = customerSearch.length > 0 && !selectedCustomer"
                    />

                    <!-- Suggestions list -->
                    <div 
                        v-if="showAutocomplete && filteredCustomers.length > 0"
                        class="absolute left-0 right-0 top-12 mt-2 bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl shadow-lg z-50 overflow-hidden divide-y divide-zinc-100 dark:divide-zinc-900 animate-in fade-in slide-in-from-top-1"
                    >
                        <div 
                            v-for="cust in filteredCustomers" 
                            :key="cust.id"
                            class="px-4 py-3 hover:bg-zinc-50 dark:hover:bg-zinc-900 cursor-pointer flex items-center justify-between text-sm transition"
                            @click="handleSelectCustomer(cust)"
                        >
                            <div class="flex flex-col gap-0.5">
                                <span class="font-medium text-zinc-900 dark:text-zinc-100">{{ cust.name }}</span>
                                <span class="text-xs text-muted-foreground">{{ cust.phone }}</span>
                            </div>
                            <span class="text-[10px] bg-zinc-100 dark:bg-zinc-800 px-2 py-0.5 rounded text-zinc-500 font-medium">Select</span>
                        </div>
                    </div>
                    
                    <div 
                        v-else-if="showAutocomplete && customerSearch.length > 0"
                        class="absolute left-0 right-0 top-12 mt-2 p-4 text-center text-xs text-muted-foreground bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl shadow-lg z-50"
                    >
                        Pelanggan tidak ditemukan. Pastikan sudah didaftarkan di halaman Pelanggan.
                    </div>
                </div>
            </div>

            <!-- Detail & Status Selection Panel -->
            <div 
                v-if="selectedCustomer"
                class="rounded-xl border bg-white dark:bg-zinc-900 p-6 shadow-sm flex flex-col gap-6 animate-in fade-in zoom-in-95 duration-150"
                :class="activeMembership ? 'border-zinc-200 dark:border-zinc-800' : 'border-orange-500/20'"
            >
                <div class="flex items-start justify-between border-b border-zinc-100 dark:border-zinc-800 pb-4">
                    <div class="flex items-center gap-3">
                        <div class="w-11 h-11 rounded-full bg-[#a3e635]/15 border border-[#a3e635]/35 flex items-center justify-center text-[#a3e635] font-extrabold text-sm">
                            {{ selectedCustomer.name.substring(0, 2).toUpperCase() }}
                        </div>
                        <div>
                            <h3 class="font-bold text-base text-zinc-900 dark:text-zinc-100">{{ selectedCustomer.name }}</h3>
                            <p class="text-xs text-muted-foreground">{{ selectedCustomer.phone }}</p>
                        </div>
                    </div>
                    <Button variant="ghost" size="sm" @click="handleReset" class="text-xs text-muted-foreground hover:text-zinc-900 dark:hover:text-zinc-100 flex items-center gap-1 rounded-lg">
                        <RotateCcw class="w-3.5 h-3.5" />
                        Ganti Member
                    </Button>
                </div>

                <!-- Tabs for Action: Check-in / Retail Sale -->
                <div class="flex border-b border-zinc-100 dark:border-zinc-800">
                    <button 
                        @click="activeTab = 'checkin'" 
                        class="flex-1 pb-3 text-xs font-bold uppercase border-b-2 text-center transition-all duration-200"
                        :class="activeTab === 'checkin' ? 'border-[#a3e635] text-[#a3e635]' : 'border-transparent text-zinc-400 hover:text-zinc-300'"
                    >
                        Absensi & Membership
                    </button>
                    <button 
                        @click="activeTab = 'retail'" 
                        class="flex-1 pb-3 text-xs font-bold uppercase border-b-2 text-center transition-all duration-200"
                        :class="activeTab === 'retail' ? 'border-[#a3e635] text-[#a3e635]' : 'border-transparent text-zinc-400 hover:text-zinc-300'"
                    >
                        Minuman & Suplemen
                    </button>
                </div>

                <div v-if="activeTab === 'checkin'" class="space-y-4 animate-in fade-in duration-200">
                    <!-- Membership status notification -->
                    <div v-if="isStatusChecking" class="py-4 text-center animate-pulse text-[#a3e635] text-xs">
                        Memeriksa keaktifan membership...
                    </div>

                    <!-- Case A: Active Membership -->
                    <div v-else-if="activeMembership" class="flex flex-col gap-4">
                        <div class="rounded-xl bg-[#a3e635]/10 border border-[#a3e635]/25 p-4 flex items-start gap-3">
                            <Check class="w-5 h-5 text-[#a3e635] mt-0.5" />
                            <div class="text-sm">
                                <span class="font-bold text-[#a3e635] drop-shadow-[0_0_8px_rgba(163,230,53,0.15)] block">MEMBERSHIP AKTIF</span>
                                <p class="text-xs text-muted-foreground mt-1">
                                    Pelanggan memiliki paket keanggotaan <span class="font-semibold text-zinc-900 dark:text-zinc-200">{{ activeMembership.product?.name }}</span> yang berlaku sampai <span class="font-semibold text-zinc-900 dark:text-zinc-200">{{ formatDate(activeMembership.end_date) }}</span>.
                                </p>
                            </div>
                        </div>

                        <!-- Instant Check-in Action -->
                        <div class="mt-4 flex flex-col gap-3">
                            <Button 
                                @click="handleProcessCheckIn" 
                                :disabled="isSubmitting"
                                class="w-full bg-[#a3e635] text-black hover:bg-[#8ecb2d] font-bold py-6 rounded-xl flex items-center justify-center gap-2 shadow-[0_0_15px_rgba(163,230,53,0.15)] transition"
                            >
                                <Sparkles class="w-4.5 h-4.5" />
                                {{ isSubmitting ? 'Memproses Absensi...' : 'Lakukan Check-In Absensi' }}
                            </Button>
                            <p class="text-[10px] text-center text-muted-foreground">Log kunjungan baru akan dicatat langsung tanpa memungut pembayaran tambahan.</p>
                        </div>
                    </div>

                    <!-- Case B: Inactive / Expired Membership -->
                    <div v-else class="flex flex-col gap-5">
                        <div class="rounded-xl bg-orange-500/10 border border-orange-500/20 p-4 flex items-start gap-3">
                            <AlertCircle class="w-5 h-5 text-orange-400 mt-0.5" />
                            <div class="text-sm">
                                <span class="font-bold text-orange-400 block">MEMBERSHIP TIDAK AKTIF</span>
                                <p class="text-xs text-muted-foreground mt-1">
                                    Pelanggan tidak memiliki membership yang aktif saat ini. Anda perlu mendaftarkan paket membership baru untuk melakukan check-in.
                                </p>
                            </div>
                        </div>

                        <!-- Payment Transaction Form -->
                        <div class="space-y-4 border-t border-zinc-100 dark:border-zinc-800 pt-4 text-sm">
                            <h4 class="font-semibold text-xs tracking-wider uppercase text-zinc-400">Pembayaran Paket Baru</h4>
                            
                            <div class="grid grid-cols-2 gap-4">
                                <!-- Package Select -->
                                <div class="space-y-1">
                                    <Label for="product_id" class="text-xs">Pilih Paket Membership</Label>
                                    <select 
                                        id="product_id" 
                                        v-model="checkInForm.product_id"
                                        class="w-full h-10 px-3 bg-zinc-50 dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl text-xs focus:outline-none focus:border-[#a3e635] transition"
                                    >
                                        <option v-for="p in products" :key="p.id" :value="p.id">
                                            {{ p.name }} ({{ p.duration }} hari)
                                        </option>
                                    </select>
                                </div>
                                
                                <!-- Payment Method Select -->
                                <div class="space-y-1">
                                    <Label for="payment_method" class="text-xs">Metode Pembayaran</Label>
                                    <select 
                                        id="payment_method" 
                                        v-model="checkInForm.payment_method"
                                        class="w-full h-10 px-3 bg-zinc-50 dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl text-xs focus:outline-none focus:border-[#a3e635] transition"
                                    >
                                        <option value="cash">Tunai (Cash)</option>
                                        <option value="card">Kartu Debit/Kredit (Card)</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Action selector -->
                            <div class="space-y-1">
                                <Label for="action" class="text-xs">Tindakan</Label>
                                <select 
                                    id="action" 
                                    v-model="checkInForm.action"
                                    class="w-full h-10 px-3 bg-zinc-50 dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl text-xs focus:outline-none focus:border-[#a3e635] transition"
                                >
                                    <option value="register_membership">Registrasi Member Baru</option>
                                    <option value="renew_membership">Perpanjang Masa Membership</option>
                                </select>
                            </div>

                            <!-- Price display -->
                            <div class="bg-zinc-50 dark:bg-zinc-950/40 p-4 rounded-xl border border-zinc-100 dark:border-zinc-800 flex items-center justify-between mt-2">
                                <span class="text-xs text-muted-foreground">Total Tagihan</span>
                                <span class="font-extrabold text-lg text-[#a3e635]">{{ formatRupiah(selectedProductPrice) }}</span>
                            </div>
                        </div>

                        <!-- Process Renew & Check-In Action -->
                        <div class="flex flex-col gap-3">
                            <Button 
                                @click="handleProcessCheckIn" 
                                :disabled="isSubmitting"
                                class="w-full bg-[#a3e635] text-black hover:bg-[#8ecb2d] font-bold py-6 rounded-xl flex items-center justify-center gap-2 shadow-[0_0_15px_rgba(163,230,53,0.15)] transition"
                            >
                                <DollarSign class="w-4.5 h-4.5" />
                                {{ isSubmitting ? 'Memproses Transaksi...' : 'Bayar & Check-In Absensi' }}
                            </Button>
                        </div>
                    </div>
                </div>

                <div v-else-if="activeTab === 'retail'" class="space-y-4 animate-in fade-in duration-200">
                    <div class="rounded-xl bg-[#a3e635]/10 border border-[#a3e635]/25 p-4 flex items-start gap-3">
                        <ShoppingBag class="w-5 h-5 text-[#a3e635] mt-0.5" />
                        <div class="text-sm">
                            <span class="font-bold text-[#a3e635] drop-shadow-[0_0_8px_rgba(163,230,53,0.15)] block">PEMBELIAN MINUMAN & SUPLEMEN</span>
                            <p class="text-xs text-muted-foreground mt-1">
                                Pelanggan ingin membeli produk retail (air mineral, minuman isotonic, suplemen, dll).
                            </p>
                        </div>
                    </div>

                    <!-- Payment Transaction Form for Retail -->
                    <div class="space-y-4 border-t border-zinc-100 dark:border-zinc-800 pt-4 text-sm">
                        <h4 class="font-semibold text-xs tracking-wider uppercase text-zinc-400">Detail Pembelian Produk</h4>
                        
                        <div class="grid grid-cols-2 gap-4">
                            <!-- Product Select -->
                            <div class="space-y-1">
                                <Label for="retail_product_id" class="text-xs">Pilih Produk</Label>
                                <select 
                                    id="retail_product_id" 
                                    v-model="retailForm.product_id"
                                    class="w-full h-10 px-3 bg-zinc-50 dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl text-xs focus:outline-none focus:border-[#a3e635] transition"
                                >
                                    <option v-for="p in retailProducts" :key="p.id" :value="p.id">
                                        {{ p.name }} - {{ formatRupiah(p.price) }} (Stok: {{ p.stock ?? 'Tersedia' }})
                                    </option>
                                </select>
                            </div>
                            
                            <!-- Payment Method Select -->
                            <div class="space-y-1">
                                <Label for="retail_payment_method" class="text-xs">Metode Pembayaran</Label>
                                <select 
                                    id="retail_payment_method" 
                                    v-model="retailForm.payment_method"
                                    class="w-full h-10 px-3 bg-zinc-50 dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl text-xs focus:outline-none focus:border-[#a3e635] transition"
                                >
                                    <option value="cash">Tunai (Cash)</option>
                                    <option value="transfer">Transfer Bank</option>
                                    <option value="virtual_account">Virtual Account</option>
                                </select>
                            </div>
                        </div>

                        <!-- Price display -->
                        <div class="bg-zinc-50 dark:bg-zinc-950/40 p-4 rounded-xl border border-zinc-100 dark:border-zinc-800 flex items-center justify-between mt-2">
                            <span class="text-xs text-muted-foreground">Total Pembayaran</span>
                            <span class="font-extrabold text-lg text-[#a3e635]">
                                {{ selectedRetailProduct ? formatRupiah(selectedRetailProduct.price) : 'Rp 0' }}
                            </span>
                        </div>
                    </div>

                    <!-- Process Retail Sale Action -->
                    <div class="flex flex-col gap-3">
                        <Button 
                            @click="handleProcessRetailSale" 
                            :disabled="isRetailSubmitting || !retailForm.product_id"
                            class="w-full bg-[#a3e635] text-black hover:bg-[#8ecb2d] font-bold py-6 rounded-xl flex items-center justify-center gap-2 shadow-[0_0_15px_rgba(163,230,53,0.15)] transition"
                        >
                            <DollarSign class="w-4.5 h-4.5" />
                            {{ isRetailSubmitting ? 'Memproses Transaksi...' : 'Bayar & Konfirmasi Pembelian' }}
                        </Button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Panel: Rules & Information (Takes 2/5 width) -->
        <div class="w-full md:w-2/5 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 p-6 shadow-sm space-y-4">
            <h3 class="font-semibold text-lg flex items-center gap-2">
                <Activity class="w-5 h-5 text-[#a3e635]" />
                Petunjuk Meja Resepsionis
            </h3>
            <div class="space-y-3 text-xs text-muted-foreground leading-relaxed">
<<<<<<< Updated upstream
                <p>1.  **Identifikasi Member**: Mintalah pelanggan menyebutkan nama lengkap atau nomor telepon terdaftar.</p>
                <p>2.  **Pencarian Kilat**: Gunakan kotak pencarian di sisi kiri. Sistem akan langsung memfilter daftar pelanggan.</p>
                <p>3.  **Validasi Membership**: Sistem secara cerdas akan mengecek apakah pelanggan memiliki keanggotaan aktif atau tidak.</p>
                <p>4.  **Aksi Absen**:
                   <ul class="list-disc pl-4 mt-1 space-y-1">
                       <li>**Jika Aktif**: Tekan tombol "Lakukan Check-In" untuk mencatat kunjungan tanpa dipungut biaya.</li>
                       <li>**Jika Tidak/Expired**: Masukkan paket pilihan, metode bayar, lalu tekan "Bayar & Check-In" untuk memproses pembayaran dan mengaktifkan member secara instan.</li>
                   </ul>
                </p>
                <p>5.  **Struk Transaksi**: Struk digital karcis masuk akan otomatis muncul setelah transaksi berhasil diproses.</p>
=======
                <p>1. **Identifikasi Member**: Mintalah pelanggan menyebutkan nama lengkap atau nomor telepon terdaftar.</p>
                <p>2. **Pencarian Kilat**: Gunakan kotak pencarian di sisi kiri. Sistem akan langsung memfilter daftar pelanggan.</p>
                <p>3.  **Validasi Membership**: Sistem secara cerdas akan mengecek apakah pelanggan memiliki keanggotaan aktif atau tidak.</p>
                <div><strong>4.Aksi Absen:</strong>
                   <div class="list-disc pl-4 mt-1 space-y-1">
                       <li>**Jika Aktif**: Tekan tombol "Lakukan Check-In" untuk mencatat kunjungan tanpa dipungut biaya.</li>
                       <li>**Jika Tidak/Expired**: Masukkan paket pilihan, metode bayar, lalu tekan "Bayar & Check-In" untuk memproses pembayaran dan mengaktifkan member secara instan.</li>
                   </div>
                </div>
                <p>5. **Struk Transaksi**: Struk digital karcis masuk akan otomatis muncul setelah transaksi berhasil diproses.</p>
>>>>>>> Stashed changes
            </div>
        </div>

        <!-- Digital Ticket Receipt Dialog (CSS styled karcis) -->
        <Dialog v-model:open="isTicketOpen">
            <DialogContent class="max-w-xs p-0 bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-3xl overflow-hidden shadow-2xl">
                <!-- Receipt Border Pattern -->
                <div class="bg-[#a3e635] h-3 w-full"></div>
                
                <div class="p-6 flex flex-col gap-6 text-sm">
                    <!-- Ticket Header -->
                    <div class="flex flex-col items-center text-center gap-1.5 border-b border-dashed border-zinc-200 dark:border-zinc-800 pb-4">
                        <img src="/NRGYM-LOGO.png" alt="NR GYM Logo" class="w-16 h-16 object-contain" />
                        <h2 class="font-extrabold text-base tracking-tight text-zinc-950 dark:text-zinc-50">NR_GYM</h2>
                        <span class="text-[10px] text-muted-foreground">FITNESS CENTER - INVOICE</span>
                    </div>

                    <!-- Ticket Details -->
                    <div class="space-y-3">
                        <div class="flex justify-between">
                            <span class="text-xs text-muted-foreground">Pelanggan:</span>
                            <span class="font-semibold text-zinc-950 dark:text-zinc-100 text-right">{{ ticketDetails.customerName }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-xs text-muted-foreground">{{ ticketDetails.isRetail ? 'Waktu Pembelian:' : 'Waktu Check-In:' }}</span>
                            <span class="text-xs text-zinc-800 dark:text-zinc-200 text-right">{{ ticketDetails.checkInTime }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-xs text-muted-foreground">{{ ticketDetails.isRetail ? 'Produk/Suplemen:' : 'Paket Keanggotaan:' }}</span>
                            <span class="font-medium text-zinc-800 dark:text-zinc-200 text-right">{{ ticketDetails.packageName }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-xs text-muted-foreground">Invoice No:</span>
                            <span class="font-mono text-xs text-zinc-950 dark:text-zinc-100 text-right">{{ ticketDetails.invoiceNo }}</span>
                        </div>
                        <div class="flex justify-between border-t border-dashed border-zinc-200 dark:border-zinc-800 pt-3">
                            <span class="text-xs text-muted-foreground">{{ ticketDetails.isRetail ? 'Keterangan:' : 'Masa Berlaku S/d:' }}</span>
                            <span class="font-bold text-[#a3e635] text-right">{{ ticketDetails.expiresAt }}</span>
                        </div>
                    </div>

                    <!-- Simulated CSS barcode for premium vibe -->
                    <div class="flex flex-col items-center gap-2 border-t border-dashed border-zinc-200 dark:border-zinc-800 pt-4">
                        <div class="h-10 w-full bg-zinc-950 dark:bg-zinc-900 rounded flex items-center justify-around px-2 opacity-80 overflow-hidden">
                            <div v-for="i in 28" :key="i" class="h-full bg-zinc-300" :style="{ width: `${[1, 2, 4, 1, 3, 2, 1][i % 7]}px` }"></div>
                        </div>
                        <span class="text-[9px] font-mono tracking-widest text-muted-foreground">{{ ticketDetails.invoiceNo }}</span>
                    </div>

                    <!-- Simulated print actions -->
                    <div class="flex gap-2">
                        <Button 
                            class="flex-1 bg-zinc-900 dark:bg-zinc-800 text-white hover:bg-zinc-800 dark:hover:bg-zinc-700 font-semibold rounded-xl flex items-center justify-center gap-1.5 text-xs py-5"
                            @click="isTicketOpen = false"
                        >
                            <Printer class="w-3.5 h-3.5" />
                            Cetak Struk
                        </Button>
                        <Button 
                            variant="outline" 
                            class="rounded-xl border-zinc-200 dark:border-zinc-800 text-xs py-5"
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
