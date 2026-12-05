<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import {
    Users,
    Search,
    Plus,
    Edit2,
    Trash2,
    Calendar,
    DollarSign,
    Phone,
    MapPin,
    Mail,
    ShieldAlert,
} from 'lucide-vue-next';
import { ref, onMounted, computed } from 'vue';
import { toast } from 'vue-sonner';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
    DialogFooter,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Sheet,
    SheetContent,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { getCsrfToken } from '@/lib/utils';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Daftar Pelanggan',
                href: '/customers',
            },
        ],
    },
});

interface Customer {
    id: number;
    name: string;
    email: string | null;
    phone: string;
    address: string | null;
}

interface Payment {
    id: number;
    invoice_number: string;
    total_amount: number;
    payment_method: string;
    status: string;
    paid_at: string;
}

interface Visit {
    id: number;
    check_in_time: string;
    membership?: {
        product?: {
            name: string;
        };
    };
}

const customers = ref<Customer[]>([]);
const isLoading = ref(true);
const searchQuery = ref('');

const page = usePage();
const isAdmin = computed(() => page.props.auth.user?.role === 'admin');

// Dialogs and Drawer States
const isAddEditOpen = ref(false);
const isDeleteOpen = ref(false);
const isDrawerOpen = ref(false);

const selectedCustomer = ref<Customer | null>(null);
const currentCustomerPayments = ref<Payment[]>([]);
const currentCustomerVisits = ref<Visit[]>([]);
const isDrawerLoading = ref(false);

// Form Fields
const form = ref({
    id: null as number | null,
    name: '',
    email: '',
    phone: '',
    address: '',
});

const formErrors = ref({
    name: '',
    email: '',
    phone: '',
    address: '',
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
        hour: '2-digit',
        minute: '2-digit',
    });
};

const fetchCustomers = async () => {
    isLoading.value = true;

    try {
        const res = await fetch('/api/customers?per_page=100', {
            headers: { Accept: 'application/json' },
        });
        const data = await res.json();

        if (data.success) {
            customers.value = data.data;
        }
    } catch (error) {
        console.error('Failed to fetch customers', error);
        toast.error('Gagal mengambil data pelanggan');
    } finally {
        isLoading.value = false;
    }
};

onMounted(() => {
    fetchCustomers();
});

const filteredCustomers = computed(() => {
    if (!searchQuery.value) {
        return customers.value;
    }

    const query = searchQuery.value.toLowerCase();

    return customers.value.filter(
        (c) =>
            c.name.toLowerCase().includes(query) ||
            (c.email ?? '').toLowerCase().includes(query) ||
            c.phone.includes(query) ||
            (c.address ?? '').toLowerCase().includes(query),
    );
});

const openAddDialog = () => {
    form.value = { id: null, name: '', email: '', phone: '', address: '' };
    formErrors.value = { name: '', email: '', phone: '', address: '' };
    isAddEditOpen.value = true;
};

const openEditDialog = (customer: Customer) => {
    form.value = {
        ...customer,
        email: customer.email ?? '',
        address: customer.address ?? '',
    };
    formErrors.value = { name: '', email: '', phone: '', address: '' };
    isAddEditOpen.value = true;
};

const openDeleteDialog = (customer: Customer) => {
    selectedCustomer.value = customer;
    isDeleteOpen.value = true;
};

