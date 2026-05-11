<script setup>
defineProps({
    value: {
        type: String,
        default: '—',
    },
});
</script>

<template>
    <span class="text-slate-200">{{ value || '—' }}</span>
</template>
