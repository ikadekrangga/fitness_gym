<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    LayoutGrid,
    LogOut,
    Package,
    ReceiptText,
    ScanLine,
    ShoppingCart,
    SlidersHorizontal,
    Users,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import NrAvatar from '@/components/nr/NrAvatar.vue';
import NrConfirm from '@/components/nr/NrConfirm.vue';
import NrLogo from '@/components/nr/NrLogo.vue';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { logout } from '@/routes';
import type { User } from '@/types';

const page = usePage();
const user = computed(() => page.props.auth.user as User);
const { isCurrentOrParentUrl } = useCurrentUrl();

// Master data first (Pelanggan, Produk), then daily operations.
const menu = [
    { label: 'Dasbor', href: '/dashboard', icon: LayoutGrid },
    { label: 'Pelanggan', href: '/customers', icon: Users },
    { label: 'Produk', href: '/products', icon: Package },
    { label: 'Presensi', href: '/check-in', icon: ScanLine },
    { label: 'Kasir', href: '/cashier', icon: ShoppingCart },
    {
        label: 'Riwayat Transaksi',
        href: '/purchase-history',
        icon: ReceiptText,
    },
];

const confirmLogout = ref(false);
const loggingOut = ref(false);

const doLogout = () => {
    loggingOut.value = true;
    router.post(
        logout.url(),
        {},
        { onFinish: () => (loggingOut.value = false) },
    );
};

const itemClass = (href: string) => [
    'flex h-[42px] items-center gap-3 rounded-xl px-3 text-sm transition',
    isCurrentOrParentUrl(href)
        ? 'bg-nr-green-300 font-medium text-nr-ink'
        : 'text-white/70 hover:bg-white/5 hover:text-white',
];
</script>

<template>
    <aside
        class="sticky top-0 flex h-screen w-[260px] shrink-0 flex-col bg-nr-ink px-6 pt-7 pb-6 text-white"
    >
        <Link href="/dashboard"><NrLogo subtitle="Sistem Manajemen" /></Link>

        <nav class="mt-8 flex flex-col gap-1">
            <span class="mb-1 text-xs tracking-wide text-white/50 uppercase"
                >Menu Utama</span
            >
            <Link
                v-for="item in menu"
                :key="item.href"
                :href="item.href"
                :class="itemClass(item.href)"
            >
                <component :is="item.icon" class="h-5 w-5" />
                {{ item.label }}
            </Link>
        </nav>

        <div class="mt-auto flex flex-col gap-1">
            <Link href="/settings" :class="itemClass('/settings')">
                <SlidersHorizontal class="h-5 w-5" />
                Pengaturan
            </Link>
            <button
                type="button"
                :class="itemClass('/__logout')"
                @click="confirmLogout = true"
            >
                <LogOut class="h-5 w-5" />
                Keluar
            </button>
            <div
                class="mt-3 flex items-center gap-3 rounded-2xl bg-nr-ink-soft p-3"
            >
                <NrAvatar :name="user.name" :size="40" tone="pastel" />
                <div class="flex min-w-0 flex-col">
                    <span class="truncate text-sm font-medium">{{
                        user.name
                    }}</span>
                    <span class="text-xs text-white/60 capitalize">{{
                        user.role === 'staff' ? 'Staf' : 'Admin'
                    }}</span>
                </div>
            </div>
        </div>

        <NrConfirm
            v-model:open="confirmLogout"
            :icon="LogOut"
            title="Keluar dari akun?"
            message="Anda perlu masuk kembali untuk mengakses sistem NR Gym."
            confirm-label="Keluar"
            :loading="loggingOut"
            @confirm="doLogout"
        />
    </aside>
</template>
