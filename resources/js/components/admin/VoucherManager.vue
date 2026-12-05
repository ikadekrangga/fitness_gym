<script setup lang="ts">
import { Pencil, Plus, Tag, Trash2 } from 'lucide-vue-next';
import { onMounted, reactive, ref } from 'vue';
import { toast } from 'vue-sonner';
import NrBadge from '@/components/nr/NrBadge.vue';
import NrButton from '@/components/nr/NrButton.vue';
import NrField from '@/components/nr/NrField.vue';
import NrModal from '@/components/nr/NrModal.vue';
import NrSelect from '@/components/nr/NrSelect.vue';
import { ApiError, useApi } from '@/composables/useApi';
import { formatDate } from '@/lib/format';
import type { Product, Voucher } from '@/types/models';

/**
 * Admin management of limited-quota vouchers (shown in the member portal Promo page).
 * Not part of the Figma file; follows the same modal and form patterns.
 */
const props = defineProps<{ products: Product[] }>();
const open = defineModel<boolean>('open', { default: false });

const api = useApi();
const vouchers = ref<Voucher[]>([]);
const formOpen = ref(false);
const editing = ref<Voucher | null>(null);
const saving = ref(false);
const errors = ref<Record<string, string | undefined>>({});

const toInput = (value: string | Date) =>
    new Date(value).toISOString().slice(0, 10);
const blank = () => ({
    code: '',
    name: '',
    description: '',
    product_id: null as number | null,
    discount_type: 'percent' as 'percent' | 'fixed',
    discount_value: 10,
    quota: 20,
    claim_start_at: toInput(new Date()),
    claim_end_at: toInput(new Date(Date.now() + 30 * 86_400_000)),
    valid_days: 7,
    valid_until: toInput(new Date(Date.now() + 60 * 86_400_000)),
    is_active: true,
});
const form = reactive(blank());

const load = async () => {
    vouchers.value = (
        await api.get<Voucher[]>('vouchers', { per_page: 100 })
    ).data;
};

const edit = (voucher: Voucher | null) => {
    editing.value = voucher;
    Object.assign(
        form,
        voucher
            ? {
                  ...voucher,
                  description: voucher.description ?? '',
                  claim_start_at: toInput(voucher.claim_start_at),
                  claim_end_at: toInput(voucher.claim_end_at),
                  valid_until: toInput(voucher.valid_until),
              }
            : blank(),
    );
    errors.value = {};
    formOpen.value = true;
};

