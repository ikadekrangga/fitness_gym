<script setup lang="ts">
import { onMounted, ref } from 'vue';
import NrButton from '@/components/nr/NrButton.vue';
import NrModal from '@/components/nr/NrModal.vue';
import { useApi } from '@/composables/useApi';
import { rupiah } from '@/lib/format';
import type { Product } from '@/types/models';

const open = defineModel<boolean>('open', { default: false });
const api = useApi();
const packages = ref<Product[]>([]);
const chosen = ref<number | null>(null);

onMounted(async () => {
    try {
        packages.value = (await api.get<Product[]>('portal/packages')).data;
        chosen.value =
            packages.value.find((p) => p.duration === 30)?.id ??
            packages.value[0]?.id ??
            null;
    } catch {
        packages.value = [];
    }
});
</script>

<template>
    <NrModal v-model:open="open">
        <div class="flex flex-col gap-1">
            <h2 class="nr-h2">Perpanjang Keanggotaan</h2>
            <p class="text-sm text-nr-muted">
                Pilih paket, lalu selesaikan pembayaran di kasir NR Gym saat
                Anda datang.
            </p>
        </div>
        <button
            v-for="p in packages"
            :key="p.id"
            type="button"
            :class="[
                'flex items-center gap-3 rounded-2xl border px-4 py-3.5 text-left',
                chosen === p.id
                    ? 'border-nr-green-700 bg-nr-green-50'
                    : 'border-nr-border',
            ]"
            @click="chosen = p.id"
        >
            <span
                :class="[
                    'h-4.5 w-4.5 rounded-full border',
                    chosen === p.id
                        ? 'border-[5px] border-nr-green-700'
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
        <p class="rounded-xl bg-nr-green-50 p-3 text-xs text-nr-muted">
            Tunjukkan pilihan ini ke petugas kasir. Periode baru otomatis
            dimulai setelah masa aktif sekarang berakhir.
        </p>
        <div class="flex justify-end">
            <NrButton @click="open = false">Mengerti</NrButton>
        </div>
    </NrModal>
</template>
