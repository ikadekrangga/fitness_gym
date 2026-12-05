<script setup lang="ts">
import { Head, usePage, router } from '@inertiajs/vue3';
import {
    Dumbbell,
    Search,
    Plus,
    Edit2,
    Trash2,
    AlertCircle,
    Folder,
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
import { getCsrfToken } from '@/lib/utils';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Paket & Produk',
                href: '/products',
            },
        ],
    },
});

interface Product {
    id: number;
    category_id: number;
    name: string;
    type: string; // 'membership' or 'item'
    price: number;
    stock: number | null;
    duration: number | null;
    is_active: boolean;
    category?: {
        id: number;
        name: string;
    };
}

interface Category {
    id: number;
    name: string;
    description: string;
}

const products = ref<Product[]>([]);
const categories = ref<Category[]>([]);
const isLoading = ref(true);
const searchQuery = ref('');

// Dialog states
const isAddEditOpen = ref(false);
const isDeleteOpen = ref(false);
const selectedProduct = ref<Product | null>(null);

// Form Fields
const form = ref({
    id: null as number | null,
    category_id: '' as string | number,
    name: '',
    type: 'Membership', // default
    price: 0,
    // undefined = not tracked (membership/insidentil); sent to the API as null.
    stock: undefined as number | undefined,
    duration: 30 as number | undefined,
    is_active: true,
});

const formErrors = ref({
    category_id: '',
    name: '',
    type: '',
    price: '',
    stock: '',
    duration: '',
});

const formatRupiah = (value: number) => {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
    }).format(value);
};

