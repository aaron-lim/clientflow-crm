<script setup>
defineProps({
    tone: {
        type: String,
        default: 'danger',
    },
    spaced: {
        type: Boolean,
        default: false,
    },
    testId: {
        type: String,
        default: null,
    },
});

const tones = {
    danger: 'border-rose-300/35 bg-rose-400/15 text-rose-50',
    info: 'border-cyan-300/35 bg-cyan-300/15 text-cyan-50',
};
</script>

<template>
    <div :data-testid="testId" class="rounded-lg border px-4 py-3 text-sm" :class="[tones[tone], { 'mb-5': spaced }]">
        <slot />
    </div>
</template>
