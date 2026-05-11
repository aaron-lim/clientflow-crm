<script setup>
defineProps({
    items: {
        type: Array,
        required: true,
    },
});
</script>

<template>
    <dl class="grid gap-3 sm:grid-cols-2">
        <div v-for="item in items" :key="item.label" class="rounded-lg border border-white/20 bg-black/40 p-4">
            <dt class="text-xs font-semibold uppercase text-slate-400">{{ item.label }}</dt>
            <dd class="mt-1 text-sm font-medium text-white">{{ item.value }}</dd>
        </div>
    </dl>
</template>
