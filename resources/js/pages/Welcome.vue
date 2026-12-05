<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    ArrowRight,
    Calendar,
    Check,
    Clock,
    Dumbbell,
    Lock,
    Mail,
    MapPin,
    Package,
    Phone,
    ScanLine,
    ShoppingCart,
    TrendingUp,
} from 'lucide-vue-next';
import { computed } from 'vue';
import NrButton from '@/components/nr/NrButton.vue';
import NrLogo from '@/components/nr/NrLogo.vue';
import { productTypeLabel, rupiah } from '@/lib/format';
import type { User } from '@/types';
import type { Product } from '@/types/models';

const props = withDefaults(
    defineProps<{
        canRegister?: boolean;
        packages?: Product[];
        products?: Product[];
        memberCount?: number;
    }>(),
    {
        canRegister: true,
        packages: () => [],
        products: () => [],
        memberCount: 0,
    },
);

const user = computed(() => usePage().props.auth?.user as User | null);
const home = computed(() =>
    user.value?.role === 'customer' ? '/portal' : '/dashboard',
);

const menu = [
    { label: 'Profil', href: '#profil' },
    { label: 'Fasilitas', href: '#fasilitas' },
    { label: 'Paket', href: '#paket' },
    { label: 'Produk', href: '#produk' },
    { label: 'Kontak', href: '#kontak' },
];

const info = [
    { icon: Clock, label: 'Senin – Jumat', value: '06.00 – 22.00 WIB' },
    { icon: Calendar, label: 'Sabtu – Minggu', value: '07.00 – 20.00 WIB' },
    {
        icon: MapPin,
        label: 'Lokasi',
        value: 'Jl. Raya Rungkut No. 12, Surabaya',
    },
    { icon: Phone, label: 'Telepon / WhatsApp', value: '0812-3456-7890' },
];

const facilities = [
    {
        icon: Dumbbell,
        title: 'Area Beban Bebas',
        text: 'Dumbbell 2–40 kg, barbel, dan rak squat.',
    },
    {
        icon: TrendingUp,
        title: 'Area Kardio',
        text: 'Treadmill, sepeda statis, dan rowing machine.',
    },
    {
        icon: Lock,
        title: 'Loker & Ruang Ganti',
        text: 'Loker harian, kamar mandi, dan sewa handuk.',
    },
    {
        icon: ShoppingCart,
        title: 'Kasir & Suplemen',
        text: 'Whey protein, creatine, dan minuman isotonik.',
    },
];

const perks = (p: Product): string[] => {
    const days = p.duration ?? 0;

    if (days <= 1) {
        return ['Akses 1 hari penuh', 'Loker harian', 'Tanpa pendaftaran'];
    }

    if (days <= 7) {
        return [`Akses ${days} hari`, 'Loker harian', 'Riwayat kunjungan'];
    }

    if (days <= 31) {
        return [`Akses ${days} hari`, 'Portal member', 'Promo khusus member'];
    }

    return [`Akses ${days} hari`, 'Harga lebih hemat', 'Prioritas promo'];
};
const popularId = computed(
    () => props.packages.find((p) => p.duration === 30)?.id,
);
</script>

