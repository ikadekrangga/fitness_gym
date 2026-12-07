<script setup lang="ts">
import { onBeforeUnmount, watch } from 'vue';

const props = withDefaults(
    defineProps<{ width?: number; center?: boolean }>(),
    { width: 480 },
);
const open = defineModel<boolean>('open', { default: false });

const onKey = (event: KeyboardEvent) => {
    if (event.key === 'Escape') {
        open.value = false;
    }
};

watch(open, (value) => {
    if (value) {
        window.addEventListener('keydown', onKey);
    } else {
        window.removeEventListener('keydown', onKey);
    }
});

onBeforeUnmount(() => window.removeEventListener('keydown', onKey));
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-active-class="transition duration-150"
            enter-from-class="opacity-0"
            leave-active-class="transition duration-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="open"
                class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-nr-ink/50 p-4"
                @mousedown.self="open = false"
            >
                <div
                    role="dialog"
                    aria-modal="true"
                    :class="[
                        'flex w-full flex-col gap-5 rounded-3xl bg-nr-surface p-7 text-nr-ink shadow-[0_16px_40px_rgba(0,0,0,0.12)]',
                        props.center && 'items-center text-center',
                    ]"
                    :style="{ maxWidth: `${props.width}px` }"
                >
                    <slot />
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