const fetchData = async () => {
    isLoading.value = true;

    try {
        // Fetch products list
        const prodRes = await fetch('/api/products?per_page=100', {
            headers: { Accept: 'application/json' },
        });
        const prodData = await prodRes.json();

        if (prodData.success) {
            products.value = prodData.data;
        }

        // Fetch categories list
        const catRes = await fetch('/api/product-categories', {
            headers: { Accept: 'application/json' },
        });
        const catData = await catRes.json();

        if (catData.success) {
            categories.value = catData.data;
        }
    } catch (error) {
        console.error('Failed to fetch product data', error);
        toast.error(
            'Gagal mengambil data produk/kategori. Pastikan Anda masuk sebagai Admin.',
        );
    } finally {
        isLoading.value = false;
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

const filteredProducts = computed(() => {
    if (!searchQuery.value) {
        return products.value;
    }

    const query = searchQuery.value.toLowerCase();

    return products.value.filter(
        (p) =>
            p.name.toLowerCase().includes(query) ||
            p.type.toLowerCase().includes(query) ||
            p.category?.name?.toLowerCase().includes(query),
    );
});

const openAddDialog = () => {
    form.value = {
        id: null,
        category_id: categories.value.length > 0 ? categories.value[0].id : '',
        name: '',
        type: 'Membership',
        price: 0,
        stock: undefined, // memberships do not track stock
        duration: 30,
        is_active: true,
    };
    formErrors.value = {
        category_id: '',
        name: '',
        type: '',
        price: '',
        stock: '',
        duration: '',
    };
    isAddEditOpen.value = true;
};

const openEditDialog = (product: Product) => {
    form.value = {
        id: product.id,
        category_id: product.category_id,
        name: product.name,
        type: product.type,
        price: product.price,
        stock: product.stock ?? undefined,
        duration: product.duration ?? undefined,
        is_active: product.is_active,
    };
    formErrors.value = {
        category_id: '',
        name: '',
        type: '',
        price: '',
        stock: '',
        duration: '',
    };
    isAddEditOpen.value = true;
};

const openDeleteDialog = (product: Product) => {
    selectedProduct.value = product;
    isDeleteOpen.value = true;
};

// Switch stock values when type changes
const handleTypeChange = () => {
    const typeLower = form.value.type.toLowerCase();

    // Memberships and services (Insidentil) do not track stock.
    if (typeLower === 'membership' || typeLower === 'insidentil') {
        form.value.stock = undefined;
    } else if (form.value.stock === undefined) {
        form.value.stock = 10; // default item stock
    }

    form.value.duration =
        typeLower === 'membership' ? form.value.duration || 30 : undefined;
};

const handleSaveProduct = async () => {
    let hasError = false;
    formErrors.value = {
        category_id: '',
        name: '',
        type: '',
        price: '',
        stock: '',
        duration: '',
    };

    if (!form.value.category_id) {
        formErrors.value.category_id = 'Kategori wajib dipilih';
        hasError = true;
    }

    if (!form.value.name) {
        formErrors.value.name = 'Nama produk wajib diisi';
        hasError = true;
    }

    if (form.value.price <= 0) {
        formErrors.value.price = 'Harga harus lebih besar dari 0';
        hasError = true;
    }

    if (form.value.stock !== undefined && form.value.stock < 0) {
        formErrors.value.stock = 'Stok tidak boleh negatif';
        hasError = true;
    }

    if (
        form.value.type === 'Membership' &&
        (!form.value.duration || form.value.duration < 1)
    ) {
        formErrors.value.duration =
            'Durasi (hari) wajib diisi untuk Membership';
        hasError = true;
    }

    if (hasError) {
        return;
    }

    const isEdit = form.value.id !== null;
    const url = isEdit ? `/api/products/${form.value.id}` : '/api/products';
    const method = isEdit ? 'PUT' : 'POST';

    try {
        const res = await fetch(url, {
            method,
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
            },
            body: JSON.stringify({
                ...form.value,
                stock: form.value.stock ?? null,
                duration: form.value.duration ?? null,
            }),
        });
        const result = await res.json();

        if (result.success) {
            toast.success(
                isEdit
                    ? 'Produk berhasil diperbarui!'
                    : 'Produk baru berhasil ditambahkan!',
            );
            isAddEditOpen.value = false;
            fetchData();
        } else {
            toast.error(result.message || 'Gagal menyimpan data');

            if (result.errors) {
                if (typeof result.errors === 'object') {
                    if (result.errors.duration) {
                        formErrors.value.duration = Array.isArray(
                            result.errors.duration,
                        )
                            ? result.errors.duration[0]
                            : result.errors.duration;
                    }

                    if (result.errors.name) {
                        formErrors.value.name = Array.isArray(
                            result.errors.name,
                        )
                            ? result.errors.name[0]
                            : result.errors.name;
                    }

                    if (result.errors.price) {
                        formErrors.value.price = Array.isArray(
                            result.errors.price,
                        )
                            ? result.errors.price[0]
                            : result.errors.price;
                    }

                    if (result.errors.stock) {
                        formErrors.value.stock = Array.isArray(
                            result.errors.stock,
                        )
                            ? result.errors.stock[0]
                            : result.errors.stock;
                    }
                } else if (typeof result.errors === 'string') {
                    if (result.errors.toLowerCase().includes('name')) {
                        formErrors.value.name = result.errors;
                    }
                }
            } else if (
                result.message &&
                (result.message.includes('unique') ||
                    result.message.includes('exists'))
            ) {
                formErrors.value.name = 'Nama produk/paket sudah ada di sistem';
            }
        }
    } catch (error) {
        console.error('Error saving product', error);
        toast.error('Terjadi kesalahan koneksi server');
    }
};

const handleDeleteProduct = async () => {
    if (!selectedProduct.value) {
        return;
    }

    try {
        const res = await fetch(`/api/products/${selectedProduct.value.id}`, {
            method: 'DELETE',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
            },
        });
        const result = await res.json();

        if (result.success) {
            toast.success(
                'Status keaktifan produk berhasil diubah menjadi Non-aktif!',
            );
            isDeleteOpen.value = false;
            fetchData();
        } else {
            toast.error(result.message || 'Gagal menonaktifkan produk');
        }
    } catch (error) {
        console.error('Error deleting product', error);
        toast.error('Terjadi kesalahan koneksi server');
    }
};
</script>

