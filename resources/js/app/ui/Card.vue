<script setup>
defineProps({
    padded: {
        type: Boolean,
        default: true,
    },
    spaced: {
        type: Boolean,
        default: false,
    },
    stacked: {
        type: Boolean,
        default: false,
    },
});
</script>

<template>
    <section class="rounded-lg border border-white/20 bg-white/[0.075] shadow-xl shadow-black/30" :class="{ 'p-5': padded, 'mb-5': spaced, 'grid gap-4': stacked }">
        <slot />
    </section>
</template>
