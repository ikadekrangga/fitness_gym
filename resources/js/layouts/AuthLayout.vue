<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ScanLine, Users, Wallet } from 'lucide-vue-next';
import NrLogo from '@/components/nr/NrLogo.vue';

/** Split layout from the Figma "Auth / Masuk" screen: brand panel left, form right. */
const { title = '', description = '' } = defineProps<{
    title?: string;
    description?: string;
}>();

const highlights = [
    { icon: Users, value: 'Member', label: 'data pelanggan terpusat' },
    { icon: ScanLine, value: 'Presensi', label: 'check-in cepat' },
    { icon: Wallet, value: 'Kasir', label: 'transaksi tercatat' },
];
</script>

<template>
    <Head :title="title" />
    <div class="flex min-h-screen bg-nr-surface font-sans text-nr-ink">
        <aside
            class="relative hidden w-[660px] shrink-0 flex-col overflow-hidden rounded-r-[32px] bg-nr-green-200 p-16 lg:flex"
        >
            <span
                class="absolute -top-24 right-0 h-72 w-72 rounded-full bg-nr-green-50"
            />
            <span
                class="absolute -right-20 -bottom-24 h-[420px] w-[420px] rounded-full bg-nr-green-300"
            />
            <Link href="/" class="relative"><NrLogo dark :size="40" /></Link>
            <div class="relative mt-auto flex flex-col gap-4">
                <h1 class="text-[44px] leading-[1.1] font-bold tracking-tight">
                    Kelola gym lebih rapi,<br />tanpa catatan manual.
                </h1>
                <p class="max-w-md text-base text-nr-muted">
                    Presensi member, keanggotaan, kasir suplemen, dan laporan
                    keuangan NR Gym dalam satu sistem yang mudah dipakai.
                </p>
                <div class="mt-4 grid max-w-md grid-cols-3 gap-3">
                    <div
                        v-for="item in highlights"
                        :key="item.value"
                        class="flex flex-col gap-2 rounded-2xl bg-nr-surface p-4"
                    >
                        <component
                            :is="item.icon"
                            class="h-4 w-4 text-nr-green-700"
                        />
                        <span class="text-base font-semibold">{{
                            item.value
                        }}</span>
                        <span class="text-xs text-nr-muted">{{
                            item.label
                        }}</span>
                    </div>
                </div>
            </div>
        </aside>

        <main
            class="flex flex-1 flex-col items-center justify-center px-6 py-12"
        >
            <div class="flex w-full max-w-[400px] flex-col gap-6">
                <Link href="/" class="lg:hidden"><NrLogo /></Link>
                <div class="flex flex-col gap-2">
                    <h2 class="nr-h1">{{ title }}</h2>
                    <p v-if="description" class="text-sm text-nr-muted">
                        {{ description }}
                    </p>
                </div>
                <slot />
            </div>
            <p class="mt-auto pt-10 text-xs text-nr-subtle">
                © {{ new Date().getFullYear() }} NR Gym · Sistem Informasi
                Manajemen Gym &amp; Membership
            </p>
        </main>
    </div>
</template>