const handleSaveCustomer = async () => {
    // Basic validation
    let hasError = false;
    formErrors.value = { name: '', email: '', phone: '', address: '' };

    if (!form.value.name) {
        formErrors.value.name = 'Nama lengkap wajib diisi';
        hasError = true;
    }

    if (!form.value.email) {
        formErrors.value.email = 'Email wajib diisi';
        hasError = true;
    }

    if (!form.value.phone) {
        formErrors.value.phone = 'No. Telepon wajib diisi';
        hasError = true;
    }

    if (!form.value.address) {
        formErrors.value.address = 'Alamat wajib diisi';
        hasError = true;
    }

    if (hasError) {
        return;
    }

    const isEdit = form.value.id !== null;
    const url = isEdit ? `/api/customers/${form.value.id}` : '/api/customers';
    const method = isEdit ? 'PUT' : 'POST';

    try {
        const res = await fetch(url, {
            method,
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
            },
            body: JSON.stringify(form.value),
        });
        const result = await res.json();

        if (result.success) {
            toast.success(
                isEdit
                    ? 'Data pelanggan berhasil diperbarui!'
                    : 'Pelanggan baru berhasil ditambahkan!',
            );
            isAddEditOpen.value = false;
            fetchCustomers();
        } else {
            toast.error(result.message || 'Gagal menyimpan data');

            if (result.errors) {
                if (typeof result.errors === 'object') {
                    if (result.errors.name) {
                        formErrors.value.name = Array.isArray(
                            result.errors.name,
                        )
                            ? result.errors.name[0]
                            : result.errors.name;
                    }

                    if (result.errors.email) {
                        formErrors.value.email = Array.isArray(
                            result.errors.email,
                        )
                            ? result.errors.email[0]
                            : result.errors.email;
                    }

                    if (result.errors.phone) {
                        formErrors.value.phone = Array.isArray(
                            result.errors.phone,
                        )
                            ? result.errors.phone[0]
                            : result.errors.phone;
                    }

                    if (result.errors.address) {
                        formErrors.value.address = Array.isArray(
                            result.errors.address,
                        )
                            ? result.errors.address[0]
                            : result.errors.address;
                    }
                } else if (typeof result.errors === 'string') {
                    const errMsg = result.errors.toLowerCase();

                    if (errMsg.includes('email')) {
                        formErrors.value.email = result.errors;
                    } else if (errMsg.includes('phone')) {
                        formErrors.value.phone = result.errors;
                    } else if (errMsg.includes('name')) {
                        formErrors.value.name = result.errors;
                    } else if (errMsg.includes('address')) {
                        formErrors.value.address = result.errors;
                    }
                }
            }
        }
    } catch (error) {
        console.error('Error saving customer', error);
        toast.error('Terjadi kesalahan koneksi server');
    }
};

const handleDeleteCustomer = async () => {
    if (!selectedCustomer.value) {
        return;
    }

    try {
        const res = await fetch(`/api/customers/${selectedCustomer.value.id}`, {
            method: 'DELETE',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
            },
        });
        const result = await res.json();

        if (result.success) {
            toast.success('Pelanggan berhasil dihapus!');
            isDeleteOpen.value = false;
            fetchCustomers();
        } else {
            toast.error(result.message || 'Gagal menghapus pelanggan');
        }
    } catch (error) {
        console.error('Error deleting customer', error);
        toast.error('Terjadi kesalahan koneksi server');
    }
};

const handleOpenDrawer = async (customer: Customer) => {
    selectedCustomer.value = customer;
    isDrawerOpen.value = true;
    isDrawerLoading.value = true;
    currentCustomerPayments.value = [];
    currentCustomerVisits.value = [];

    try {
        // Fetch payment history
        const payRes = await fetch(`/api/customers/${customer.id}/payments`, {
            headers: { Accept: 'application/json' },
        });
        const payData = await payRes.json();

        if (payData.success) {
            currentCustomerPayments.value = payData.data;
        }

        // Fetch visit history
        const visitRes = await fetch(`/api/customers/${customer.id}/visits`, {
            headers: { Accept: 'application/json' },
        });
        const visitData = await visitRes.json();

        if (visitData.success) {
            currentCustomerVisits.value = visitData.data;
        }
    } catch (error) {
        console.error('Failed to load customer details', error);
    } finally {
        isDrawerLoading.value = false;
    }
};
</script>

