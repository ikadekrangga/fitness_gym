<script setup lang="ts">
defineProps<{ message: string }>();
</script>

<template>
    <div class="px-6 py-10 text-center text-sm text-nr-muted">
        {{ message }}
    </div>
</template>
