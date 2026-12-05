<script setup lang="ts">
import { onClickOutside } from '@vueuse/core';
import { Bell, CalendarClock, Package, ReceiptText } from 'lucide-vue-next';
import { computed, onMounted, ref } from 'vue';
import NrIconChip from '@/components/nr/NrIconChip.vue';
import { useApi } from '@/composables/useApi';
import { formatDateTime } from '@/lib/format';
import type { AppNotification } from '@/types/models';

const api = useApi();
const open = ref(false);
const items = ref<AppNotification[]>([]);
const root = ref<HTMLElement | null>(null);

const unread = computed(() => items.value.filter((n) => !n.read_at).length);

const visual = (type: string) =>
    ({
        low_stock: { icon: Package, tone: 'danger' as const },
        memberships_expiring: { icon: CalendarClock, tone: 'warning' as const },
    })[type] ?? { icon: ReceiptText, tone: 'success' as const };

const load = async () => {
    try {
        items.value = (
            await api.get<AppNotification[]>('notifications', { per_page: 10 })
        ).data;
    } catch {
        items.value = [];
    }
};

const markAll = async () => {
    try {
        await api.post('notifications/read-all');
        await load();
    } catch (error) {
        api.notifyError(error);
    }
};

onClickOutside(root, () => (open.value = false));
onMounted(load);
</script>

<template>
    <div ref="root" class="relative">
        <button
            type="button"
            class="relative inline-flex h-11 w-11 items-center justify-center rounded-xl border border-nr-border bg-nr-surface text-nr-ink hover:bg-nr-bg"
            aria-label="Notifikasi"
            @click="open = !open"
        >
            <Bell class="h-5 w-5" />
            <span
                v-if="unread"
                class="absolute top-2.5 right-2.5 h-2 w-2 rounded-full bg-nr-danger"
            />
        </button>

        <div
            v-if="open"
            class="absolute right-0 z-40 mt-2 flex w-[380px] flex-col gap-1 rounded-2xl border border-nr-border bg-nr-surface p-4 shadow-[0_16px_40px_rgba(0,0,0,0.12)]"
        >
            <div class="flex items-center justify-between px-2 pb-2">
                <span class="nr-h3">Notifikasi</span>
                <button
                    v-if="unread"
                    type="button"
                    class="text-xs text-nr-green-700"
                    @click="markAll"
                >
                    Tandai dibaca
                </button>
            </div>
            <p
                v-if="items.length === 0"
                class="px-2 py-4 text-sm text-nr-muted"
            >
                Belum ada notifikasi.
            </p>
            <div
                v-for="item in items"
                :key="item.id"
                :class="[
                    'flex gap-3 rounded-xl p-2',
                    !item.read_at && 'bg-nr-green-50',
                ]"
            >
                <NrIconChip
                    :icon="visual(item.type).icon"
                    :tone="visual(item.type).tone"
                    :size="36"
                />
                <div class="flex min-w-0 flex-col gap-0.5">
                    <span class="text-sm font-medium text-nr-ink">{{
                        item.title
                    }}</span>
                    <span class="text-xs text-nr-muted"
                        >{{ item.message }} ·
                        {{ formatDateTime(item.created_at) }}</span
                    >
                </div>
            </div>
        </div>
    </div>
</template>
