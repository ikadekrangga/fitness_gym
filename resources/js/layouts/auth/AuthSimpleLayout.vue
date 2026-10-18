<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { home } from '@/routes';

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <div
        class="flex min-h-svh flex-col items-center justify-center gap-6 bg-zinc-950 p-6 md:p-10 text-zinc-100 selection:bg-[#a3e635] selection:text-black"
    >
        <div class="w-full max-w-sm">
            <div class="flex flex-col gap-8">
                <div class="flex flex-col items-center gap-4">
                    <Link
                        :href="home()"
                        class="flex flex-col items-center gap-3 font-medium group"
                    >
                        <img 
                            src="/NRGYM-LOGO.png" 
                            alt="NR GYM Logo" 
                            class="w-20 h-20 object-contain filter drop-shadow-[0_0_15px_rgba(163,230,53,0.15)] group-hover:scale-105 transition" 
                        />
                        <span class="sr-only">{{ title }}</span>
                    </Link>
                    <div class="space-y-2 text-center">
                        <h1 class="text-xl font-bold text-zinc-50 tracking-tight">
                            <span class="text-[#a3e635]">{{ title.split(' ')[0] }}</span> 
                            {{ title.split(' ').slice(1).join(' ') }}
                        </h1>
                        <p class="text-center text-xs text-zinc-400">
                            {{ description }}
                        </p>
                    </div>
                </div>
                
                <!-- Inner card container with glassmorphic borders -->
                <div class="p-6 rounded-2xl border border-zinc-900 bg-zinc-900/30 backdrop-blur-sm shadow-[0_0_30px_rgba(163,230,53,0.02)]">
                    <slot />
                </div>
            </div>
        </div>
    </div>
</template>
