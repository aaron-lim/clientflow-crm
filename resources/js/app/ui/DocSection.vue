<script setup>
defineProps({
    title: {
        type: String,
        required: true,
    },
    description: {
        type: String,
        default: '',
    },
});
</script>

<template>
    <section class="rounded-lg border border-white/20 bg-white/[0.07] p-5">
        <header class="mb-4 max-w-3xl">
            <h2 class="text-base font-semibold text-white">{{ title }}</h2>
            <p v-if="description" class="mt-1 text-sm leading-6 text-slate-300">{{ description }}</p>
        </header>

        <slot />
    </section>
</template>
