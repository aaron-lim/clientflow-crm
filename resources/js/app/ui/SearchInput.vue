<script setup>
import { Search } from 'lucide-vue-next';

defineProps({
    id: {
        type: String,
        required: true,
    },
    modelValue: {
        type: String,
        default: '',
    },
    placeholder: {
        type: String,
        default: 'Search',
    },
});

defineEmits(['update:modelValue']);
</script>

<template>
    <div class="relative">
        <Search class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
        <input
            :id="id"
            type="search"
            :value="modelValue"
            :placeholder="placeholder"
            class="min-h-10 w-full rounded-lg border border-white/20 bg-black/40 pl-9 pr-3 text-sm text-white outline-none transition placeholder:text-slate-400 focus:border-cyan-300/80 focus:ring-2 focus:ring-cyan-300/20"
            @input="$emit('update:modelValue', $event.target.value)"
        >
    </div>
</template>
