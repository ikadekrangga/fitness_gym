<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import {
    Download,
    Filter,
    Mail,
    Pencil,
    Phone,
    Plus,
    Trash2,
    UserRound,
} from 'lucide-vue-next';
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import AdminTopbar from '@/components/admin/AdminTopbar.vue';
import MembershipBadge from '@/components/admin/MembershipBadge.vue';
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
import {
    formatDate,
    formatDateTime,
    paymentMethodLabel,
    rupiah,
} from '@/lib/format';
import type { User } from '@/types';
import type { Customer, Payment, Product, Visit } from '@/types/models';

type Status = 'all' | 'active' | 'expiring' | 'inactive';

const api = useApi();
const isAdmin = computed(
    () => (usePage().props.auth.user as User).role === 'admin',
);
const params = new URLSearchParams(window.location.search);

const customers = ref<Customer[]>([]);
const meta = ref({ current_page: 1, last_page: 1, total: 0, per_page: 8 });
const stats = ref({ all: 0, active: 0, expiring: 0, inactive: 0 });
const packages = ref<Product[]>([]);
const loading = ref(true);
const filters = reactive({
    status: (params.get('status') as Status) ?? 'all',
    search: params.get('search') ?? '',
    product_id: null as number | null,
    page: 1,
});
const showFilter = ref(false);

const tabs = computed(() => [
    { value: 'all' as Status, label: 'Semua', count: stats.value.all },
    { value: 'active' as Status, label: 'Aktif', count: stats.value.active },
    {
        value: 'expiring' as Status,
        label: 'Segera Berakhir',
        count: stats.value.expiring,
    },
    {
        value: 'inactive' as Status,
        label: 'Tidak Aktif',
        count: stats.value.inactive,
    },
]);

const query = () => ({
    status: filters.status === 'all' ? null : filters.status,
    search: filters.search,
    product_id: filters.product_id,
});

const load = async () => {
    loading.value = true;

    try {
        const [list, s] = await Promise.all([
            api.get<Customer[]>('customers', {
                ...query(),
                page: filters.page,
                per_page: 8,
            }),
            api.get<typeof stats.value>('customers/stats'),
        ]);
        customers.value = list.data;
        meta.value = list.meta!;
        stats.value = s.data;
    } catch (error) {
        api.notifyError(error);
    } finally {
        loading.value = false;
    }
};

let searchTimer: ReturnType<typeof setTimeout> | undefined;
const onSearch = (value: string) => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
        filters.search = value;
    }, 300);
};

watch(
    () => [filters.status, filters.search, filters.product_id],
    () => {
        filters.page = 1;
        load();
    },
);

const exportCsv = () => {
    window.location.href = api.exportUrl('customers/export', query());
};

/* ---- Tambah / Edit ---- */
const formOpen = ref(false);
const saving = ref(false);
const editing = ref<Customer | null>(null);
const form = reactive({ name: '', phone: '', email: '' });
const errors = ref<Record<string, string | undefined>>({});

const openForm = (customer: Customer | null = null) => {
    editing.value = customer;
    Object.assign(form, {
        name: customer?.name ?? '',
        phone: customer?.phone ?? '',
        email: customer?.email ?? '',
    });
    errors.value = {};
    formOpen.value = true;
};

const save = async () => {
    saving.value = true;
    errors.value = {};
    const payload = { ...form, email: form.email || null };

    try {
        const result = editing.value
            ? await api.put(`customers/${editing.value.id}`, payload)
            : await api.post('customers', payload);
        formOpen.value = false;
        toast(result.message);
        await load();
    } catch (error) {
        if (error instanceof ApiError && error.errors) {
            errors.value = {
                name: error.field('name'),
                phone: error.field('phone'),
                email: error.field('email'),
            };
        } else {
            api.notifyError(error);
        }
    } finally {
        saving.value = false;
    }
};

/* ---- Hapus ---- */
const deleting = ref<Customer | null>(null);
const deleteOpen = ref(false);
const removing = ref(false);
const askDelete = (customer: Customer) => {
    deleting.value = customer;
    deleteOpen.value = true;
};
const remove = async () => {
    if (!deleting.value) {
        return;
    }

    removing.value = true;

    try {
        const result = await api.del(`customers/${deleting.value.id}`);
        deleteOpen.value = false;
        toast(result.message);
        await load();
    } catch (error) {
        api.notifyError(error);
    } finally {
        removing.value = false;
    }
};

