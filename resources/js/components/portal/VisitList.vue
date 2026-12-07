<script setup lang="ts">
import { Clock } from 'lucide-vue-next';
import NrBadge from '@/components/nr/NrBadge.vue';
import NrEmpty from '@/components/nr/NrEmpty.vue';
import { formatTime } from '@/lib/format';
import type { Visit } from '@/types/models';

defineProps<{ visits: Visit[] }>();

const day = (value: string) =>
    new Date(value).toLocaleDateString('id-ID', {
        weekday: 'long',
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    });
</script>

<template>
    <NrEmpty v-if="visits.length === 0" message="Belum ada kunjungan." />
    <div
        v-for="(visit, index) in visits"
        :key="visit.id"
        :class="[
            'flex items-center gap-3 py-2.5',
            index > 0 && 'border-t border-nr-border',
        ]"
    >
        <span
            class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-nr-green-100 text-nr-green-700"
            ><Clock class="h-4 w-4"
        /></span>
        <span class="flex flex-1 flex-col">
            <span class="text-sm font-medium">{{
                day(visit.check_in_time)
            }}</span>
            <span class="text-xs text-nr-muted"
                >Masuk {{ formatTime(visit.check_in_time) }} · dicatat
                {{ visit.recorded_by ?? 'petugas' }}</span
            >
        </span>
        <NrBadge>Hadir</NrBadge>
    </div>
</template>
