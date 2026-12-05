<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Search } from 'lucide-vue-next';
import { ref } from 'vue';
import NotificationBell from './NotificationBell.vue';

const props = defineProps<{
    title: string;
    subtitle?: string;
    searchPlaceholder?: string;
}>();
const emit = defineEmits<{ search: [query: string] }>();

const query = ref('');

/** Pages can handle the search themselves; otherwise it opens the customer list. */
const submit = () => {
    if (props.searchPlaceholder) {
        emit('search', query.value);

        return;
    }

    router.visit(`/customers?search=${encodeURIComponent(query.value)}`);
};
</script>

<template>
    <Head :title="title" />
    <header class="flex items-start justify-between gap-6">
        <div class="flex flex-col gap-1.5">
            <h1 class="nr-h1">{{ title }}</h1>
            <p v-if="subtitle" class="text-sm text-nr-muted">{{ subtitle }}</p>
        </div>
        <div class="flex items-center gap-3">
            <form class="relative" @submit.prevent="submit">
                <Search
                    class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-nr-subtle"
                />
                <input
                    v-model="query"
                    type="search"
                    :placeholder="
                        searchPlaceholder ?? 'Cari pelanggan, faktur…'
                    "
                    class="nr-input w-[260px] pl-10"
                    @input="searchPlaceholder && emit('search', query)"
                />
            </form>
            <NotificationBell />
        </div>
    </header>
</template>
