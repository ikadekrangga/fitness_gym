<script setup lang="ts">
import { ReceiptText } from 'lucide-vue-next';
import NrBadge from '@/components/nr/NrBadge.vue';
import NrEmpty from '@/components/nr/NrEmpty.vue';
import { formatDateTime, paymentMethodLabel, rupiah } from '@/lib/format';
import type { Payment } from '@/types/models';

defineProps<{ payments: Payment[]; showDate?: boolean }>();
</script>

<template>
    <NrEmpty v-if="payments.length === 0" message="Belum ada transaksi." />
    <div
        v-for="(payment, index) in payments"
        :key="payment.id"
        :class="[
            'flex items-center gap-3 py-2.5',
            index > 0 && 'border-t border-nr-border',
        ]"
    >
        <span
            class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-nr-green-100 text-nr-green-700"
            ><ReceiptText class="h-4 w-4"
        /></span>
        <span class="flex flex-1 flex-col">
            <span class="text-sm font-medium">{{
                payment.items?.map((i) => i.product?.name).join(', ')
            }}</span>
            <span class="text-xs text-nr-muted"
                >{{ payment.invoice_number }} ·
                {{ paymentMethodLabel[payment.payment_method] }}
                <template v-if="showDate && payment.paid_at">
                    · {{ formatDateTime(payment.paid_at) }}</template
                ></span
            >
        </span>
        <span class="text-sm font-semibold">{{
            rupiah(payment.total_amount)
        }}</span>
        <NrBadge :tone="payment.status === 'paid' ? 'success' : 'danger'">{{
            payment.status === 'paid' ? 'Lunas' : 'Dibatalkan'
        }}</NrBadge>
    </div>
</template>
