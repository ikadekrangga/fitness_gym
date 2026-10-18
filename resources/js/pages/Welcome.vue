<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { dashboard, login, register } from '@/routes';
import { Dumbbell, Shield, Trophy, Activity, Calendar } from 'lucide-vue-next';

withDefaults(
    defineProps<{
        canRegister: boolean;
    }>(),
    {
        canRegister: true,
    },
);
</script>

<template>
    <Head title="Selamat Datang di NR GYM">
        <link rel="preconnect" href="https://rsms.me/" />
        <link rel="stylesheet" href="https://rsms.me/inter/inter.css" />
    </Head>

    <div
        class="flex min-h-screen flex-col bg-zinc-950 text-zinc-100 selection:bg-[#a3e635] selection:text-black"
    >
        <!-- Header / Navigation -->
        <header
            class="z-10 mx-auto flex w-full max-w-7xl items-center justify-between px-6 py-6"
        >
            <div class="flex items-center gap-3">
                <img
                    src="/NRGYM-LOGO.png"
                    alt="NR GYM Logo"
                    class="h-10 w-10 object-contain"
                />
                <span class="text-lg font-extrabold tracking-wider text-zinc-50"
                    >NR_GYM</span
                >
            </div>

            <nav class="flex items-center gap-4">
                <Link
                    v-if="$page.props.auth.user"
                    :href="dashboard()"
                    class="rounded-xl bg-[#a3e635] px-5 py-2 text-sm font-bold text-black shadow-[0_0_15px_rgba(163,230,53,0.2)] transition hover:bg-[#8ecb2d]"
                >
                    Kembali Ke Dashboard
                </Link>
                <template v-else>
                    <Link
                        :href="login()"
                        class="rounded-xl px-5 py-2 text-sm font-semibold text-zinc-300 transition hover:text-white"
                    >
                        Masuk (Log In)
                    </Link>
                    <Link
                        v-if="canRegister"
                        :href="register()"
                        class="rounded-xl border border-zinc-800 bg-zinc-900/50 px-5 py-2 text-sm font-semibold text-zinc-200 transition hover:bg-zinc-900"
                    >
                        Daftar Akun
                    </Link>
                </template>
            </nav>
        </header>

        <!-- Main Hero Section -->
        <main
            class="mx-auto flex w-full max-w-7xl flex-1 flex-col items-center justify-center gap-12 px-6 py-12 lg:flex-row lg:gap-20"
        >
            <!-- Left: Hero Text -->
            <div
                class="flex max-w-xl flex-1 flex-col items-center gap-6 text-center lg:items-start lg:text-left"
            >
                <span
                    class="rounded-full border border-[#a3e635]/20 bg-[#a3e635]/10 px-3 py-1 text-[10px] font-bold tracking-widest text-[#a3e635] uppercase"
                >
                    💪 Premium Fitness Club & Training Center
                </span>

                <h1
                    class="text-4xl leading-none font-black tracking-tight text-white sm:text-5xl"
                >
                    ELEVATE YOUR MIND,<br />
                    <span
                        class="text-[#a3e635] drop-shadow-[0_0_20px_rgba(163,230,53,0.15)]"
                        >TRANSFORM</span
                    >
                    YOUR BODY.
                </h1>

                <p class="text-sm leading-relaxed text-zinc-400 sm:text-base">
                    Selamat datang di NR_GYM Fitness Center. Kelola registrasi
                    keanggotaan, monitor absensi, perpanjang membership, dan
                    pantau pendapatan Anda dalam satu sistem kasir modern yang
                    real-time dan terintegrasi.
                </p>

                <!-- Actions -->
                <div
                    class="mt-2 flex flex-wrap justify-center gap-4 lg:justify-start"
                >
                    <Link
                        v-if="$page.props.auth.user"
                        :href="dashboard()"
                        class="rounded-xl bg-[#a3e635] px-8 py-3.5 text-sm font-bold text-black shadow-[0_0_20px_rgba(163,230,53,0.25)] transition hover:bg-[#8ecb2d]"
                    >
                        Buka Dashboard Admin
                    </Link>
                    <template v-else>
                        <Link
                            :href="login()"
                            class="rounded-xl bg-[#a3e635] px-8 py-3.5 text-sm font-bold text-black shadow-[0_0_20px_rgba(163,230,53,0.25)] transition hover:bg-[#8ecb2d]"
                        >
                            Masuk Ke Sistem Kasir
                        </Link>
                        <Link
                            v-if="canRegister"
                            :href="register()"
                            class="rounded-xl border border-zinc-800 bg-zinc-900 px-8 py-3.5 text-sm font-semibold text-white transition hover:bg-zinc-800"
                        >
                            Registrasi Akun Baru
                        </Link>
                    </template>
                </div>
            </div>

            <!-- Right: Gorgeous Branded Logo Card -->
            <div
                class="group relative flex w-full max-w-sm shrink-0 items-center justify-center overflow-hidden rounded-3xl border border-zinc-800/80 bg-zinc-900/30 p-8 shadow-[0_0_50px_rgba(163,230,53,0.03)] backdrop-blur-sm sm:max-w-md"
            >
                <!-- Glowing effect background -->
                <div
                    class="bg-radial-gradient absolute -inset-10 from-[#a3e635]/5 to-transparent opacity-50 blur-3xl"
                ></div>

                <div class="relative flex flex-col items-center gap-6">
                    <img
                        src="/NRGYM-LOGO.png"
                        alt="NR GYM Premium Identity"
                        class="h-64 w-64 object-contain drop-shadow-[0_0_30px_rgba(163,230,53,0.2)] filter transition duration-500 group-hover:scale-105"
                    />

                    <div class="text-center">
                        <span
                            class="font-mono text-xs font-bold tracking-widest text-[#a3e635] uppercase"
                            >NR_GYM Fitness Center</span
                        >
                        <p
                            class="mt-1 text-[10px] tracking-wider text-zinc-500 uppercase"
                        >
                            — Hard Work Pays Off —
                        </p>
                    </div>
                </div>
            </div>
        </main>

        <!-- Features list at the bottom -->
        <footer class="border-t border-zinc-900 bg-zinc-950/80 py-10">
            <div
                class="mx-auto grid max-w-7xl grid-cols-2 gap-8 px-6 md:grid-cols-4"
            >
                <!-- Feature 1 -->
                <div class="flex flex-col gap-2">
                    <div
                        class="flex h-8 w-8 items-center justify-center rounded-lg border border-[#a3e635]/25 bg-[#a3e635]/10 text-[#a3e635]"
                    >
                        <Dumbbell class="h-4 w-4" />
                    </div>
                    <h3 class="text-sm font-bold text-white">Kelola Paket</h3>
                    <p class="text-xs text-zinc-500">
                        Kustomisasi produk & paket membership gym secara
                        terstruktur.
                    </p>
                </div>

                <!-- Feature 2 -->
                <div class="flex flex-col gap-2">
                    <div
                        class="flex h-8 w-8 items-center justify-center rounded-lg border border-[#a3e635]/25 bg-[#a3e635]/10 text-[#a3e635]"
                    >
                        <Calendar class="h-4 w-4" />
                    </div>
                    <h3 class="text-sm font-bold text-white">Smart Check-In</h3>
                    <p class="text-xs text-zinc-500">
                        Pemeriksaan instan absensi member di meja
                        kasir/resepsionis.
                    </p>
                </div>

                <!-- Feature 3 -->
                <div class="flex flex-col gap-2">
                    <div
                        class="flex h-8 w-8 items-center justify-center rounded-lg border border-[#a3e635]/25 bg-[#a3e635]/10 text-[#a3e635]"
                    >
                        <Shield class="h-4 w-4" />
                    </div>
                    <h3 class="text-sm font-bold text-white">
                        Keamanan Sanctum
                    </h3>
                    <p class="text-xs text-zinc-500">
                        Autentikasi terenkripsi aman bebas celah pencurian data
                        token.
                    </p>
                </div>

                <!-- Feature 4 -->
                <div class="flex flex-col gap-2">
                    <div
                        class="flex h-8 w-8 items-center justify-center rounded-lg border border-[#a3e635]/25 bg-[#a3e635]/10 text-[#a3e635]"
                    >
                        <Trophy class="h-4 w-4" />
                    </div>
                    <h3 class="text-sm font-bold text-white">
                        Dashboard Real-time
                    </h3>
                    <p class="text-xs text-zinc-500">
                        Monitor okupansi harian dan kalkulasi omset secara
                        instan.
                    </p>
                </div>
            </div>
        </footer>
    </div>
</template>
