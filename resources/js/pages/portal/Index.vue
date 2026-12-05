<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { onMounted, ref } from 'vue';
import { getCsrfToken } from '@/lib/utils';
import { logout } from '@/routes';

/**
 * Minimal member portal: membership status and limited-quota vouchers.
 * Data comes from /api/portal/* (scoped to the signed-in member).
 * The full Figma portal (Promo, Voucher Saya, Profil) builds on these endpoints.
 */
interface Membership {
    id: number;
    status: string;
    start_date: string;
    end_date: string;
    days_remaining: number;
    product?: { name: string };
}

interface Voucher {
    id: number;
    code: string;
    name: string;
    description: string | null;
    quota: number;
    remaining_quota: number;
    valid_until: string;
    claim_state: 'available' | 'claimed' | 'sold_out' | 'out_of_stock';
}

const membership = ref<Membership | null>(null);
const coveredUntil = ref<string | null>(null);
const vouchers = ref<Voucher[]>([]);
const isLoading = ref(true);
const message = ref('');

const formatDate = (value: string | null) =>
    value
        ? new Date(value).toLocaleDateString('id-ID', {
              day: '2-digit',
              month: 'long',
              year: 'numeric',
          })
        : '-';

const stateLabel: Record<Voucher['claim_state'], string> = {
    available: 'Klaim Voucher',
    claimed: 'Sudah diklaim',
    sold_out: 'Kuota Habis',
    out_of_stock: 'Stok Promo Habis',
};

const load = async () => {
    isLoading.value = true;

    try {
        const headers = { Accept: 'application/json' };
        const [membershipRes, voucherRes] = await Promise.all([
            fetch('/api/portal/membership', { headers }),
            fetch('/api/portal/vouchers', { headers }),
        ]);
        const membershipData = await membershipRes.json();
        const voucherData = await voucherRes.json();

        membership.value = membershipData.data?.current ?? null;
        coveredUntil.value = membershipData.data?.covered_until ?? null;
        vouchers.value = voucherData.data ?? [];
    } finally {
        isLoading.value = false;
    }
};

const claim = async (voucher: Voucher) => {
    const res = await fetch(`/api/portal/vouchers/${voucher.code}/claim`, {
        method: 'POST',
        headers: {
            Accept: 'application/json',
            'X-CSRF-TOKEN': getCsrfToken(),
        },
    });
    const result = await res.json();
    message.value = result.success
        ? `Voucher ${voucher.code} berhasil diklaim. Tunjukkan kode ini di kasir.`
        : result.message;

    await load();
};

onMounted(load);
</script>

<template>
    <Head title="Portal Member" />

    <div class="min-h-screen bg-zinc-950 px-6 py-10 text-zinc-100">
        <div class="mx-auto flex max-w-5xl flex-col gap-8">
            <header class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold">Portal Member NR Gym</h1>
                    <p class="text-sm text-zinc-400">
                        Masa aktif keanggotaan dan voucher promo Anda.
                    </p>
                </div>
                <Link
                    :href="logout()"
                    as="button"
                    class="rounded-xl border border-zinc-800 px-4 py-2 text-sm hover:bg-zinc-900"
                >
                    Keluar
                </Link>
            </header>

            <p v-if="isLoading" class="text-sm text-zinc-400">Memuat data...</p>

            <template v-else>
                <section
                    class="rounded-2xl border border-zinc-800 bg-zinc-900 p-6"
                >
                    <h2 class="text-sm tracking-wider text-zinc-400 uppercase">
                        Keanggotaan
                    </h2>
                    <div v-if="membership" class="mt-3">
                        <p class="text-2xl font-bold">
                            {{ membership.product?.name }}
                        </p>
                        <p class="text-sm text-zinc-400">
                            Berlaku {{ formatDate(membership.start_date) }} –
                            {{ formatDate(membership.end_date) }} · sisa
                            {{ membership.days_remaining }} hari
                        </p>
                        <p
                            v-if="
                                coveredUntil &&
                                coveredUntil !== membership.end_date
                            "
                            class="mt-1 text-xs text-zinc-500"
                        >
                            Termasuk perpanjangan hingga
                            {{ formatDate(coveredUntil) }}
                        </p>
                    </div>
                    <p v-else class="mt-3 text-sm text-zinc-400">
                        Anda belum memiliki membership aktif. Silakan datang ke
                        kasir NR Gym untuk mendaftar.
                    </p>
                </section>

                <section class="flex flex-col gap-4">
                    <h2 class="text-lg font-semibold">Promo & Voucher</h2>
                    <p
                        v-if="message"
                        class="rounded-xl border border-zinc-800 bg-zinc-900 p-3 text-sm"
                    >
                        {{ message }}
                    </p>
                    <p
                        v-if="vouchers.length === 0"
                        class="text-sm text-zinc-400"
                    >
                        Belum ada promo yang bisa diklaim.
                    </p>
                    <div class="grid gap-4 md:grid-cols-3">
                        <article
                            v-for="voucher in vouchers"
                            :key="voucher.id"
                            class="flex flex-col gap-3 rounded-2xl border border-zinc-800 bg-zinc-900 p-5"
                        >
                            <span
                                class="text-xs font-semibold text-[#a3e635]"
                                >{{ voucher.code }}</span
                            >
                            <h3 class="font-semibold">{{ voucher.name }}</h3>
                            <p class="text-sm text-zinc-400">
                                {{ voucher.description }}
                            </p>
                            <p class="text-xs text-zinc-500">
                                Tersisa {{ voucher.remaining_quota }} dari
                                {{ voucher.quota }} · s/d
                                {{ formatDate(voucher.valid_until) }}
                            </p>
                            <button
                                type="button"
                                :disabled="voucher.claim_state !== 'available'"
                                class="mt-auto rounded-xl bg-[#a3e635] px-4 py-2 text-sm font-semibold text-black disabled:cursor-not-allowed disabled:bg-zinc-800 disabled:text-zinc-500"
                                @click="claim(voucher)"
                            >
                                {{ stateLabel[voucher.claim_state] }}
                            </button>
                        </article>
                    </div>
                </section>
            </template>
        </div>
    </div>
</template>
