<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import {
    CalendarDays,
    FolderCog,
    Package,
    Pencil,
    Plus,
    Trash2,
} from 'lucide-vue-next';
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import AdminTopbar from '@/components/admin/AdminTopbar.vue';
import VoucherManager from '@/components/admin/VoucherManager.vue';
import NrAvatar from '@/components/nr/NrAvatar.vue';
import NrBadge from '@/components/nr/NrBadge.vue';
import NrButton from '@/components/nr/NrButton.vue';
import NrConfirm from '@/components/nr/NrConfirm.vue';
import NrEmpty from '@/components/nr/NrEmpty.vue';
import NrField from '@/components/nr/NrField.vue';
import NrModal from '@/components/nr/NrModal.vue';
import NrPagination from '@/components/nr/NrPagination.vue';
import NrSegmented from '@/components/nr/NrSegmented.vue';
import NrSelect from '@/components/nr/NrSelect.vue';
import { ApiError, useApi } from '@/composables/useApi';
import { productTypeLabel, rupiah } from '@/lib/format';
import type { User } from '@/types';
import type { Category, Product, ProductType } from '@/types/models';

type Tab = 'all' | ProductType;
const PER_PAGE = 8;
const LOW_STOCK = 5;

const api = useApi();
const isAdmin = computed(
    () => (usePage().props.auth.user as User).role === 'admin',
);
const products = ref<Product[]>([]);
const categories = ref<Category[]>([]);
const tab = ref<Tab>('all');
const search = ref('');
const page = ref(1);
const loading = ref(true);

const count = (type: ProductType) =>
    products.value.filter((p) => p.type === type).length;
const tabs = computed(() => [
    { value: 'all' as Tab, label: 'Semua', count: products.value.length },
    ...(['Membership', 'Suplemen', 'Drink', 'Insidentil'] as ProductType[]).map(
        (type) => ({
            value: type as Tab,
            label: productTypeLabel[type],
            count: count(type),
        }),
    ),
]);

const filtered = computed(() =>
    products.value.filter(
        (p) =>
            (tab.value === 'all' || p.type === tab.value) &&
            p.name.toLowerCase().includes(search.value.toLowerCase()),
    ),
);
const visible = computed(() =>
    filtered.value.slice((page.value - 1) * PER_PAGE, page.value * PER_PAGE),
);
watch([tab, search], () => (page.value = 1));

const status = (p: Product) => {
    if (!p.is_active) {
        return { tone: 'neutral' as const, label: 'Nonaktif' };
    }

    if (p.stock === null) {
        return {
            tone: 'success' as const,
            label: p.type === 'Membership' ? 'Aktif' : 'Tersedia',
        };
    }

    if (p.stock === 0) {
        return { tone: 'danger' as const, label: 'Habis' };
    }

    return p.stock <= LOW_STOCK
        ? { tone: 'warning' as const, label: 'Stok menipis' }
        : { tone: 'success' as const, label: 'Tersedia' };
};

const load = async () => {
    loading.value = true;

    try {
        const [p, c] = await Promise.all([
            api.get<Product[]>('products', { per_page: 100 }),
            api.get<Category[]>('product-categories'),
        ]);
        products.value = p.data;
        categories.value = c.data;
    } catch (error) {
        api.notifyError(error);
    } finally {
        loading.value = false;
    }
};

/* ---- Tambah / Edit ---- */
const formOpen = ref(false);
const saving = ref(false);
const editing = ref<Product | null>(null);
const form = reactive({
    name: '',
    category_id: null as number | null,
    type: 'Suplemen' as ProductType,
    price: 0 as number,
    stock: 0 as number | null,
    duration: null as number | null,
    is_active: true,
});
const errors = ref<Record<string, string | undefined>>({});
const tracksStock = computed(
    () => form.type === 'Suplemen' || form.type === 'Drink',
);

watch(
    () => form.type,
    (type) => {
        if (type === 'Membership') {
            form.stock = null;
            form.duration ??= 30;
        } else {
            form.duration = null;
            form.stock = tracksStock.value ? (form.stock ?? 0) : null;
        }
    },
);

const openForm = (product: Product | null = null) => {
    editing.value = product;
    Object.assign(form, {
        name: product?.name ?? '',
        category_id: product?.category_id ?? categories.value[0]?.id ?? null,
        type: product?.type ?? 'Suplemen',
        price: product?.price ?? 0,
        stock: product ? product.stock : 0,
        duration: product?.duration ?? null,
        is_active: product?.is_active ?? true,
    });
    errors.value = {};
    formOpen.value = true;
};

