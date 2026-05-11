<script setup>
defineProps({
    spaced: {
        type: Boolean,
        default: true,
    },
});
</script>

<template>
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4" :class="{ 'mb-6': spaced }">
        <slot />
    </div>
</template>
