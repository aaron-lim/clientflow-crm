<script setup>
defineProps({
    eyebrow: {
        type: String,
        default: '',
    },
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
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="min-w-0 space-y-2">
            <p v-if="eyebrow" class="text-xs font-semibold uppercase tracking-wide text-cyan-200">{{ eyebrow }}</p>
            <h1 class="text-2xl font-semibold text-white md:text-3xl">{{ title }}</h1>
            <p v-if="description" class="max-w-3xl text-sm leading-6 text-slate-300">{{ description }}</p>
        </div>

        <div v-if="$slots.actions" class="flex shrink-0 sm:pt-6">
            <slot name="actions" />
        </div>
    </div>
</template>
