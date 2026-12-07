<script setup lang="ts">
import {
    Minus,
    Package,
    Plus,
    Search,
    Tag,
    Trash2,
    Wallet,
} from 'lucide-vue-next';
import { computed, onMounted, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import AdminTopbar from '@/components/admin/AdminTopbar.vue';
import PaymentSuccessModal from '@/components/admin/PaymentSuccessModal.vue';
import NrAvatar from '@/components/nr/NrAvatar.vue';
import NrBadge from '@/components/nr/NrBadge.vue';
import NrButton from '@/components/nr/NrButton.vue';
import NrEmpty from '@/components/nr/NrEmpty.vue';
import NrField from '@/components/nr/NrField.vue';
import NrSegmented from '@/components/nr/NrSegmented.vue';
import { useApi } from '@/composables/useApi';
import { productTypeLabel, rupiah } from '@/lib/format';
import type {
    Customer,
    Payment,
    PaymentMethod,
    Product,
    ProductType,
} from '@/types/models';

interface Line {
    product: Product;
    quantity: number;
    voucher_code: string;
}

type Tab = 'all' | Exclude<ProductType, 'Membership'>;

const api = useApi();
const products = ref<Product[]>([]);
const tab = ref<Tab>('all');
const search = ref('');
const tabs = [
    { value: 'all' as Tab, label: 'Semua' },
    { value: 'Suplemen' as Tab, label: 'Suplemen' },
    { value: 'Drink' as Tab, label: 'Minuman' },
    { value: 'Insidentil' as Tab, label: 'Insidentil' },
];

// Membership packages are sold through Presensi (check-in), not here.
const catalog = computed(() =>
    products.value.filter(
        (p) =>
            p.type !== 'Membership' &&
            (tab.value === 'all' || p.type === tab.value) &&
            p.name.toLowerCase().includes(search.value.toLowerCase()),
    ),
);

const stockBadge = (p: Product) => {
    if (p.stock === null) {
        return { tone: 'neutral' as const, label: 'Tersedia' };
    }

    if (p.stock === 0) {
        return { tone: 'danger' as const, label: 'Stok 0' };
    }

    return {
        tone: p.stock <= 5 ? ('warning' as const) : ('success' as const),
        label: `Stok ${p.stock}`,
    };
};

/* ---- Pelanggan ---- */
const customerQuery = ref('');
const customerResults = ref<Customer[]>([]);
const customer = ref<Customer | null>(null);
let timer: ReturnType<typeof setTimeout> | undefined;
watch(customerQuery, (value) => {
    clearTimeout(timer);
    timer = setTimeout(async () => {
        customerResults.value =
            value.trim().length < 2
                ? []
                : (
                      await api.get<Customer[]>('customers', {
                          search: value,
                          per_page: 5,
                      })
                  ).data;
    }, 250);
});
const pickCustomer = (c: Customer) => {
    customer.value = c;
    customerQuery.value = '';
    customerResults.value = [];
};

/* ---- Pesanan ---- */
const lines = ref<Line[]>([]);
const method = ref<PaymentMethod>('cash');
const methods = [
    { value: 'cash' as PaymentMethod, label: 'Tunai' },
    { value: 'transfer' as PaymentMethod, label: 'Transfer' },
    { value: 'qris' as PaymentMethod, label: 'QRIS' },
];

const add = (product: Product) => {
    const line = lines.value.find((l) => l.product.id === product.id);
    const max = product.stock ?? Infinity;

    if (line) {
        if (line.quantity < max) {
            line.quantity++;
        }
    } else if (max > 0) {
        lines.value.push({ product, quantity: 1, voucher_code: '' });
    }
};
const changeQty = (line: Line, delta: number) => {
    line.quantity = Math.min(
        line.product.stock ?? Infinity,
        line.quantity + delta,
    );

    if (line.quantity <= 0) {
        lines.value = lines.value.filter((l) => l !== line);
    }
};
const subtotal = computed(() =>
    lines.value.reduce((sum, l) => sum + l.product.price * l.quantity, 0),
);

/* ---- Bayar ---- */
const paying = ref(false);
const payment = ref<Payment | null>(null);
const successOpen = ref(false);

const pay = async () => {
    if (!customer.value) {
        toast.error('Pilih pelanggan terlebih dahulu.');

        return;
    }

    paying.value = true;

    try {
        const result = await api.post<Payment>('payments', {
            customer_id: customer.value.id,
            payment_method: method.value,
            items: lines.value.map((l) => ({
                product_id: l.product.id,
                quantity: l.quantity,
                voucher_code: l.voucher_code || null,
            })),
        });
        payment.value = result.data;
        successOpen.value = true;
        lines.value = [];
        await loadProducts();
    } catch (error) {
        api.notifyError(error);
    } finally {
        paying.value = false;
    }
};

const loadProducts = async () => {
    products.value = (
        await api.get<Product[]>('products', { is_active: 1, per_page: 100 })
    ).data;
};

onMounted(() => loadProducts().catch(api.notifyError));
</script>

<template>
    <AdminTopbar
        title="Kasir"
        subtitle="Penjualan produk suplemen, minuman, dan layanan insidentil"
        search-placeholder="Cari produk…"
        @search="(q) => (search = q)"
    />

    <section class="grid grid-cols-[1fr_400px] items-start gap-6">
        <div class="flex flex-col gap-5">
            <NrSegmented v-model="tab" :options="tabs" pill />
            <div class="grid grid-cols-3 gap-4">
                <div
                    v-for="product in catalog"
                    :key="product.id"
                    class="nr-card flex flex-col gap-3 p-3"
                >
                    <div
                        :class="[
                            'flex h-28 items-center justify-center rounded-xl',
                            product.type === 'Insidentil'
                                ? 'bg-nr-green-50'
                                : 'bg-nr-green-100',
                        ]"
                    >
                        <component
                            :is="product.type === 'Insidentil' ? Tag : Package"
                            class="h-7 w-7 text-nr-green-700"
                        />
                    </div>
                    <div
                        class="flex items-center justify-between px-1 text-xs text-nr-muted"
                    >
                        <span>{{ productTypeLabel[product.type] }}</span>
                        <NrBadge :tone="stockBadge(product).tone">{{
                            stockBadge(product).label
                        }}</NrBadge>
                    </div>
                    <span class="min-h-10 px-1 text-sm font-medium">{{
                        product.name
                    }}</span>
                    <div class="flex items-center justify-between px-1 pb-1">
                        <span class="font-semibold">{{
                            rupiah(product.price)
                        }}</span>
                        <button
                            type="button"
                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-nr-green-300 text-nr-ink disabled:bg-nr-bg disabled:text-nr-subtle"
                            :disabled="product.stock === 0"
                            :aria-label="`Tambah ${product.name}`"
                            @click="add(product)"
                        >
                            <Plus class="h-4 w-4" />
                        </button>
                    </div>
                </div>
            </div>
            <NrEmpty v-if="catalog.length === 0" message="Tidak ada produk." />
        </div>

        <aside class="nr-card sticky top-8 flex flex-col gap-4 p-5">
            <h2 class="nr-h2">Pesanan Saat Ini</h2>

            <div
                v-if="customer"
                class="flex items-center gap-3 rounded-xl bg-nr-green-50 p-3"
            >
                <NrAvatar :name="customer.name" :size="36" tone="pastel" />
                <span class="flex flex-1 flex-col">
                    <span class="text-sm font-medium">{{ customer.name }}</span>
                    <span class="text-xs text-nr-muted">{{
                        customer.active_membership
                            ? `Member · ${customer.active_membership.product?.name}`
                            : customer.phone
                    }}</span>
                </span>
                <button
                    type="button"
                    class="text-sm font-medium text-nr-green-700"
                    @click="customer = null"
                >
                    Ganti
                </button>
            </div>
            <div v-else class="relative">
                <NrField
                    v-model="customerQuery"
                    placeholder="Cari pelanggan…"
                    :icon="Search"
                />
                <div
                    v-if="customerResults.length"
                    class="absolute z-20 mt-1 w-full overflow-hidden rounded-xl border border-nr-border bg-nr-surface shadow-lg"
                >
                    <button
                        v-for="c in customerResults"
                        :key="c.id"
                        type="button"
                        class="flex w-full items-center gap-3 px-3 py-2 text-left hover:bg-nr-bg"
                        @click="pickCustomer(c)"
                    >
                        <NrAvatar :name="c.name" :size="28" />
                        <span class="flex flex-col"
                            ><span class="text-sm">{{ c.name }}</span
                            ><span class="text-xs text-nr-muted">{{
                                c.phone
                            }}</span></span
                        >
                    </button>
                </div>
            </div>

            <p
                v-if="lines.length === 0"
                class="py-4 text-center text-sm text-nr-muted"
            >
                Belum ada produk dipilih.
            </p>
            <div
                v-for="line in lines"
                :key="line.product.id"
                class="flex flex-col gap-2"
            >
                <div class="flex items-center gap-3">
                    <span class="flex flex-1 flex-col">
                        <span class="text-sm font-medium">{{
                            line.product.name
                        }}</span>
                        <span class="text-xs text-nr-muted"
                            >{{ rupiah(line.product.price) }} / item</span
                        >
                    </span>
                    <span class="flex items-center gap-2">
                        <button
                            type="button"
                            class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-nr-border"
                            @click="changeQty(line, -1)"
                        >
                            <Minus class="h-3.5 w-3.5" />
                        </button>
                        <span class="w-5 text-center text-sm">{{
                            line.quantity
                        }}</span>
                        <button
                            type="button"
                            class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-nr-border"
                            @click="changeQty(line, 1)"
                        >
                            <Plus class="h-3.5 w-3.5" />
                        </button>
                    </span>
                    <span class="w-24 text-right text-sm font-medium">{{
                        rupiah(line.product.price * line.quantity)
                    }}</span>
                </div>
                <input
                    v-model="line.voucher_code"
                    class="nr-input h-8 text-xs uppercase"
                    placeholder="Kode voucher (opsional)"
                />
            </div>

            <hr class="border-nr-border" />
            <div class="flex justify-between text-sm">
                <span class="text-nr-muted">Subtotal</span
                ><span>{{ rupiah(subtotal) }}</span>
            </div>
            <p class="text-xs text-nr-muted">
                Diskon voucher dihitung otomatis saat pembayaran.
            </p>
            <div class="flex items-center justify-between">
                <span class="text-sm text-nr-muted">Total</span>
                <span class="text-xl font-semibold">{{
                    rupiah(subtotal)
                }}</span>
            </div>

            <div class="flex flex-col gap-2">
                <span class="text-sm font-medium">Metode pembayaran</span>
                <div
                    class="grid grid-cols-3 gap-1 rounded-xl bg-nr-green-50 p-1"
                >
                    <button
                        v-for="m in methods"
                        :key="m.value"
                        type="button"
                        :class="[
                            'rounded-lg py-2 text-sm',
                            method === m.value
                                ? 'bg-nr-ink text-white'
                                : 'text-nr-muted',
                        ]"
                        @click="method = m.value"
                    >
                        {{ m.label }}
                    </button>
                </div>
            </div>

            <NrButton
                block
                :loading="paying"
                :disabled="lines.length === 0 || !customer"
                @click="pay"
            >
                <Wallet class="h-4 w-4" /> Bayar {{ rupiah(subtotal) }}
            </NrButton>
            <NrButton
                variant="outline"
                block
                :disabled="lines.length === 0"
                @click="lines = []"
            >
                <Trash2 class="h-4 w-4" /> Kosongkan pesanan
            </NrButton>
        </aside>
    </section>

    <PaymentSuccessModal v-model:open="successOpen" :payment="payment" />
</template>
