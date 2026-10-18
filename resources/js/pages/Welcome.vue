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

    <div class="min-h-screen flex flex-col bg-zinc-950 text-zinc-100 selection:bg-[#a3e635] selection:text-black">
        
        <!-- Header / Navigation -->
        <header class="w-full max-w-7xl mx-auto px-6 py-6 flex items-center justify-between z-10">
            <div class="flex items-center gap-3">
                <img src="/NRGYM-LOGO.png" alt="NR GYM Logo" class="w-10 h-10 object-contain" />
                <span class="font-extrabold text-lg tracking-wider text-zinc-50">NR_GYM</span>
            </div>
            
            <nav class="flex items-center gap-4">
                <Link
                    v-if="$page.props.auth.user"
                    :href="dashboard()"
                    class="rounded-xl bg-[#a3e635] text-black hover:bg-[#8ecb2d] font-bold px-5 py-2 text-sm shadow-[0_0_15px_rgba(163,230,53,0.2)] transition"
                >
                    Kembali Ke Dashboard
                </Link>
                <template v-else>
                    <Link
                        :href="login()"
                        class="rounded-xl px-5 py-2 text-sm font-semibold text-zinc-300 hover:text-white transition"
                    >
                        Masuk (Log In)
                    </Link>
                    <Link
                        v-if="canRegister"
                        :href="register()"
                        class="rounded-xl border border-zinc-800 bg-zinc-900/50 hover:bg-zinc-900 px-5 py-2 text-sm font-semibold text-zinc-200 transition"
                    >
                        Daftar Akun
                    </Link>
                </template>
            </nav>
        </header>

        <!-- Main Hero Section -->
        <main class="flex-1 max-w-7xl w-full mx-auto px-6 flex flex-col lg:flex-row items-center justify-center gap-12 lg:gap-20 py-12">
            <!-- Left: Hero Text -->
            <div class="flex-1 flex flex-col items-center lg:items-start text-center lg:text-left gap-6 max-w-xl">
                <span class="text-[10px] tracking-widest uppercase font-bold text-[#a3e635] bg-[#a3e635]/10 border border-[#a3e635]/20 px-3 py-1 rounded-full">
                    💪 Premium Fitness Club & Training Center
                </span>
                
                <h1 class="text-4xl sm:text-5xl font-black tracking-tight leading-none text-white">
                    ELEVATE YOUR MIND,<br />
                    <span class="text-[#a3e635] drop-shadow-[0_0_20px_rgba(163,230,53,0.15)]">TRANSFORM</span> YOUR BODY.
                </h1>
                
                <p class="text-sm sm:text-base text-zinc-400 leading-relaxed">
                    Selamat datang di NR_GYM Fitness Center. Kelola registrasi keanggotaan, monitor absensi, perpanjang membership, dan pantau pendapatan Anda dalam satu sistem kasir modern yang real-time dan terintegrasi.
                </p>

                <!-- Actions -->
                <div class="flex flex-wrap gap-4 mt-2 justify-center lg:justify-start">
                    <Link 
                        v-if="$page.props.auth.user"
                        :href="dashboard()"
                        class="bg-[#a3e635] text-black hover:bg-[#8ecb2d] font-bold px-8 py-3.5 rounded-xl shadow-[0_0_20px_rgba(163,230,53,0.25)] transition text-sm"
                    >
                        Buka Dashboard Admin
                    </Link>
                    <template v-else>
                        <Link 
                            :href="login()"
                            class="bg-[#a3e635] text-black hover:bg-[#8ecb2d] font-bold px-8 py-3.5 rounded-xl shadow-[0_0_20px_rgba(163,230,53,0.25)] transition text-sm"
                        >
                            Masuk Ke Sistem Kasir
                        </Link>
                        <Link 
                            v-if="canRegister"
                            :href="register()"
                            class="bg-zinc-900 border border-zinc-800 text-white hover:bg-zinc-800 font-semibold px-8 py-3.5 rounded-xl transition text-sm"
                        >
                            Registrasi Akun Baru
                        </Link>
                    </template>
                </div>
            </div>

            <!-- Right: Gorgeous Branded Logo Card -->
            <div class="relative w-full max-w-sm sm:max-w-md shrink-0 flex items-center justify-center p-8 rounded-3xl border border-zinc-800/80 bg-zinc-900/30 backdrop-blur-sm shadow-[0_0_50px_rgba(163,230,53,0.03)] group overflow-hidden">
                <!-- Glowing effect background -->
                <div class="absolute -inset-10 bg-radial-gradient from-[#a3e635]/5 to-transparent blur-3xl opacity-50"></div>
                
                <div class="relative flex flex-col items-center gap-6">
                    <img 
                        src="/NRGYM-LOGO.png" 
                        alt="NR GYM Premium Identity" 
                        class="w-64 h-64 object-contain filter drop-shadow-[0_0_30px_rgba(163,230,53,0.2)] group-hover:scale-105 transition duration-500" 
                    />
                    
                    <div class="text-center">
                        <span class="text-xs text-[#a3e635] tracking-widest font-mono uppercase font-bold">NR_GYM Fitness Center</span>
                        <p class="text-[10px] text-zinc-500 mt-1 uppercase tracking-wider">— Hard Work Pays Off —</p>
                    </div>
                </div>
            </div>
        </main>

        <!-- Features list at the bottom -->
        <footer class="border-t border-zinc-900 bg-zinc-950/80 py-10">
            <div class="max-w-7xl mx-auto px-6 grid grid-cols-2 md:grid-cols-4 gap-8">
                <!-- Feature 1 -->
                <div class="flex flex-col gap-2">
                    <div class="w-8 h-8 rounded-lg bg-[#a3e635]/10 border border-[#a3e635]/25 flex items-center justify-center text-[#a3e635]">
                        <Dumbbell class="w-4 h-4" />
                    </div>
                    <h3 class="font-bold text-sm text-white">Kelola Paket</h3>
                    <p class="text-xs text-zinc-500">Kustomisasi produk & paket membership gym secara terstruktur.</p>
                </div>

                <!-- Feature 2 -->
                <div class="flex flex-col gap-2">
                    <div class="w-8 h-8 rounded-lg bg-[#a3e635]/10 border border-[#a3e635]/25 flex items-center justify-center text-[#a3e635]">
                        <Calendar class="w-4 h-4" />
                    </div>
                    <h3 class="font-bold text-sm text-white">Smart Check-In</h3>
                    <p class="text-xs text-zinc-500">Pemeriksaan instan absensi member di meja kasir/resepsionis.</p>
                </div>

                <!-- Feature 3 -->
                <div class="flex flex-col gap-2">
                    <div class="w-8 h-8 rounded-lg bg-[#a3e635]/10 border border-[#a3e635]/25 flex items-center justify-center text-[#a3e635]">
                        <Shield class="w-4 h-4" />
                    </div>
                    <h3 class="font-bold text-sm text-white">Keamanan Sanctum</h3>
                    <p class="text-xs text-zinc-500">Autentikasi terenkripsi aman bebas celah pencurian data token.</p>
                </div>

                <!-- Feature 4 -->
                <div class="flex flex-col gap-2">
                    <div class="w-8 h-8 rounded-lg bg-[#a3e635]/10 border border-[#a3e635]/25 flex items-center justify-center text-[#a3e635]">
                        <Trophy class="w-4 h-4" />
                    </div>
                    <h3 class="font-bold text-sm text-white">Dashboard Real-time</h3>
                    <p class="text-xs text-zinc-500">Monitor okupansi harian dan kalkulasi omset secara instan.</p>
                </div>
            </div>
        </footer>

    </div>
</template>