<template>
    <Head title="NR Gym · Latihan lebih teratur" />

    <div class="min-h-screen bg-nr-surface font-sans text-nr-ink">
        <header
            class="sticky top-0 z-20 border-b border-nr-border/60 bg-nr-surface/90 backdrop-blur"
        >
            <div
                class="mx-auto flex h-[76px] max-w-[1440px] items-center justify-between px-20"
            >
                <NrLogo dark :size="36" />
                <nav class="flex items-center gap-8 text-sm text-nr-muted">
                    <a
                        v-for="item in menu"
                        :key="item.href"
                        :href="item.href"
                        class="hover:text-nr-ink"
                        >{{ item.label }}</a
                    >
                </nav>
                <div class="flex items-center gap-3">
                    <Link v-if="user" :href="home"
                        ><NrButton
                            ><ArrowRight class="h-4 w-4" /> Buka
                            Aplikasi</NrButton
                        ></Link
                    >
                    <template v-else>
                        <Link href="/login"
                            ><NrButton variant="outline">Masuk</NrButton></Link
                        >
                        <Link v-if="canRegister" href="/register"
                            ><NrButton
                                ><ArrowRight class="h-4 w-4" /> Daftar
                                Member</NrButton
                            ></Link
                        >
                    </template>
                </div>
            </div>
        </header>

        <section
            id="profil"
            class="mx-auto grid max-w-[1440px] grid-cols-2 items-center gap-16 px-20 py-20"
        >
            <div class="flex flex-col gap-6">
                <span
                    class="inline-flex w-fit items-center gap-2 rounded-full bg-nr-green-100 px-3 py-1.5 text-xs font-medium text-nr-green-700"
                >
                    <span class="h-1.5 w-1.5 rounded-full bg-current" /> Buka
                    hari ini · 06.00–22.00
                </span>
                <h1 class="text-[56px] leading-[1.05] font-bold tracking-tight">
                    Latihan lebih teratur,<br />progres lebih terukur.
                </h1>
                <p class="max-w-lg text-base text-nr-muted">
                    NR Gym menyediakan area latihan lengkap, paket keanggotaan
                    fleksibel, dan suplemen pendukung. Cek jadwal, harga paket,
                    dan produk tanpa harus datang langsung.
                </p>
                <div class="flex gap-3">
                    <a href="#paket"
                        ><NrButton
                            ><ArrowRight class="h-4 w-4" /> Lihat Paket
                            Membership</NrButton
                        ></a
                    >
                    <a href="#kontak"
                        ><NrButton variant="outline"
                            ><Phone class="h-4 w-4" /> Hubungi Kami</NrButton
                        ></a
                    >
                </div>
                <div class="mt-4 flex gap-12">
                    <div class="flex flex-col">
                        <span class="text-[28px] font-semibold"
                            >{{ memberCount }}+</span
                        ><span class="text-xs text-nr-muted"
                            >member terdaftar</span
                        >
                    </div>
                    <div class="flex flex-col">
                        <span class="text-[28px] font-semibold">30+</span
                        ><span class="text-xs text-nr-muted">alat latihan</span>
                    </div>
                    <div class="flex flex-col">
                        <span class="text-[28px] font-semibold">16 jam</span
                        ><span class="text-xs text-nr-muted"
                            >operasional per hari</span
                        >
                    </div>
                </div>
            </div>
            <div
                class="relative flex h-[480px] items-center justify-center overflow-hidden rounded-[28px] bg-nr-green-300"
            >
                <span
                    class="absolute -top-16 -right-16 h-80 w-80 rounded-full bg-nr-green-200"
                />
                <span
                    class="absolute -bottom-28 -left-16 h-72 w-72 rounded-full bg-nr-green-400"
                />
                <Dumbbell
                    class="relative h-32 w-32 text-nr-ink"
                    stroke-width="1.6"
                />
                <div
                    class="absolute top-8 left-8 flex items-center gap-3 rounded-2xl bg-nr-surface px-4 py-3 shadow-sm"
                >
                    <span
                        class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-nr-green-100 text-nr-green-700"
                        ><ScanLine class="h-4 w-4"
                    /></span>
                    <span class="flex flex-col"
                        ><span class="text-xs text-nr-muted">Paket mulai</span
                        ><span class="text-sm font-semibold">{{
                            rupiah(packages[0]?.price ?? 0)
                        }}</span></span
                    >
                </div>
                <div
                    class="absolute right-8 bottom-8 flex items-center gap-3 rounded-2xl bg-nr-surface px-4 py-3 shadow-sm"
                >
                    <span
                        class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-nr-ink text-white"
                        ><Clock class="h-4 w-4"
                    /></span>
                    <span class="flex flex-col"
                        ><span class="text-xs text-nr-muted">Jam ramai</span
                        ><span class="text-sm font-semibold"
                            >17.00 – 19.00</span
                        ></span
                    >
                </div>
            </div>
        </section>

        <section class="bg-nr-ink text-white">
            <div
                class="mx-auto grid max-w-[1440px] grid-cols-4 gap-6 px-20 py-8"
            >
                <div
                    v-for="item in info"
                    :key="item.label"
                    class="flex items-center gap-3"
                >
                    <span
                        class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-white/10"
                        ><component :is="item.icon" class="h-4 w-4"
                    /></span>
                    <span class="flex flex-col"
                        ><span class="text-xs text-white/60">{{
                            item.label
                        }}</span
                        ><span class="text-sm font-medium">{{
                            item.value
                        }}</span></span
                    >
                </div>
            </div>
        </section>

        <section
            id="fasilitas"
            class="mx-auto flex max-w-[1440px] flex-col gap-8 px-20 py-20"
        >
            <div class="flex flex-col gap-2">
                <span
                    class="text-xs font-medium tracking-wider text-nr-green-700 uppercase"
                    >Fasilitas</span
                >
                <h2 class="text-[30px] font-semibold tracking-tight">
                    Semua yang kamu butuhkan untuk latihan
                </h2>
                <p class="max-w-xl text-nr-muted">
                    Area latihan terpisah, peralatan terawat, dan layanan
                    pendukung untuk kenyamanan member.
                </p>
            </div>
            <div class="grid grid-cols-4 gap-5">
                <div
                    v-for="f in facilities"
                    :key="f.title"
                    class="flex flex-col gap-3 rounded-2xl bg-nr-bg p-6"
                >
                    <span
                        class="inline-flex h-11 w-11 items-center justify-center rounded-xl bg-nr-green-300"
                        ><component :is="f.icon" class="h-5 w-5"
                    /></span>
                    <span class="nr-h3">{{ f.title }}</span>
                    <span class="text-sm text-nr-muted">{{ f.text }}</span>
                </div>
            </div>
        </section>

        <section id="paket" class="bg-nr-bg">
            <div class="mx-auto flex max-w-[1440px] flex-col gap-8 px-20 py-20">
                <div class="flex flex-col gap-2">
                    <span
                        class="text-xs font-medium tracking-wider text-nr-green-700 uppercase"
                        >Paket Membership</span
                    >
                    <h2 class="text-[30px] font-semibold tracking-tight">
                        Pilih paket sesuai ritme latihanmu
                    </h2>
                    <p class="text-nr-muted">
                        Harga sudah termasuk akses seluruh area latihan dan
                        loker harian.
                    </p>
                </div>
                <div class="grid grid-cols-4 gap-5">
                    <div
                        v-for="p in packages"
                        :key="p.id"
                        :class="[
                            'flex flex-col gap-5 rounded-2xl p-7',
                            p.id === popularId
                                ? 'bg-nr-ink text-white'
                                : 'nr-card',
                        ]"
                    >
                        <div class="flex items-center justify-between">
                            <span class="font-semibold">{{ p.name }}</span>
                            <span
                                v-if="p.id === popularId"
                                class="rounded-full bg-nr-green-300 px-2.5 py-1 text-xs font-medium text-nr-ink"
                                >Paling populer</span
                            >
                        </div>
                        <div class="flex items-baseline gap-2">
                            <span class="text-[28px] font-semibold">{{
                                rupiah(p.price)
                            }}</span>
                            <span
                                :class="[
                                    'text-sm',
                                    p.id === popularId
                                        ? 'text-white/60'
                                        : 'text-nr-muted',
                                ]"
                                >/ {{ p.duration }} hari</span
                            >
                        </div>
                        <ul class="flex flex-col gap-2.5 text-sm">
                            <li
                                v-for="perk in perks(p)"
                                :key="perk"
                                class="flex items-center gap-2"
                            >
                                <Check class="h-4 w-4" /> {{ perk }}
                            </li>
                        </ul>
                        <Link
                            :href="canRegister ? '/register' : '/login'"
                            class="mt-auto"
                        >
                            <NrButton
                                :variant="
                                    p.id === popularId ? 'secondary' : 'outline'
                                "
                                block
                                >Pilih Paket</NrButton
                            >
                        </Link>
                    </div>
                </div>
            </div>
        </section>

        <section
            id="produk"
            class="mx-auto flex max-w-[1440px] flex-col gap-8 px-20 py-20"
        >
            <div class="flex flex-col gap-2">
                <span
                    class="text-xs font-medium tracking-wider text-nr-green-700 uppercase"
                    >Produk</span
                >
                <h2 class="text-[30px] font-semibold tracking-tight">
                    Suplemen &amp; minuman tersedia di kasir
                </h2>
            </div>
            <div class="grid grid-cols-4 gap-5">
                <div
                    v-for="p in products"
                    :key="p.id"
                    class="nr-card flex flex-col gap-3 p-4"
                >
                    <div
                        class="flex h-36 items-center justify-center rounded-xl bg-nr-green-100"
                    >
                        <Package class="h-8 w-8 text-nr-green-700" />
                    </div>
                    <span class="text-xs text-nr-muted">{{
                        productTypeLabel[p.type]
                    }}</span>
                    <span class="nr-h3">{{ p.name }}</span>
                    <span class="text-sm">{{ rupiah(p.price) }}</span>
                </div>
            </div>
        </section>

        <section id="kontak" class="bg-nr-bg">
            <div class="mx-auto flex max-w-[1440px] flex-col gap-8 px-20 py-20">
                <div class="flex flex-col gap-2">
                    <span
                        class="text-xs font-medium tracking-wider text-nr-green-700 uppercase"
                        >Kontak &amp; Lokasi</span
                    >
                    <h2 class="text-[30px] font-semibold tracking-tight">
                        Datang langsung atau hubungi kami
                    </h2>
                </div>
                <div class="grid grid-cols-[2fr_1fr] gap-5">
                    <a
                        href="https://maps.google.com/?q=Jl.+Raya+Rungkut+No.+12+Surabaya"
                        target="_blank"
                        rel="noopener"
                        class="flex h-80 flex-col items-center justify-center gap-3 rounded-2xl bg-nr-green-200"
                    >
                        <span
                            class="inline-flex h-14 w-14 items-center justify-center rounded-2xl bg-nr-ink text-white"
                            ><MapPin class="h-6 w-6"
                        /></span>
                        <span class="font-semibold"
                            >NR Gym · Rungkut, Surabaya</span
                        >
                        <span class="text-xs text-nr-muted"
                            >Buka di Google Maps</span
                        >
                    </a>
                    <div class="nr-card flex flex-col gap-5 p-6">
                        <div
                            v-for="item in [
                                {
                                    icon: MapPin,
                                    label: 'Alamat',
                                    value: 'Jl. Raya Rungkut No. 12, Surabaya',
                                },
                                {
                                    icon: Phone,
                                    label: 'Telepon / WhatsApp',
                                    value: '0812-3456-7890',
                                },
                                {
                                    icon: Mail,
                                    label: 'Email',
                                    value: 'halo@nrgym.com',
                                },
                                {
                                    icon: Clock,
                                    label: 'Jam operasional',
                                    value: 'Sen–Jum 06.00–22.00 · Sab–Min 07.00–20.00',
                                },
                            ]"
                            :key="item.label"
                            class="flex items-start gap-3"
                        >
                            <span
                                class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-nr-green-100 text-nr-green-700"
                                ><component :is="item.icon" class="h-4 w-4"
                            /></span>
                            <span class="flex flex-col"
                                ><span class="text-xs text-nr-muted">{{
                                    item.label
                                }}</span
                                ><span class="text-sm font-medium">{{
                                    item.value
                                }}</span></span
                            >
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <footer class="bg-nr-ink text-white">
            <div
                class="mx-auto flex max-w-[1440px] items-center justify-between px-20 py-8"
            >
                <NrLogo :size="32" />
                <span class="text-xs text-white/60"
                    >© {{ new Date().getFullYear() }} NR Gym · Sistem Informasi
                    Manajemen Gym &amp; Membership</span
                >
            </div>
        </footer>
    </div>
</template>
