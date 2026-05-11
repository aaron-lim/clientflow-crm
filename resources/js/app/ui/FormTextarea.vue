<script setup>
defineProps({
    id: {
        type: String,
        required: true,
    },
    label: {
        type: String,
        required: true,
    },
    modelValue: {
        type: String,
        default: '',
    },
    rows: {
        type: Number,
        default: 3,
    },
    error: {
        type: String,
        default: '',
    },
    wide: {
        type: Boolean,
        default: false,
    },
});

defineEmits(['update:modelValue']);
</script>

<template>
    <label class="block" :class="{ 'lg:col-span-2': wide }" :for="id">
        <span class="mb-2 block text-sm font-medium text-slate-200">{{ label }}</span>
        <textarea
            :id="id"
            :value="modelValue"
            :rows="rows"
            :aria-invalid="Boolean(error)"
            :aria-describedby="`${id}-error`"
            class="w-full rounded-lg border border-white/20 bg-black/40 px-3 py-3 text-sm text-white outline-none transition placeholder:text-slate-400 focus:border-cyan-300/80 focus:ring-2 focus:ring-cyan-300/20"
            @input="$emit('update:modelValue', $event.target.value)"
        ></textarea>
        <span :id="`${id}-error`" class="mt-2 block min-h-4 text-xs font-medium text-rose-200" aria-live="polite">{{ error }}</span>
    </label>
</template>
