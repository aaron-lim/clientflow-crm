<script setup>
import { Inbox } from 'lucide-vue-next';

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
    <div class="rounded-lg border border-dashed border-white/30 bg-white/[0.055] p-8 text-center">
        <Inbox class="mx-auto mb-4 size-8 text-slate-400" aria-hidden="true" />
        <h3 class="text-sm font-semibold text-white">{{ title }}</h3>
        <p v-if="description" class="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-300">{{ description }}</p>
    </div>
</template>
