<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{
    page: number;
    lastPage: number;
    total: number;
    perPage: number;
    noun: string;
}>();
const emit = defineEmits<{ change: [page: number] }>();

const pages = computed(() => {
    const all = Array.from({ length: props.lastPage }, (_, i) => i + 1);

    if (props.lastPage <= 5) {
        return all;
    }

    const set = new Set([
        1,
        2,
        props.page - 1,
        props.page,
        props.page + 1,
        props.lastPage,
    ]);

    return all
        .filter((p) => set.has(p))
        .reduce<(number | '…')[]>((acc, p, i, arr) => {
            if (i > 0 && p - (arr[i - 1] as number) > 1) {
                acc.push('…');
            }

            acc.push(p);

            return acc;
        }, []);
});

const from = computed(() =>
    props.total === 0 ? 0 : (props.page - 1) * props.perPage + 1,
);
const to = computed(() => Math.min(props.page * props.perPage, props.total));
</script>

<template>
    <div
        class="flex items-center justify-between gap-3 border-t border-nr-border px-6 py-4 text-sm text-nr-muted"
    >
        <span>Menampilkan {{ from }}–{{ to }} dari {{ total }} {{ noun }}</span>
        <div v-if="lastPage > 1" class="flex items-center gap-1.5">
            <template v-for="(p, index) in pages" :key="index">
                <span v-if="p === '…'" class="px-2">…</span>
                <button
                    v-else
                    type="button"
                    :class="[
                        'h-8.5 min-w-8.5 rounded-lg border px-2 text-sm font-medium',
                        p === page
                            ? 'border-nr-ink bg-nr-ink text-white'
                            : 'border-nr-border bg-nr-surface text-nr-ink',
                    ]"
                    @click="emit('change', p)"
                >
                    {{ p }}
                </button>
            </template>
        </div>
    </div>
</template>
