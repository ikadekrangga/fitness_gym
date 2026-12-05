<script setup lang="ts">
import { Check, Printer } from 'lucide-vue-next';
import NrButton from '@/components/nr/NrButton.vue';
import NrIconChip from '@/components/nr/NrIconChip.vue';
import NrModal from '@/components/nr/NrModal.vue';
import { paymentMethodLabel, rupiah } from '@/lib/format';
import type { Payment } from '@/types/models';

defineProps<{ payment: Payment | null; subtitle?: string }>();
const open = defineModel<boolean>('open', { default: false });

const print = () => window.print();
</script>

<template>
    <NrModal v-model:open="open" :width="440" center>
        <NrIconChip :icon="Check" />
        <div class="flex flex-col gap-1.5">
            <h2 class="nr-h2">Pembayaran berhasil</h2>
            <p class="text-sm text-nr-muted">
                {{
                    subtitle ??
                    'Transaksi tersimpan dan stok produk telah diperbarui.'
                }}
            </p>
        </div>
        <div
            v-if="payment"
            class="flex w-full flex-col gap-2.5 rounded-2xl bg-nr-bg p-4 text-left text-sm"
        >
            <div class="flex justify-between">
                <span class="text-nr-muted">No. faktur</span
                ><span class="font-medium">{{ payment.invoice_number }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-nr-muted">Pelanggan</span
                ><span class="font-medium">{{ payment.customer?.name }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-nr-muted">Metode</span
                ><span class="font-medium">{{
                    paymentMethodLabel[payment.payment_method]
                }}</span>
            </div>
            <hr class="border-nr-border" />
            <div
                v-for="item in payment.items"
                :key="item.id"
                class="flex justify-between gap-3"
            >
                <span class="text-nr-muted"
                    >{{ item.product?.name }} ×{{ item.quantity }}</span
                >
                <span class="font-medium">{{ rupiah(item.subtotal) }}</span>
            </div>
            <div
                v-if="payment.discount_amount > 0"
                class="flex justify-between"
            >
                <span class="text-nr-muted">Diskon voucher</span
                ><span class="font-medium"
                    >-{{ rupiah(payment.discount_amount) }}</span
                >
            </div>
            <hr class="border-nr-border" />
            <div class="flex justify-between text-base">
                <span class="font-medium">Total</span
                ><span class="font-semibold">{{
                    rupiah(payment.total_amount)
                }}</span>
            </div>
        </div>
        <div class="grid w-full grid-cols-2 gap-3">
            <NrButton variant="outline" @click="print"
                ><Printer class="h-4 w-4" /> Cetak Struk</NrButton
            >
            <NrButton @click="open = false">Selesai</NrButton>
        </div>
    </NrModal>
</template>