const save = async () => {
    saving.value = true;
    errors.value = {};
    const body = {
        ...form,
        claim_end_at: `${form.claim_end_at} 23:59:59`,
        valid_until: `${form.valid_until} 23:59:59`,
    };

    try {
        const result = editing.value
            ? await api.put(`vouchers/${editing.value.id}`, body)
            : await api.post('vouchers', body);
        toast.success(result.message);
        formOpen.value = false;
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

const remove = async (voucher: Voucher) => {
    try {
        await api.del(`vouchers/${voucher.id}`);
        await load();
    } catch (error) {
        api.notifyError(error);
    }
};

onMounted(() => load().catch(api.notifyError));
</script>

<template>
    <NrModal v-model:open="open" :width="720">
        <div class="flex items-start justify-between gap-3">
            <div class="flex flex-col gap-1">
                <h2 class="nr-h2">Voucher Promo</h2>
                <p class="text-sm text-nr-muted">
                    Kuota terbatas, 1 klaim per member. Voucher produk berstok
                    membooking 1 unit per klaim.
                </p>
            </div>
            <NrButton @click="edit(null)"
                ><Plus class="h-4 w-4" /> Voucher Baru</NrButton
            >
        </div>
        <div class="flex max-h-[420px] flex-col overflow-y-auto">
            <p
                v-if="vouchers.length === 0"
                class="py-6 text-center text-sm text-nr-muted"
            >
                Belum ada voucher.
            </p>
            <div
                v-for="(v, index) in vouchers"
                :key="v.id"
                :class="[
                    'flex items-center gap-3 py-3',
                    index > 0 && 'border-t border-nr-border',
                ]"
            >
                <span
                    class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-nr-green-100 text-nr-green-700"
                    ><Tag class="h-4 w-4"
                /></span>
                <span class="flex min-w-0 flex-1 flex-col">
                    <span class="text-sm font-medium"
                        >{{ v.code }} · {{ v.name }}</span
                    >
                    <span class="text-xs text-nr-muted">
                        Terklaim {{ v.claimed_count }}/{{ v.quota }} · klaim s/d
                        {{ formatDate(v.claim_end_at) }}
                        {{ v.product ? `· ${v.product.name}` : '' }}
                    </span>
                </span>
                <NrBadge :tone="v.is_active ? 'success' : 'neutral'">{{
                    v.is_active ? 'Aktif' : 'Nonaktif'
                }}</NrBadge>
                <button
                    type="button"
                    class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-nr-border"
                    :aria-label="`Edit ${v.code}`"
                    @click="edit(v)"
                >
                    <Pencil class="h-4 w-4" />
                </button>
                <button
                    type="button"
                    class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-nr-border text-nr-danger"
                    :aria-label="`Hapus ${v.code}`"
                    @click="remove(v)"
                >
                    <Trash2 class="h-4 w-4" />
                </button>
            </div>
        </div>
    </NrModal>

    <NrModal v-model:open="formOpen" :width="600">
        <h2 class="nr-h2">
            {{ editing ? `Edit ${editing.code}` : 'Voucher Baru' }}
        </h2>
        <form class="flex flex-col gap-4" @submit.prevent="save">
            <div class="grid grid-cols-[160px_1fr] gap-4">
                <NrField
                    v-model="form.code"
                    label="Kode"
                    placeholder="WHEY20"
                    :error="errors.code"
                    required
                />
                <NrField
                    v-model="form.name"
                    label="Nama promo"
                    placeholder="Diskon 20% Whey Protein"
                    :error="errors.name"
                    required
                />
            </div>
            <NrField
                v-model="form.description"
                label="Deskripsi (opsional)"
                :error="errors.description"
            />
            <NrSelect
                v-model="form.product_id"
                label="Berlaku untuk produk"
                :error="errors.product_id"
                :options="[
                    { value: null, label: 'Semua produk' },
                    ...props.products.map((p) => ({
                        value: p.id,
                        label: p.name,
                    })),
                ]"
            />
            <div class="grid grid-cols-3 gap-4">
                <NrSelect
                    v-model="form.discount_type"
                    label="Jenis diskon"
                    :options="[
                        { value: 'percent', label: 'Persen (%)' },
                        { value: 'fixed', label: 'Nominal (Rp)' },
                    ]"
                />
                <NrField
                    v-model.number="form.discount_value"
                    label="Nilai diskon"
                    type="number"
                    min="0"
                    :error="errors.discount_value"
                    required
                />
                <NrField
                    v-model.number="form.quota"
                    label="Kuota"
                    type="number"
                    min="1"
                    :error="errors.quota"
                    required
                />
            </div>
            <div class="grid grid-cols-2 gap-4">
                <NrField
                    v-model="form.claim_start_at"
                    label="Klaim mulai"
                    type="date"
                    :error="errors.claim_start_at"
                    required
                />
                <NrField
                    v-model="form.claim_end_at"
                    label="Klaim berakhir"
                    type="date"
                    :error="errors.claim_end_at"
                    required
                />
            </div>
            <div class="grid grid-cols-2 gap-4">
                <NrField
                    v-model.number="form.valid_days"
                    label="Masa berlaku klaim (hari)"
                    type="number"
                    min="1"
                    :error="errors.valid_days"
                    required
                />
                <NrField
                    v-model="form.valid_until"
                    label="Berlaku paling lambat"
                    type="date"
                    :error="errors.valid_until"
                    required
                />
            </div>
            <label class="flex items-center gap-2 text-sm"
                ><input
                    v-model="form.is_active"
                    type="checkbox"
                    class="h-4 w-4 accent-nr-ink"
                />
                Voucher aktif</label
            >
            <div class="flex justify-end gap-3">
                <NrButton variant="outline" @click="formOpen = false"
                    >Batal</NrButton
                >
                <NrButton type="submit" :loading="saving"
                    >Simpan Voucher</NrButton
                >
            </div>
        </form>
    </NrModal>
</template>
