<script setup lang="ts">
import AdminSidebar from '@/components/admin/AdminSidebar.vue';
import { Toaster } from '@/components/ui/sonner';
</script>

<template>
    <div class="flex min-h-screen bg-nr-bg font-sans text-nr-ink">
        <AdminSidebar />
        <main class="flex min-w-0 flex-1 flex-col gap-6 px-10 py-8">
            <slot />
        </main>
        <Toaster position="top-right" rich-colors />
    </div>
</template>