const save = async () => {
    saving.value = true;
    errors.value = {};

    try {
        const result = editing.value
            ? await api.put(`products/${editing.value.id}`, form)
            : await api.post('products', form);
        formOpen.value = false;
        toast(result.message);
        await load();
    } catch (error) {
        if (error instanceof ApiError && error.errors) {
            errors.value = Object.fromEntries(
                Object.keys(error.errors).map((key) => [key, error.field(key)]),
            );
        } else {
            api.notifyError(error);
        }
    } finally {
        saving.value = false;
    }
};

/* ---- Hapus ---- */
const deleting = ref<Product | null>(null);
const deleteOpen = ref(false);
const removing = ref(false);
const remove = async () => {
    removing.value = true;

    try {
        const result = await api.del(`products/${deleting.value!.id}`);
        deleteOpen.value = false;
        toast(result.message);
        await load();
    } catch (error) {
        api.notifyError(error);
    } finally {
        removing.value = false;
    }
};

/* ---- Kategori ---- */
const categoryOpen = ref(false);
const voucherOpen = ref(false);
const newCategory = ref('');
const categoryError = ref<string>();
const addCategory = async () => {
    categoryError.value = undefined;

    try {
        await api.post('product-categories', { name: newCategory.value });
        newCategory.value = '';
        await load();
    } catch (error) {
        categoryError.value =
            error instanceof ApiError
                ? (error.field('name') ?? error.message)
                : undefined;
    }
};
const deleteCategory = async (category: Category) => {
    try {
        await api.del(`product-categories/${category.id}`);
        await load();
    } catch (error) {
        api.notifyError(error);
    }
};

onMounted(load);
</script>