<template>
    <Head title="Paket & Produk Gym" />

    <div class="flex flex-col gap-6 p-6">
        <!-- Top search and action bar -->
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
                    placeholder="Cari paket membership atau produk..."
                    class="w-full rounded-xl border border-zinc-200 bg-white py-2 pr-4 pl-9 text-sm transition focus:border-[#a3e635] focus:outline-none dark:border-zinc-800 dark:bg-zinc-950"
                />
            </div>
            <Button
                @click="openAddDialog"
                class="flex items-center gap-2 rounded-xl bg-[#a3e635] font-semibold text-black transition hover:bg-[#8ecb2d]"
            >
                <Plus class="h-4 w-4" />
                Tambah Produk / Paket
            </Button>
        </div>

        <!-- Products Grid Layout -->
        <div v-if="isLoading" class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            <div
                v-for="i in 3"
                :key="i"
                class="h-48 animate-pulse rounded-xl border border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-900"
            ></div>
        </div>

        <div
            v-else-if="filteredProducts.length === 0"
            class="flex flex-col items-center justify-center gap-3 py-20 text-center text-muted-foreground"
        >
            <Dumbbell class="h-12 w-12 text-[#a3e635] opacity-30" />
            <div>
                <h3 class="text-lg font-semibold">Tidak Ada Produk</h3>
                <p class="mt-0.5 text-sm">
                    Mulai tambahkan paket membership baru atau merchandise gym.
                </p>
            </div>
        </div>

        <!-- Dynamic Product Cards Grid -->
        <div v-else class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            <div
                v-for="product in filteredProducts"
                :key="product.id"
                class="group relative flex flex-col justify-between rounded-xl border bg-white p-6 shadow-sm transition hover:scale-[1.01] hover:shadow-md dark:bg-zinc-900"
                :class="
                    product.is_active
                        ? 'border-zinc-200 hover:border-[#a3e635]/40 dark:border-zinc-800'
                        : 'border-red-200/55 opacity-75 dark:border-red-950/40'
                "
            >
                <div>
                    <!-- Badge Header -->
                    <div class="flex items-center justify-between gap-2">
                        <span
                            class="rounded-full px-2.5 py-0.5 text-[10px] font-bold tracking-wider uppercase"
                            :class="
                                product.type.toLowerCase() === 'membership' ||
                                product.type.toLowerCase() === 'insidentil'
                                    ? 'border border-[#a3e635]/25 bg-[#a3e635]/15 text-[#a3e635]'
                                    : 'border border-blue-500/20 bg-blue-500/10 text-blue-400'
                            "
                        >
                            {{
                                product.type.toLowerCase() === 'membership' ||
                                product.type.toLowerCase() === 'insidentil'
                                    ? product.type
                                    : 'Retail Item (' + product.type + ')'
                            }}
                        </span>

                        <div class="flex items-center gap-1.5">
                            <span
                                class="h-2 w-2 rounded-full"
                                :class="
                                    product.is_active
                                        ? 'bg-green-500'
                                        : 'bg-red-500'
                                "
                            ></span>
                            <span
                                class="text-xs font-medium text-muted-foreground"
                            >
                                {{ product.is_active ? 'Aktif' : 'Non-aktif' }}
                            </span>
                        </div>
                    </div>

                    <!-- Title and Category -->
                    <h3
                        class="mt-4 text-lg font-bold text-zinc-900 transition group-hover:text-[#a3e635] dark:text-zinc-100"
                    >
                        {{ product.name }}
                    </h3>
                    <p
                        class="mt-1 flex items-center gap-1 text-xs text-muted-foreground"
                    >
                        <Folder class="h-3.5 w-3.5 text-zinc-400" />
                        {{ product.category?.name || 'Uncategorized' }}
                    </p>

                    <!-- Details description -->
                    <div
                        class="mt-6 flex items-baseline justify-between border-t border-zinc-100 pt-4 dark:border-zinc-800"
                    >
                        <div class="flex flex-col">
                            <span class="text-xs text-muted-foreground"
                                >Harga</span
                            >
                            <span
                                class="text-xl font-extrabold text-zinc-900 dark:text-zinc-50"
                                >{{ formatRupiah(product.price) }}</span
                            >
                        </div>
                        <div class="flex flex-col items-end">
                            <span class="text-xs text-muted-foreground"
                                >Stok</span
                            >
                            <span class="text-sm font-semibold">
                                {{
                                    product.type.toLowerCase() ===
                                        'membership' ||
                                    product.type.toLowerCase() === 'insidentil'
                                        ? '∞'
                                        : product.stock + ' Unit'
                                }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Hover actions overlay / Bottom actions -->
                <div class="mt-6 flex items-center justify-end gap-2">
                    <Button
                        variant="outline"
                        size="sm"
                        class="flex items-center gap-1 rounded-lg border-zinc-200 text-xs transition hover:text-[#a3e635] dark:border-zinc-800"
                        @click="openEditDialog(product)"
                    >
                        <Edit2 class="h-3 w-3" />
                        Edit
                    </Button>
                    <Button
                        v-if="product.is_active"
                        variant="outline"
                        size="sm"
                        class="flex items-center gap-1 rounded-lg border-red-200 text-xs text-red-500 transition hover:bg-red-500/10 hover:text-red-500 dark:border-red-950"
                        @click="openDeleteDialog(product)"
                    >
                        <Trash2 class="h-3 w-3" />
                        Non-aktifkan
                    </Button>
                </div>
            </div>
        </div>

        <!-- Add/Edit Product Modal Dialog -->
        <Dialog v-model:open="isAddEditOpen">
            <DialogContent
                class="rounded-2xl border border-zinc-200 bg-white sm:max-w-md dark:border-zinc-800 dark:bg-zinc-950"
            >
                <DialogHeader>
                    <DialogTitle>{{
                        form.id
                            ? 'Perbarui Produk/Paket'
                            : 'Tambah Produk/Paket Baru'
                    }}</DialogTitle>
                </DialogHeader>

                <div class="space-y-4 py-2">
                    <!-- Name input -->
                    <div class="space-y-1">
                        <Label for="name" class="text-sm"
                            >Nama Produk / Paket Gym</Label
                        >
                        <Input
                            id="name"
                            v-model="form.name"
                            placeholder="Contoh: Member Bulanan Pro, Air Mineral 600ml"
                            class="rounded-xl border-zinc-200 focus-visible:ring-[#a3e635] dark:border-zinc-800"
                        />
                        <span
                            v-if="formErrors.name"
                            class="text-xs text-red-500"
                            >{{ formErrors.name }}</span
                        >
                    </div>

                    <!-- Grid Category & Type -->
                    <div class="grid grid-cols-2 gap-4">
                        <div class="space-y-1">
                            <Label for="category_id" class="text-sm"
                                >Kategori</Label
                            >
                            <select
                                id="category_id"
                                v-model="form.category_id"
                                class="h-10 w-full rounded-xl border border-zinc-200 bg-zinc-50 px-3 text-sm transition focus:border-[#a3e635] focus:outline-none dark:border-zinc-800 dark:bg-zinc-950"
                            >
                                <option
                                    v-for="cat in categories"
                                    :key="cat.id"
                                    :value="cat.id"
                                >
                                    {{ cat.name }}
                                </option>
                            </select>
                            <span
                                v-if="formErrors.category_id"
                                class="text-xs text-red-500"
                                >{{ formErrors.category_id }}</span
                            >
                        </div>

                        <div class="space-y-1">
                            <Label for="type" class="text-sm"
                                >Tipe Produk</Label
                            >
                            <select
                                id="type"
                                v-model="form.type"
                                @change="handleTypeChange"
                                class="h-10 w-full rounded-xl border border-zinc-200 bg-zinc-50 px-3 text-sm transition focus:border-[#a3e635] focus:outline-none dark:border-zinc-800 dark:bg-zinc-950"
                            >
                                <option value="Membership">
                                    Keanggotaan (Membership)
                                </option>
                                <option value="Insidentil">
                                    Insidentil (Harian)
                                </option>
                                <option value="Suplemen">Suplemen</option>
                                <option value="Drink">Minuman</option>
                            </select>
                            <span
                                v-if="formErrors.type"
                                class="text-xs text-red-500"
                                >{{ formErrors.type }}</span
                            >
                        </div>
                    </div>

                    <!-- Grid Price & Stock -->
                    <div class="grid grid-cols-2 gap-4">
                        <div class="space-y-1">
                            <Label for="price" class="text-sm"
                                >Harga (Rupiah)</Label
                            >
                            <Input
                                id="price"
                                v-model.number="form.price"
                                type="number"
                                placeholder="Rp 0"
                                class="rounded-xl border-zinc-200 focus-visible:ring-[#a3e635] dark:border-zinc-800"
                            />
                            <span
                                v-if="formErrors.price"
                                class="text-xs text-red-500"
                                >{{ formErrors.price }}</span
                            >
                        </div>

                        <div class="space-y-1">
                            <Label for="stock" class="text-sm"
                                >Stok Ketersediaan</Label
                            >
                            <Input
                                id="stock"
                                v-model.number="form.stock"
                                type="number"
                                :disabled="
                                    form.type.toLowerCase() === 'membership' ||
                                    form.type.toLowerCase() === 'insidentil'
                                "
                                placeholder="Jumlah stok"
                                class="rounded-xl border-zinc-200 focus-visible:ring-[#a3e635] dark:border-zinc-800"
                            />
                            <span
                                v-if="formErrors.stock"
                                class="text-xs text-red-500"
                                >{{ formErrors.stock }}</span
                            >
                        </div>
                    </div>

                    <!-- Duration (membership packages only) -->
                    <div v-if="form.type === 'Membership'" class="space-y-1">
                        <Label for="duration" class="text-sm"
                            >Durasi Masa Aktif (hari)</Label
                        >
                        <Input
                            id="duration"
                            v-model.number="form.duration"
                            type="number"
                            min="1"
                            placeholder="Contoh: 30"
                            class="rounded-xl border-zinc-200 focus-visible:ring-[#a3e635] dark:border-zinc-800"
                        />
                        <span
                            v-if="formErrors.duration"
                            class="text-xs text-red-500"
                            >{{ formErrors.duration }}</span
                        >
                    </div>

                    <!-- Active status toggle (on edit) -->
                    <div class="flex items-center gap-2 py-2">
                        <input
                            id="is_active"
                            v-model="form.is_active"
                            type="checkbox"
                            class="h-4.5 w-4.5 rounded border-zinc-300 accent-[#a3e635] focus:ring-[#a3e635] dark:border-zinc-700"
                        />
                        <Label
                            for="is_active"
                            class="cursor-pointer text-sm select-none"
                            >Produk Aktif (Bisa dijual/digunakan)</Label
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
                        @click="handleSaveProduct"
                        class="rounded-xl bg-[#a3e635] font-semibold text-black hover:bg-[#8ecb2d]"
                        >Simpan Produk</Button
                    >
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <!-- Disable Confirmation Dialog -->
        <Dialog v-model:open="isDeleteOpen">
            <DialogContent
                class="rounded-2xl border border-zinc-200 bg-white sm:max-w-md dark:border-zinc-800 dark:bg-zinc-950"
            >
                <DialogHeader
                    class="flex flex-col items-center gap-3 text-center"
                >
                    <div class="rounded-full bg-red-500/10 p-3 text-red-500">
                        <AlertCircle class="h-8 w-8" />
                    </div>
                    <DialogTitle class="text-lg font-bold"
                        >Non-aktifkan Produk?</DialogTitle
                    >
                    <p class="text-sm text-muted-foreground">
                        Apakah Anda yakin ingin menonaktifkan paket
                        <span
                            class="font-bold text-zinc-900 dark:text-zinc-100"
                            >{{ selectedProduct?.name }}</span
                        >? Produk non-aktif tidak akan muncul di panel
                        absensi/kasir resepsionis.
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
                        @click="handleDeleteProduct"
                        class="flex-1 rounded-xl bg-red-600 hover:bg-red-700"
                        >Ya, Non-aktifkan</Button
                    >
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
