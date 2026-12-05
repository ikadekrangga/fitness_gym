<script setup lang="ts">
import type { Component } from 'vue';
import NrButton from './NrButton.vue';
import NrIconChip from './NrIconChip.vue';
import NrModal from './NrModal.vue';

withDefaults(
    defineProps<{
        icon: Component;
        title: string;
        message: string;
        confirmLabel: string;
        tone?: 'danger' | 'success';
        loading?: boolean;
    }>(),
    { tone: 'danger' },
);

defineEmits<{ confirm: [] }>();
const open = defineModel<boolean>('open', { default: false });
</script>

<template>
    <NrModal v-model:open="open" :width="420" center>
        <NrIconChip :icon="icon" :tone="tone" />
        <div class="flex flex-col gap-1.5">
            <h2 class="nr-h2">{{ title }}</h2>
            <p class="text-sm text-nr-muted">{{ message }}</p>
        </div>
        <div class="grid w-full grid-cols-2 gap-3">
            <NrButton variant="outline" @click="open = false">Batal</NrButton>
            <NrButton
                :variant="tone === 'danger' ? 'danger' : 'primary'"
                :loading="loading"
                @click="$emit('confirm')"
            >
                {{ confirmLabel }}
            </NrButton>
        </div>
    </NrModal>
</template>