<template>
    <AdminTopbar
        title="Produk"
        subtitle="Kelola paket membership, suplemen, minuman, dan layanan insidentil"
        search-placeholder="Cari nama produk…"
        @search="(q) => (search = q)"
    />

    <div class="flex items-center justify-between gap-4">
        <NrSegmented v-model="tab" :options="tabs" />
        <div v-if="isAdmin" class="flex items-center gap-3">
            <NrButton variant="outline" @click="categoryOpen = true"
                ><FolderCog class="h-4 w-4" /> Kategori</NrButton
            >
            <NrButton @click="openForm()"
                ><Plus class="h-4 w-4" /> Tambah Produk</NrButton
            >
        </div>
    </div>

    <section class="nr-card overflow-hidden">
        <table class="nr-table">
            <thead>
                <tr>
                    <th>Produk</th>
                    <th>Kategori</th>
                    <th>Harga</th>
                    <th>Stok / Durasi</th>
                    <th>Status</th>
                    <th v-if="isAdmin">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="product in visible" :key="product.id">
                    <td>
                        <div class="flex items-center gap-3">
                            <NrAvatar :name="product.name" />
                            <div class="flex flex-col">
                                <span class="font-medium">{{
                                    product.name
                                }}</span>
                                <span class="text-xs text-nr-muted"
                                    >Tipe:
                                    {{ productTypeLabel[product.type] }}</span
                                >
                            </div>
                        </div>
                    </td>
                    <td>{{ product.category?.name ?? '—' }}</td>
                    <td>{{ rupiah(product.price) }}</td>
                    <td>
                        {{
                            product.type === 'Membership'
                                ? `${product.duration} hari`
                                : product.stock === null
                                  ? '—'
                                  : `${product.stock} pcs`
                        }}
                    </td>
                    <td>
                        <NrBadge :tone="status(product).tone">{{
                            status(product).label
                        }}</NrBadge>
                    </td>
                    <td v-if="isAdmin">
                        <div class="flex gap-2">
                            <button
                                type="button"
                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-nr-border hover:bg-nr-bg"
                                :aria-label="`Edit ${product.name}`"
                                @click="openForm(product)"
                            >
                                <Pencil class="h-4 w-4" />
                            </button>
                            <button
                                type="button"
                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-nr-border text-nr-danger hover:bg-nr-danger-soft"
                                :aria-label="`Hapus ${product.name}`"
                                @click="
                                    ((deleting = product), (deleteOpen = true))
                                "
                            >
                                <Trash2 class="h-4 w-4" />
                            </button>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
        <NrEmpty
            v-if="!loading && visible.length === 0"
            message="Tidak ada produk."
        />
        <NrPagination
            :page="page"
            :last-page="Math.max(1, Math.ceil(filtered.length / PER_PAGE))"
            :total="filtered.length"
            :per-page="PER_PAGE"
            noun="produk"
            @change="(p) => (page = p)"
        />
    </section>

    <NrModal v-model:open="formOpen" :width="560">
        <div class="flex flex-col gap-1">
            <h2 class="nr-h2">
                {{ editing ? 'Edit Produk' : 'Tambah Produk' }}
            </h2>
            <p class="text-sm text-nr-muted">
                {{
                    editing
                        ? 'Perbarui harga, stok, atau informasi produk.'
                        : 'Tambahkan paket membership, suplemen, minuman, atau layanan insidentil.'
                }}
            </p>
        </div>
        <form class="flex flex-col gap-4" @submit.prevent="save">
            <NrField
                v-model="form.name"
                label="Nama produk"
                placeholder="Contoh: Whey Protein 1 lb"
                :icon="Package"
                :error="errors.name"
                required
            />
            <div class="grid grid-cols-2 gap-4">
                <NrSelect
                    v-model="form.category_id"
                    label="Kategori"
                    :error="errors.category_id"
                    :options="
                        categories.map((c) => ({ value: c.id, label: c.name }))
                    "
                />
                <NrSelect
                    v-model="form.type"
                    label="Tipe"
                    :error="errors.type"
                    :options="
                        (
                            [
                                'Membership',
                                'Suplemen',
                                'Drink',
                                'Insidentil',
                            ] as const
                        ).map((t) => ({ value: t, label: productTypeLabel[t] }))
                    "
                />
            </div>
            <div class="grid grid-cols-2 gap-4">
                <NrField
                    v-model.number="form.price"
                    label="Harga (Rp)"
                    type="number"
                    min="0"
                    :error="errors.price"
                    required
                />
                <NrField
                    v-model.number="form.stock"
                    label="Stok"
                    type="number"
                    min="0"
                    :disabled="!tracksStock"
                    :placeholder="tracksStock ? '0' : 'Tidak memakai stok'"
                    :error="errors.stock"
                />
            </div>
            <NrField
                v-if="form.type === 'Membership'"
                v-model.number="form.duration"
                label="Durasi (hari)"
                type="number"
                min="1"
                :icon="CalendarDays"
                :error="errors.duration"
                required
            />
            <p class="rounded-xl bg-nr-green-50 p-3 text-xs text-nr-muted">
                Produk bertipe Membership tidak memakai stok; masa aktif
                keanggotaan dihitung dari durasi.
            </p>
            <label class="flex items-center gap-2 text-sm">
                <input
                    v-model="form.is_active"
                    type="checkbox"
                    class="h-4 w-4 accent-nr-ink"
                />
                Produk aktif (dijual)
            </label>
            <div class="flex justify-end gap-3">
                <NrButton variant="outline" @click="formOpen = false"
                    >Batal</NrButton
                >
                <NrButton type="submit" :loading="saving">{{
                    editing ? 'Simpan Perubahan' : 'Simpan Produk'
                }}</NrButton>
            </div>
        </form>
    </NrModal>

    <NrConfirm
        v-model:open="deleteOpen"
        :icon="Trash2"
        title="Hapus produk?"
        :message="`${deleting?.name ?? ''} tidak akan muncul lagi di Kasir. Riwayat transaksi yang memuat produk ini tetap tersimpan.`"
        confirm-label="Hapus Produk"
        :loading="removing"
        @confirm="remove"
    />

    <NrModal v-model:open="categoryOpen" :width="440">
        <h2 class="nr-h2">Kategori Produk</h2>
        <div class="flex flex-col gap-2">
            <div
                v-for="category in categories"
                :key="category.id"
                class="flex items-center justify-between rounded-xl bg-nr-bg px-4 py-2.5 text-sm"
            >
                <span
                    >{{ category.name }}
                    <span class="text-nr-muted"
                        >· {{ category.products_count }} produk</span
                    ></span
                >
                <button
                    type="button"
                    class="text-nr-danger disabled:opacity-30"
                    :disabled="(category.products_count ?? 0) > 0"
                    :title="
                        (category.products_count ?? 0) > 0
                            ? 'Masih memiliki produk'
                            : 'Hapus kategori'
                    "
                    @click="deleteCategory(category)"
                >
                    <Trash2 class="h-4 w-4" />
                </button>
            </div>
        </div>
        <form class="flex items-end gap-3" @submit.prevent="addCategory">
            <div class="flex-1">
                <NrField
                    v-model="newCategory"
                    label="Kategori baru"
                    placeholder="Contoh: Aksesoris"
                    :error="categoryError"
                    required
                />
            </div>
            <NrButton type="submit"><Plus class="h-4 w-4" /> Tambah</NrButton>
        </form>
    </NrModal>
    <VoucherManager
        v-if="isAdmin"
        v-model:open="voucherOpen"
        :products="products"
    />
</template>
