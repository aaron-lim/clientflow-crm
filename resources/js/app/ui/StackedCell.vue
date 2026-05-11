<script setup>
defineProps({
    title: {
        type: String,
        required: true,
    },
    details: {
        type: Array,
        default: () => [],
    },
});
</script>

<template>
    <div>
        <div class="font-medium text-white">{{ title }}</div>
        <div v-if="details.filter(Boolean).length" class="mt-1 flex flex-wrap gap-2 text-xs text-slate-400">
            <span v-for="detail in details.filter(Boolean)" :key="detail">{{ detail }}</span>
        </div>
    </div>
</template>