/* ---- Detail ---- */
const detail = ref<Customer | null>(null);
const detailOpen = ref(false);
const history = ref<{ payments: Payment[]; visits: Visit[] }>({
    payments: [],
    visits: [],
});
const openDetail = async (customer: Customer) => {
    detail.value = customer;
    detailOpen.value = true;
    history.value = { payments: [], visits: [] };

    try {
        const [p, v] = await Promise.all([
            api.get<Payment[]>(`customers/${customer.id}/payments`, {
                per_page: 5,
            }),
            api.get<Visit[]>(`customers/${customer.id}/visits`, {
                per_page: 5,
            }),
        ]);
        history.value = { payments: p.data, visits: v.data };
    } catch (error) {
        api.notifyError(error);
    }
};

onMounted(async () => {
    await load();

    try {
        packages.value = (
            await api.get<Product[]>('products', {
                type: 'Membership',
                per_page: 100,
            })
        ).data;
    } catch {
        packages.value = [];
    }
});
</script>

<template>
    <AdminTopbar
        title="Pelanggan"
        subtitle="Kelola data member dan status keanggotaan"
        search-placeholder="Cari nama, telepon, email…"
        @search="onSearch"
    />

    <div class="flex items-center justify-between gap-4">
        <NrSegmented v-model="filters.status" :options="tabs" />
        <div class="relative flex items-center gap-3">
            <NrButton variant="outline" @click="showFilter = !showFilter">
                <Filter class="h-4 w-4" /> Filter
                <span
                    v-if="filters.product_id"
                    class="h-2 w-2 rounded-full bg-nr-green-700"
                />
            </NrButton>
            <div
                v-if="showFilter"
                class="absolute top-12 left-0 z-30 w-64 rounded-2xl border border-nr-border bg-nr-surface p-4 shadow-lg"
            >
                <NrSelect
                    v-model="filters.product_id"
                    label="Paket aktif"
                    :options="[
                        { value: null, label: 'Semua paket' },
                        ...packages.map((p) => ({
                            value: p.id,
                            label: p.name,
                        })),
                    ]"
                />
            </div>
            <NrButton variant="outline" @click="exportCsv"
                ><Download class="h-4 w-4" /> Ekspor</NrButton
            >
            <NrButton @click="openForm()"
                ><Plus class="h-4 w-4" /> Tambah Pelanggan</NrButton
            >
        </div>
    </div>

    <section class="nr-card overflow-hidden">
        <table class="nr-table">
            <thead>
                <tr>
                    <th>Pelanggan</th>
                    <th>Telepon</th>
                    <th>Paket</th>
                    <th>Berlaku s/d</th>
                    <th>Status</th>
                    <th v-if="isAdmin">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="customer in customers" :key="customer.id">
                    <td>
                        <button
                            type="button"
                            class="flex items-center gap-3 text-left"
                            @click="openDetail(customer)"
                        >
                            <NrAvatar :name="customer.name" />
                            <span class="flex flex-col">
                                <span class="font-medium hover:underline">{{
                                    customer.name
                                }}</span>
                                <span class="text-xs text-nr-muted">{{
                                    customer.email ?? '—'
                                }}</span>
                            </span>
                        </button>
                    </td>
                    <td>{{ customer.phone }}</td>
                    <td>
                        {{ customer.active_membership?.product?.name ?? '—' }}
                    </td>
                    <td>
                        {{ formatDate(customer.active_membership?.end_date) }}
                    </td>
                    <td>
                        <MembershipBadge
                            :membership="customer.active_membership"
                        />
                    </td>
                    <td v-if="isAdmin">
                        <div class="flex gap-2">
                            <button
                                type="button"
                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-nr-border hover:bg-nr-bg"
                                :aria-label="`Edit ${customer.name}`"
                                @click="openForm(customer)"
                            >
                                <Pencil class="h-4 w-4" />
                            </button>
                            <button
                                type="button"
                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-nr-border text-nr-danger hover:bg-nr-danger-soft"
                                :aria-label="`Hapus ${customer.name}`"
                                @click="askDelete(customer)"
                            >
                                <Trash2 class="h-4 w-4" />
                            </button>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
        <NrEmpty
            v-if="!loading && customers.length === 0"
            message="Tidak ada pelanggan yang cocok."
        />
        <NrPagination
            :page="meta.current_page"
            :last-page="meta.last_page"
            :total="meta.total"
            :per-page="meta.per_page"
            noun="pelanggan"
            @change="(p) => ((filters.page = p), load())"
        />
    </section>

    <NrModal v-model:open="formOpen">
        <div class="flex flex-col gap-1">
            <h2 class="nr-h2">
                {{ editing ? 'Edit Pelanggan' : 'Tambah Pelanggan' }}
            </h2>
            <p class="text-sm text-nr-muted">
                {{
                    editing
                        ? 'Perbarui data pelanggan. Hanya Admin yang dapat mengubah data.'
                        : 'Data pelanggan baru. Keanggotaan dibuat saat pembayaran di menu Presensi.'
                }}
            </p>
        </div>
        <form class="flex flex-col gap-4" @submit.prevent="save">
            <NrField
                v-model="form.name"
                label="Nama lengkap"
                placeholder="Contoh: Andi Setiawan"
                :icon="UserRound"
                :error="errors.name"
                required
            />
            <div class="grid grid-cols-2 gap-4">
                <NrField
                    v-model="form.phone"
                    label="Nomor telepon"
                    placeholder="08xx-xxxx-xxxx"
                    :icon="Phone"
                    :error="errors.phone"
                    required
                />
                <NrField
                    v-model="form.email"
                    label="Email (opsional)"
                    type="email"
                    placeholder="nama@email.com"
                    :icon="Mail"
                    :error="errors.email"
                />
            </div>
            <div class="flex justify-end gap-3">
                <NrButton variant="outline" @click="formOpen = false"
                    >Batal</NrButton
                >
                <NrButton type="submit" :loading="saving">{{
                    editing ? 'Simpan Perubahan' : 'Simpan Pelanggan'
                }}</NrButton>
            </div>
        </form>
    </NrModal>

    <NrConfirm
        v-model:open="deleteOpen"
        :icon="Trash2"
        title="Hapus pelanggan?"
        :message="`Data ${deleting?.name ?? ''} akan dihapus dari daftar. Riwayat transaksi dan kunjungannya tetap tersimpan.`"
        confirm-label="Hapus Pelanggan"
        :loading="removing"
        @confirm="remove"
    />

    <NrModal v-model:open="detailOpen" :width="640">
        <div v-if="detail" class="flex items-center gap-4">
            <NrAvatar :name="detail.name" :size="56" tone="pastel" />
            <div class="flex flex-1 flex-col">
                <h2 class="nr-h2">{{ detail.name }}</h2>
                <span class="text-sm text-nr-muted"
                    >{{ detail.email ?? '—' }} · {{ detail.phone }}</span
                >
            </div>
            <MembershipBadge :membership="detail.active_membership" />
        </div>
        <div class="grid grid-cols-2 gap-5">
            <div class="flex flex-col gap-2">
                <h3 class="nr-h3">Transaksi terakhir</h3>
                <p
                    v-if="history.payments.length === 0"
                    class="text-sm text-nr-muted"
                >
                    Belum ada transaksi.
                </p>
                <div
                    v-for="p in history.payments"
                    :key="p.id"
                    class="flex justify-between gap-2 rounded-xl bg-nr-bg p-3 text-sm"
                >
                    <span class="flex flex-col">
                        <span class="font-medium">{{ p.invoice_number }}</span>
                        <span class="text-xs text-nr-muted"
                            >{{ formatDateTime(p.paid_at) }} ·
                            {{ paymentMethodLabel[p.payment_method] }}</span
                        >
                    </span>
                    <span class="flex flex-col items-end gap-1">
                        {{ rupiah(p.total_amount) }}
                        <NrBadge v-if="p.status === 'cancelled'" tone="danger"
                            >Dibatalkan</NrBadge
                        >
                    </span>
                </div>
            </div>
            <div class="flex flex-col gap-2">
                <h3 class="nr-h3">Kunjungan terakhir</h3>
                <p
                    v-if="history.visits.length === 0"
                    class="text-sm text-nr-muted"
                >
                    Belum ada kunjungan.
                </p>
                <div
                    v-for="v in history.visits"
                    :key="v.id"
                    class="flex justify-between rounded-xl bg-nr-bg p-3 text-sm"
                >
                    <span>{{ formatDateTime(v.check_in_time) }}</span>
                    <span class="text-nr-muted">{{
                        v.membership?.product?.name
                    }}</span>
                </div>
            </div>
        </div>
    </NrModal>
</template>
