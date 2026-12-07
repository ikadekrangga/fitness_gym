<script setup lang="ts">
import {
    ArrowDown,
    ArrowUp,
    Calendar,
    Check,
    Clock,
    Dumbbell,
    LogOut,
    ScanLine,
    Search,
    Tag,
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
import NrIconChip from '@/components/nr/NrIconChip.vue';
import NrModal from '@/components/nr/NrModal.vue';
import { useApi } from '@/composables/useApi';
import {
    daysUntil,
    formatDate,
    formatDateTime,
    formatTime,
    rupiah,
} from '@/lib/format';
import type {
    Customer,
    Membership,
    Payment,
    PaymentMethod,
    Product,
    Visit,
} from '@/types/models';

const api = useApi();

/* ---- Cari pelanggan ---- */
const query = ref('');
const results = ref<Customer[]>([]);
const selected = ref<Customer | null>(null);
let timer: ReturnType<typeof setTimeout> | undefined;

watch(query, (value) => {
    clearTimeout(timer);

    if (selected.value && value === selected.value.name) {
        return;
    }

    timer = setTimeout(async () => {
        if (value.trim().length < 2) {
            results.value = [];

            return;
        }

        try {
            results.value = (
                await api.get<Customer[]>('customers', {
                    search: value,
                    per_page: 5,
                })
            ).data;
        } catch (error) {
            api.notifyError(error);
        }
    }, 250);
});

const select = (customer: Customer) => {
    selected.value = customer;
    query.value = customer.name;
    results.value = [customer];
};

const refreshSelected = async () => {
    if (selected.value) {
        selected.value = (
            await api.get<Customer>(`customers/${selected.value.id}`)
        ).data;
    }
};

const membership = computed<Membership | null>(
    () => selected.value?.active_membership ?? null,
);
const used = computed(() => {
    const m = membership.value;

    if (!m) {
        return { days: 0, total: 0, percent: 0 };
    }

    const total = m.duration;
    const days = Math.min(total, Math.max(0, total - m.days_remaining));

    return { days, total, percent: Math.round((days / total) * 100) };
});

/* ---- Paket & pembayaran ---- */
const packages = ref<Product[]>([]);
const packageId = ref<number | null>(null);
const method = ref<PaymentMethod>('cash');
const voucherCode = ref('');
const chosen = computed(
    () => packages.value.find((p) => p.id === packageId.value) ?? null,
);
const methods = [
    { value: 'cash' as PaymentMethod, label: 'Tunai' },
    { value: 'transfer' as PaymentMethod, label: 'Transfer' },
    { value: 'qris' as PaymentMethod, label: 'QRIS' },
];

/* ---- Aksi ---- */
const submitting = ref(false);
const visitDone = ref<Visit | null>(null);
const visitOpen = ref(false);
const payment = ref<Payment | null>(null);
const paymentOpen = ref(false);

const checkIn = async (
    action: 'visit' | 'register_membership' | 'renew_membership',
) => {
    if (!selected.value) {
        toast.error('Pilih pelanggan terlebih dahulu.');

        return;
    }

    submitting.value = true;

    try {
        const body =
            action === 'visit'
                ? { customer_id: selected.value.id, action }
                : {
                      customer_id: selected.value.id,
                      action,
                      product_id: packageId.value,
                      payment_method: method.value,
                      voucher_code: voucherCode.value || null,
                  };
        const result = await api.post<{
            visit: Visit;
            membership: Membership;
            payment: Payment | null;
        }>('check-in', body);

        if (result.data.payment) {
            payment.value = {
                ...result.data.payment,
                customer: selected.value,
            };
            paymentOpen.value = true;
        } else {
            visitDone.value = result.data.visit;
            visitOpen.value = true;
        }

        voucherCode.value = '';
        await Promise.all([refreshSelected(), loadVisits()]);
    } catch (error) {
        api.notifyError(error);
    } finally {
        submitting.value = false;
    }
};

const buy = () =>
    checkIn(membership.value ? 'renew_membership' : 'register_membership');

/* ---- Kunjungan hari ini ---- */
const visits = ref<Visit[]>([]);
const visitSearch = ref('');
const newestFirst = ref(true);
const shownVisits = computed(() => {
    const term = visitSearch.value.trim().toLowerCase();
    const direction = newestFirst.value ? -1 : 1;

    return visits.value
        .filter((v) => !term || v.customer?.name.toLowerCase().includes(term))
        .sort(
            (a, b) =>
                direction *
                (new Date(a.check_in_time).getTime() -
                    new Date(b.check_in_time).getTime()),
        );
});
const loadVisits = async () => {
    visits.value = (await api.get<Visit[]>('visits/today')).data;
};
const checkOut = async (visit: Visit) => {
    try {
        await api.post(`visits/${visit.id}/check-out`);
        toast.success(`${visit.customer?.name} check-out.`);
        await loadVisits();
    } catch (error) {
        api.notifyError(error);
    }
};

onMounted(async () => {
    try {
        const [p] = await Promise.all([
            api.get<Product[]>('products', {
                type: 'Membership',
                is_active: 1,
                per_page: 100,
            }),
            loadVisits(),
        ]);
        packages.value = [...p.data].sort(
            (a, b) => (a.duration ?? 0) - (b.duration ?? 0),
        );
        packageId.value =
            packages.value.find((p) => p.duration === 30)?.id ??
            packages.value[0]?.id ??
            null;
    } catch (error) {
        api.notifyError(error);
    }
});
</script>

<template>
    <AdminTopbar
        title="Presensi"
        subtitle="Catat kunjungan member atau daftarkan keanggotaan baru"
    />

    <section class="grid grid-cols-[1.45fr_1fr] items-start gap-5">
        <div class="flex flex-col gap-5">
            <div class="nr-card flex flex-col gap-4 p-6">
                <div class="flex flex-col gap-1">
                    <h2 class="nr-h2">Cari Pelanggan</h2>
                    <span class="text-sm text-nr-muted"
                        >Cari berdasarkan nama atau nomor telepon</span
                    >
                </div>
                <NrField
                    v-model="query"
                    label="Nama / nomor telepon"
                    placeholder="Ketik minimal 2 huruf…"
                    :icon="Search"
                    autofocus
                />
                <div
                    v-if="results.length"
                    class="flex flex-col overflow-hidden rounded-xl bg-nr-green-50"
                >
                    <button
                        v-for="customer in results"
                        :key="customer.id"
                        type="button"
                        :class="[
                            'flex items-center gap-3 px-3 py-2.5 text-left',
                            selected?.id === customer.id
                                ? 'bg-nr-green-100'
                                : 'hover:bg-nr-green-100/60',
                        ]"
                        @click="select(customer)"
                    >
                        <NrAvatar :name="customer.name" :size="32" />
                        <span class="flex flex-1 flex-col">
                            <span class="text-sm font-medium">{{
                                customer.name
                            }}</span>
                            <span class="text-xs text-nr-muted">{{
                                customer.phone
                            }}</span>
                        </span>
                        <Check
                            v-if="selected?.id === customer.id"
                            class="h-4 w-4 text-nr-green-700"
                        />
                    </button>
                </div>
            </div>

            <div v-if="selected" class="nr-card flex flex-col gap-5 p-6">
                <div class="flex items-center gap-4">
                    <NrAvatar :name="selected.name" :size="56" tone="pastel" />
                    <div class="flex flex-1 flex-col">
                        <span class="nr-h2">{{ selected.name }}</span>
                        <span class="text-sm text-nr-muted"
                            >{{ selected.email ?? '—' }} ·
                            {{ selected.phone }}</span
                        >
                    </div>
                    <NrBadge :tone="membership ? 'success' : 'danger'">{{
                        membership ? 'Keanggotaan Aktif' : 'Tidak Aktif'
                    }}</NrBadge>
                </div>

                <template v-if="membership">
                    <div class="grid grid-cols-3 gap-3">
                        <div
                            class="flex flex-col gap-1.5 rounded-xl bg-nr-bg p-3.5"
                        >
                            <span
                                class="flex items-center gap-1.5 text-xs text-nr-muted"
                                ><Dumbbell class="h-3.5 w-3.5" /> Paket</span
                            >
                            <span class="font-semibold">{{
                                membership.product?.name
                            }}</span>
                        </div>
                        <div
                            class="flex flex-col gap-1.5 rounded-xl bg-nr-bg p-3.5"
                        >
                            <span
                                class="flex items-center gap-1.5 text-xs text-nr-muted"
                                ><Calendar class="h-3.5 w-3.5" /> Berlaku
                                sampai</span
                            >
                            <span class="font-semibold">{{
                                formatDate(membership.end_date)
                            }}</span>
                        </div>
                        <div
                            class="flex flex-col gap-1.5 rounded-xl bg-nr-bg p-3.5"
                        >
                            <span
                                class="flex items-center gap-1.5 text-xs text-nr-muted"
                                ><Clock class="h-3.5 w-3.5" /> Sisa masa
                                aktif</span
                            >
                            <span class="font-semibold"
                                >{{ membership.days_remaining }} hari</span
                            >
                        </div>
                    </div>
                    <div class="flex flex-col gap-2">
                        <div class="flex justify-between text-xs">
                            <span class="text-nr-muted"
                                >Masa aktif terpakai</span
                            >
                            <span class="font-medium"
                                >{{ used.days }} / {{ used.total }} hari</span
                            >
                        </div>
                        <div class="h-1.5 rounded-full bg-nr-green-100">
                            <div
                                class="h-full rounded-full bg-nr-green-400"
                                :style="{ width: `${used.percent}%` }"
                            />
                        </div>
                    </div>
                    <div class="flex gap-3">
                        <NrButton
                            class="flex-1"
                            :loading="submitting"
                            @click="checkIn('visit')"
                        >
                            <ScanLine class="h-4 w-4" /> Catat Kunjungan
                        </NrButton>
                        <NrButton variant="outline" @click="buy"
                            ><Calendar class="h-4 w-4" /> Perpanjang</NrButton
                        >
                    </div>
                </template>
                <p
                    v-else
                    class="rounded-xl bg-nr-warning-soft p-3 text-sm text-nr-warning"
                >
                    Pelanggan belum memiliki keanggotaan aktif. Pilih paket di
                    panel kanan lalu klik Bayar &amp; Check-in.
                </p>
            </div>
        </div>

        <div class="nr-card flex flex-col gap-4 p-6">
            <div class="flex flex-col gap-1">
                <h2 class="nr-h2">Daftar / Perpanjang Keanggotaan</h2>
                <span class="text-sm text-nr-muted">
                    {{
                        membership
                            ? 'Periode baru dimulai saat periode berjalan berakhir'
                            : 'Pilih paket untuk pelanggan tanpa keanggotaan aktif'
                    }}
                </span>
            </div>
            <button
                v-for="p in packages"
                :key="p.id"
                type="button"
                :class="[
                    'flex items-center gap-3 rounded-2xl border px-4 py-3.5 text-left transition',
                    packageId === p.id
                        ? 'border-nr-ink bg-nr-green-50 ring-1 ring-nr-ink'
                        : 'border-nr-border hover:bg-nr-bg',
                ]"
                @click="packageId = p.id"
            >
                <span
                    :class="[
                        'h-4.5 w-4.5 shrink-0 rounded-full border',
                        packageId === p.id
                            ? 'border-[5px] border-nr-ink'
                            : 'border-nr-subtle',
                    ]"
                />
                <span class="flex flex-1 flex-col">
                    <span class="text-sm font-medium">{{ p.name }}</span>
                    <span class="text-xs text-nr-muted"
                        >Masa aktif {{ p.duration }} hari</span
                    >
                </span>
                <span class="font-semibold">{{ rupiah(p.price) }}</span>
            </button>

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
            <NrField
                v-model="voucherCode"
                label="Kode voucher (opsional)"
                placeholder="Contoh: MEMBER10"
                :icon="Tag"
            />

            <hr class="border-nr-border" />
            <div class="flex justify-between text-sm">
                <span class="text-nr-muted">{{
                    chosen?.name ?? 'Belum memilih paket'
                }}</span>
                <span>{{ rupiah(chosen?.price ?? 0) }}</span>
            </div>
            <div class="flex items-center justify-between">
                <span class="text-sm text-nr-muted">Total bayar</span>
                <span class="text-xl font-semibold">{{
                    rupiah(chosen?.price ?? 0)
                }}</span>
            </div>
            <p v-if="voucherCode" class="text-xs text-nr-muted">
                Diskon voucher dihitung otomatis saat pembayaran.
            </p>
            <NrButton
                block
                :loading="submitting"
                :disabled="!selected || !packageId"
                @click="buy"
            >
                <Check class="h-4 w-4" /> Bayar &amp; Check-in
            </NrButton>
        </div>
    </section>

    <section class="nr-card overflow-hidden">
        <div class="flex items-center justify-between gap-4 p-6">
            <h2 class="nr-h2">Kunjungan Terakhir Hari Ini</h2>
            <div class="relative w-72">
                <Search
                    class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-nr-subtle"
                />
                <input
                    v-model="visitSearch"
                    type="search"
                    class="nr-input pl-10"
                    placeholder="Cari nama pelanggan"
                    aria-label="Cari kunjungan berdasarkan nama"
                />
            </div>
        </div>
        <table class="nr-table">
            <thead>
                <tr>
                    <th>Pelanggan</th>
                    <th>Paket</th>
                    <th :aria-sort="newestFirst ? 'descending' : 'ascending'">
                        <button
                            type="button"
                            class="inline-flex items-center gap-1 uppercase hover:text-nr-ink"
                            :title="
                                newestFirst
                                    ? 'Urutkan dari yang terlama'
                                    : 'Urutkan dari yang terbaru'
                            "
                            @click="newestFirst = !newestFirst"
                        >
                            Jam Masuk
                            <ArrowDown v-if="newestFirst" class="h-3.5 w-3.5" />
                            <ArrowUp v-else class="h-3.5 w-3.5" />
                        </button>
                    </th>
                    <th>Petugas</th>
                    <th>Status</th>
                    <th />
                </tr>
            </thead>
            <tbody>
                <tr v-for="visit in shownVisits" :key="visit.id">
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
                    <td>{{ visit.recorded_by ?? '—' }}</td>
                    <td>
                        <NrBadge v-if="visit.check_out_time" tone="neutral"
                            >Keluar
                            {{ formatTime(visit.check_out_time) }}</NrBadge
                        >
                        <NrBadge v-else>Tercatat</NrBadge>
                    </td>
                    <td class="text-right">
                        <NrButton
                            v-if="!visit.check_out_time"
                            variant="outline"
                            size="sm"
                            @click="checkOut(visit)"
                        >
                            <LogOut class="h-3.5 w-3.5" /> Check-out
                        </NrButton>
                    </td>
                </tr>
            </tbody>
        </table>
        <NrEmpty
            v-if="visits.length === 0"
            message="Belum ada kunjungan hari ini."
        />
        <NrEmpty
            v-else-if="shownVisits.length === 0"
            :message="`Tidak ada kunjungan atas nama “${visitSearch.trim()}” hari ini.`"
        />
    </section>

    <NrModal v-model:open="visitOpen" :width="440" center>
        <NrIconChip :icon="Check" />
        <div class="flex flex-col gap-1.5">
            <h2 class="nr-h2">Check-in tercatat</h2>
            <p class="text-sm text-nr-muted">
                Kunjungan {{ visitDone?.customer?.name }} berhasil dicatat.
            </p>
        </div>
        <div
            v-if="visitDone"
            class="flex w-full flex-col gap-2.5 rounded-2xl bg-nr-bg p-4 text-left text-sm"
        >
            <div class="flex justify-between">
                <span class="text-nr-muted">Waktu masuk</span
                ><span class="font-medium">{{
                    formatDateTime(visitDone.check_in_time)
                }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-nr-muted">Paket</span
                ><span class="font-medium">{{
                    visitDone.membership?.product?.name
                }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-nr-muted">Berlaku sampai</span
                ><span class="font-medium">{{
                    formatDate(visitDone.membership?.end_date)
                }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-nr-muted">Sisa masa aktif</span>
                <span class="font-medium"
                    >{{ daysUntil(visitDone.membership?.end_date) }} hari</span
                >
            </div>
        </div>
        <NrButton block @click="visitOpen = false">Selesai</NrButton>
    </NrModal>

    <PaymentSuccessModal
        v-model:open="paymentOpen"
        :payment="payment"
        subtitle="Pembayaran tersimpan dan kunjungan dicatat."
    />
</template>
