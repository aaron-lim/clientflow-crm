<script setup>
defineProps({
    label: {
        type: String,
        required: true,
    },
    value: {
        type: [String, Number],
        required: true,
    },
    accent: {
        type: String,
        default: 'cyan',
    },
});

const accents = {
    cyan: 'text-cyan-200',
    violet: 'text-violet-200',
    pink: 'text-pink-200',
    blue: 'text-blue-200',
};
</script>

<template>
    <div class="rounded-lg border border-white/20 bg-white/[0.075] p-4">
        <p class="text-xs font-medium uppercase tracking-wide text-slate-400">{{ label }}</p>
        <p class="mt-3 text-2xl font-semibold" :class="accents[accent]">{{ value }}</p>
    </div>
</template>
