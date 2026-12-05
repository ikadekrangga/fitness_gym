<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import NrAvatar from '@/components/nr/NrAvatar.vue';
import NrLogo from '@/components/nr/NrLogo.vue';
import { Toaster } from '@/components/ui/sonner';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import type { User } from '@/types';

const page = usePage();
const user = computed(() => page.props.auth.user as User);
const { isCurrentUrl } = useCurrentUrl();

const menu = [
    { label: 'Beranda', href: '/portal' },
    { label: 'Riwayat', href: '/portal#riwayat' },
    { label: 'Promo', href: '/portal/promo' },
    { label: 'Profil', href: '/portal/profile' },
];

const active = (href: string) =>
    href === '/portal/promo'
        ? isCurrentUrl('/portal/promo') || isCurrentUrl('/portal/vouchers')
        : isCurrentUrl(href);
</script>

<template>
    <div class="min-h-screen bg-nr-bg font-sans text-nr-ink">
        <header class="border-b border-nr-border bg-nr-surface">
            <div
                class="mx-auto flex h-[70px] max-w-[1440px] items-center justify-between px-20"
            >
                <Link href="/portal"><NrLogo :size="36" /></Link>
                <nav class="flex items-center gap-1">
                    <Link
                        v-for="item in menu"
                        :key="item.label"
                        :href="item.href"
                        :class="[
                            'rounded-full px-4 py-2 text-sm transition',
                            item.label !== 'Riwayat' && active(item.href)
                                ? 'bg-nr-green-100 font-medium text-nr-ink'
                                : 'text-nr-muted hover:text-nr-ink',
                        ]"
                        :preserve-scroll="item.label === 'Riwayat'"
                    >
                        {{ item.label }}
                    </Link>
                </nav>
                <Link href="/portal/profile" class="flex items-center gap-3">
                    <NrAvatar :name="user.name" :size="36" />
                    <span class="flex flex-col leading-tight">
                        <span class="text-sm font-medium">{{ user.name }}</span>
                        <span class="text-xs text-nr-muted">Member</span>
                    </span>
                </Link>
            </div>
        </header>
        <main class="mx-auto flex max-w-[1440px] flex-col gap-7 px-20 py-10">
            <slot />
        </main>
        <Toaster position="top-right" rich-colors />
    </div>
</template>
