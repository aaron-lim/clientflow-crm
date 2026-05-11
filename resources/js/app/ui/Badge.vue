<script setup>
defineProps({
    tone: {
        type: String,
        default: 'slate',
    },
});

const tones = {
    slate: 'border-white/20 bg-white/[0.09] text-slate-200',
    cyan: 'border-cyan-300/35 bg-cyan-300/15 text-cyan-50',
    violet: 'border-violet-300/35 bg-violet-400/15 text-violet-50',
    rose: 'border-rose-300/35 bg-rose-400/15 text-rose-50',
    emerald: 'border-emerald-300/35 bg-emerald-400/15 text-emerald-50',
};
</script>

<template>
    <span class="inline-flex items-center rounded-full border px-2.5 py-1 text-xs font-medium" :class="tones[tone]">
        <slot />
    </span>
</template>