<template>
    <Head title="Manajemen Pelanggan" />

    <div class="flex flex-col gap-6 p-6">
        <!-- Top bar & Search Actions -->
        <div
            class="flex flex-col items-stretch justify-between gap-4 sm:flex-row sm:items-center"
        >
            <div class="relative max-w-md flex-1">
                <Search
                    class="absolute top-2.5 left-3 h-4 w-4 text-muted-foreground"
                />
                <input
                    v-model="searchQuery"
                    type="text"
                    placeholder="Cari pelanggan berdasarkan nama, telepon, email..."
                    class="w-full rounded-xl border border-zinc-200 bg-white py-2 pr-4 pl-9 text-sm transition focus:border-[#a3e635] focus:outline-none dark:border-zinc-800 dark:bg-zinc-950"
                />
            </div>
            <Button
                @click="openAddDialog"
                class="flex items-center gap-2 rounded-xl bg-[#a3e635] font-semibold text-black transition hover:bg-[#8ecb2d]"
            >
                <Plus class="h-4 w-4" />
                Tambah Pelanggan
            </Button>
        </div>

        <!-- Table Container with custom Lime aesthetics -->
        <div
            class="overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900"
        >
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-sm">
                    <thead>
                        <tr
                            class="border-b border-zinc-200 bg-zinc-50 font-medium text-muted-foreground dark:border-zinc-800 dark:bg-zinc-950/40"
                        >
                            <th class="px-6 py-4">Nama Pelanggan</th>
                            <th class="px-6 py-4">Kontak</th>
                            <th class="px-6 py-4">Alamat</th>
                            <th v-if="isAdmin" class="px-6 py-4 text-right">
                                Aksi
                            </th>
                        </tr>
                    </thead>
                    <tbody
                        class="divide-y divide-zinc-200 dark:divide-zinc-800"
                    >
                        <tr v-if="isLoading">
                            <td
                                :colspan="isAdmin ? 4 : 3"
                                class="px-6 py-12 text-center text-muted-foreground"
                            >
                                <span
                                    class="inline-block animate-pulse text-[#a3e635]"
                                    >Memuat data pelanggan...</span
                                >
                            </td>
                        </tr>
                        <tr
                            v-else-if="filteredCustomers.length === 0"
                            class="text-zinc-500"
                        >
                            <td
                                :colspan="isAdmin ? 4 : 3"
                                class="px-6 py-12 text-center text-muted-foreground"
                            >
                                <div class="flex flex-col items-center gap-2">
                                    <Users class="h-8 w-8 opacity-30" />
                                    <p>Tidak ada pelanggan terdaftar.</p>
                                </div>
                            </td>
                        </tr>
                        <tr
                            v-else
                            v-for="customer in filteredCustomers"
                            :key="customer.id"
                            class="group cursor-pointer transition hover:bg-zinc-50/50 dark:hover:bg-zinc-950/20"
                            @click="handleOpenDrawer(customer)"
                        >
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <div
                                        class="flex h-9 w-9 items-center justify-center rounded-full border border-[#a3e635]/20 bg-[#a3e635]/10 text-xs font-bold text-[#a3e635]"
                                    >
                                        {{
                                            customer.name
                                                .substring(0, 2)
                                                .toUpperCase()
                                        }}
                                    </div>
                                    <span
                                        class="font-medium text-zinc-900 transition group-hover:text-[#a3e635] dark:text-zinc-100"
                                    >
                                        {{ customer.name }}
                                    </span>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex flex-col gap-0.5">
                                    <span
                                        class="flex items-center gap-1 text-xs text-muted-foreground"
                                    >
                                        <Mail class="h-3 w-3" />
                                        {{ customer.email }}
                                    </span>
                                    <span
                                        class="flex items-center gap-1 text-xs text-muted-foreground"
                                    >
                                        <Phone class="h-3 w-3" />
                                        {{ customer.phone }}
                                    </span>
                                </div>
                            </td>
                            <td
                                class="max-w-xs truncate px-6 py-4 text-muted-foreground"
                            >
                                <span class="flex items-center gap-1 text-xs">
                                    <MapPin class="h-3.5 w-3.5 text-zinc-400" />
                                    {{ customer.address }}
                                </span>
                            </td>
                            <td
                                v-if="isAdmin"
                                class="px-6 py-4 text-right"
                                @click.stop
                            >
                                <div
                                    class="flex items-center justify-end gap-2"
                                >
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        class="rounded-lg transition hover:bg-[#a3e635]/10 hover:text-[#a3e635]"
                                        @click="openEditDialog(customer)"
                                    >
                                        <Edit2 class="h-4 w-4" />
                                    </Button>
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        class="rounded-lg transition hover:bg-red-500/10 hover:text-red-500"
                                        @click="openDeleteDialog(customer)"
                                    >
                                        <Trash2 class="h-4 w-4" />
                                    </Button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Add/Edit Customer Dialog -->
        <Dialog v-model:open="isAddEditOpen">
            <DialogContent
                class="rounded-2xl border border-zinc-200 bg-white sm:max-w-md dark:border-zinc-800 dark:bg-zinc-950"
            >
                <DialogHeader>
                    <DialogTitle>{{
                        form.id
                            ? 'Perbarui Data Pelanggan'
                            : 'Pendaftaran Pelanggan Baru'
                    }}</DialogTitle>
                </DialogHeader>
                <div class="space-y-4 py-2">
                    <div class="space-y-1">
                        <Label for="name" class="text-sm">Nama Lengkap</Label>
                        <Input
                            id="name"
                            v-model="form.name"
                            placeholder="Nama Pelanggan"
                            class="rounded-xl border-zinc-200 focus-visible:ring-[#a3e635] dark:border-zinc-800"
                        />
                        <span
                            v-if="formErrors.name"
                            class="text-xs text-red-500"
                            >{{ formErrors.name }}</span
                        >
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div class="space-y-1">
                            <Label for="email" class="text-sm"
                                >Alamat Email</Label
                            >
                            <Input
                                id="email"
                                v-model="form.email"
                                type="email"
                                placeholder="email@domain.com"
                                class="rounded-xl border-zinc-200 focus-visible:ring-[#a3e635] dark:border-zinc-800"
                            />
                            <span
                                v-if="formErrors.email"
                                class="text-xs text-red-500"
                                >{{ formErrors.email }}</span
                            >
                        </div>
                        <div class="space-y-1">
                            <Label for="phone" class="text-sm"
                                >No. Telepon (WhatsApp)</Label
                            >
                            <Input
                                id="phone"
                                v-model="form.phone"
                                placeholder="08xxxxxxxxxx"
                                class="rounded-xl border-zinc-200 focus-visible:ring-[#a3e635] dark:border-zinc-800"
                            />
                            <span
                                v-if="formErrors.phone"
                                class="text-xs text-red-500"
                                >{{ formErrors.phone }}</span
                            >
                        </div>
                    </div>

                    <div class="space-y-1">
                        <Label for="address" class="text-sm"
                            >Alamat Lengkap</Label
                        >
                        <Input
                            id="address"
                            v-model="form.address"
                            placeholder="Alamat rumah..."
                            class="rounded-xl border-zinc-200 focus-visible:ring-[#a3e635] dark:border-zinc-800"
                        />
                        <span
                            v-if="formErrors.address"
                            class="text-xs text-red-500"
                            >{{ formErrors.address }}</span
                        >
                    </div>
                </div>
                <DialogFooter class="mt-4 gap-2 sm:gap-0">
                    <Button
                        variant="outline"
                        @click="isAddEditOpen = false"
                        class="rounded-xl border-zinc-200 dark:border-zinc-800"
                        >Batal</Button
                    >
                    <Button
                        @click="handleSaveCustomer"
                        class="rounded-xl bg-[#a3e635] font-semibold text-black hover:bg-[#8ecb2d]"
                        >Simpan Data</Button
                    >
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <!-- Delete Confirmation Dialog -->
        <Dialog v-model:open="isDeleteOpen">
            <DialogContent
                class="rounded-2xl border border-zinc-200 bg-white sm:max-w-md dark:border-zinc-800 dark:bg-zinc-950"
            >
                <DialogHeader
                    class="flex flex-col items-center gap-3 text-center"
                >
                    <div class="rounded-full bg-red-500/10 p-3 text-red-500">
                        <ShieldAlert class="h-8 w-8" />
                    </div>
                    <DialogTitle class="text-lg font-bold"
                        >Hapus Pelanggan?</DialogTitle
                    >
                    <p class="text-sm text-muted-foreground">
                        Apakah Anda yakin ingin menghapus pelanggan
                        <span
                            class="font-bold text-zinc-900 dark:text-zinc-100"
                            >{{ selectedCustomer?.name }}</span
                        >? Aksi ini akan menghapus riwayat keanggotaan dan tidak
                        dapat dibatalkan.
                    </p>
                </DialogHeader>
                <DialogFooter class="mt-4 flex flex-row justify-center gap-3">
                    <Button
                        variant="outline"
                        @click="isDeleteOpen = false"
                        class="flex-1 rounded-xl border-zinc-200 dark:border-zinc-800"
                        >Batal</Button
                    >
                    <Button
                        variant="destructive"
                        @click="handleDeleteCustomer"
                        class="flex-1 rounded-xl bg-red-600 hover:bg-red-700"
                        >Ya, Hapus</Button
                    >
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <!-- Drawer Detail Drawer (Sheet) -->
        <Sheet v-model:open="isDrawerOpen">
            <SheetContent
                class="flex h-full flex-col gap-6 overflow-y-auto border-l border-zinc-200 bg-white p-6 sm:max-w-lg dark:border-zinc-800 dark:bg-zinc-950"
            >
                <SheetHeader
                    class="border-b border-zinc-100 pb-4 dark:border-zinc-800"
                >
                    <div class="flex items-center gap-4">
                        <div
                            class="flex h-12 w-12 items-center justify-center rounded-full border border-[#a3e635]/30 bg-[#a3e635]/15 text-lg font-extrabold text-[#a3e635]"
                        >
                            {{
                                selectedCustomer?.name
                                    .substring(0, 2)
                                    .toUpperCase()
                            }}
                        </div>
                        <div>
                            <SheetTitle class="text-xl font-bold">{{
                                selectedCustomer?.name
                            }}</SheetTitle>
                            <span class="text-xs text-muted-foreground"
                                >ID Member: GYM-{{ selectedCustomer?.id }}</span
                            >
                        </div>
                    </div>
                </SheetHeader>

                <!-- Profile Info Block -->
                <div
                    class="space-y-3 rounded-xl border border-zinc-100 bg-zinc-50 p-4 text-sm dark:border-zinc-800 dark:bg-zinc-950/40"
                >
                    <h4
                        class="text-xs font-semibold tracking-wider text-zinc-900 uppercase dark:text-zinc-100"
                    >
                        Informasi Kontak
                    </h4>
                    <div class="mt-2 space-y-2 text-muted-foreground">
                        <div class="flex items-center gap-2">
                            <Mail class="h-4 w-4 text-zinc-400" />
                            <span>{{ selectedCustomer?.email }}</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <Phone class="h-4 w-4 text-zinc-400" />
                            <span>{{ selectedCustomer?.phone }}</span>
                        </div>
                        <div class="flex items-start gap-2">
                            <MapPin class="mt-0.5 h-4 w-4 text-zinc-400" />
                            <span>{{ selectedCustomer?.address }}</span>
                        </div>
                    </div>
                </div>

                <!-- Visits and Payments Tab panels -->
                <div class="flex flex-1 flex-col gap-4">
                    <!-- Visits Log -->
                    <div class="flex flex-col gap-3">
                        <div class="flex items-center gap-2">
                            <Calendar class="h-4 w-4 text-[#a3e635]" />
                            <h4 class="text-sm font-semibold">
                                Riwayat Kunjungan (Terbaru)
                            </h4>
                        </div>
                        <div v-if="isDrawerLoading" class="space-y-2">
                            <div
                                v-for="i in 2"
                                :key="i"
                                class="h-10 animate-pulse rounded-xl bg-zinc-100 dark:bg-zinc-800"
                            ></div>
                        </div>
                        <div
                            v-else-if="currentCustomerVisits.length === 0"
                            class="rounded-xl bg-zinc-50 p-4 text-center text-xs text-muted-foreground dark:bg-zinc-950/20"
                        >
                            Belum ada riwayat kunjungan.
                        </div>
                        <div
                            v-else
                            class="max-h-[160px] space-y-2 overflow-y-auto pr-1"
                        >
                            <div
                                v-for="visit in currentCustomerVisits"
                                :key="visit.id"
                                class="flex items-center justify-between rounded-lg border border-zinc-100 bg-zinc-50/50 p-3 text-xs dark:border-zinc-800 dark:bg-zinc-950/20"
                            >
                                <span class="text-muted-foreground">{{
                                    formatDate(visit.check_in_time)
                                }}</span>
                                <span
                                    class="font-medium text-zinc-700 dark:text-zinc-300"
                                >
                                    {{
                                        visit.membership?.product?.name ||
                                        'Harian / Visit'
                                    }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Payments Log -->
                    <div
                        class="flex flex-col gap-3 border-t border-zinc-100 pt-4 dark:border-zinc-800"
                    >
                        <div class="flex items-center gap-2">
                            <DollarSign class="h-4 w-4 text-[#a3e635]" />
                            <h4 class="text-sm font-semibold">
                                Riwayat Pembayaran
                            </h4>
                        </div>
                        <div v-if="isDrawerLoading" class="space-y-2">
                            <div
                                v-for="i in 2"
                                :key="i"
                                class="h-12 animate-pulse rounded-xl bg-zinc-100 dark:bg-zinc-800"
                            ></div>
                        </div>
                        <div
                            v-else-if="currentCustomerPayments.length === 0"
                            class="rounded-xl bg-zinc-50 p-4 text-center text-xs text-muted-foreground dark:bg-zinc-950/20"
                        >
                            Belum ada riwayat transaksi.
                        </div>
                        <div
                            v-else
                            class="max-h-[200px] space-y-2 overflow-y-auto pr-1"
                        >
                            <div
                                v-for="payment in currentCustomerPayments"
                                :key="payment.id"
                                class="flex items-center justify-between rounded-lg border border-zinc-100 bg-zinc-50/50 p-3 text-xs dark:border-zinc-800 dark:bg-zinc-950/20"
                            >
                                <div class="flex flex-col gap-0.5">
                                    <span
                                        class="font-medium text-zinc-900 dark:text-zinc-200"
                                        >{{ payment.invoice_number }}</span
                                    >
                                    <span
                                        class="text-[10px] text-muted-foreground"
                                        >{{ formatDate(payment.paid_at) }} - via
                                        {{
                                            payment.payment_method.toUpperCase()
                                        }}</span
                                    >
                                </div>
                                <div class="flex flex-col items-end gap-1">
                                    <span
                                        class="font-bold text-zinc-900 dark:text-zinc-100"
                                        >{{
                                            formatRupiah(payment.total_amount)
                                        }}</span
                                    >
                                    <span
                                        class="rounded px-1.5 py-0.5 text-[9px] font-semibold"
                                        :class="
                                            payment.status === 'paid'
                                                ? 'border border-green-500/10 bg-green-500/10 text-green-500'
                                                : 'border border-red-500/10 bg-red-500/10 text-red-500'
                                        "
                                    >
                                        {{ payment.status.toUpperCase() }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </SheetContent>
        </Sheet>
    </div>
</template>
