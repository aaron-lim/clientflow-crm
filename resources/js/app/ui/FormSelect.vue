<script setup>
import { computed } from 'vue';

const props = defineProps({
    id: {
        type: String,
        required: true,
    },
    label: {
        type: String,
        default: '',
    },
    modelValue: {
        type: [String, Number],
        default: '',
    },
    options: {
        type: Array,
        default: () => [],
    },
    placeholder: {
        type: String,
        default: '',
    },
    error: {
        type: String,
        default: '',
    },
    disabled: {
        type: Boolean,
        default: false,
    },
});

defineEmits(['update:modelValue']);

const reservesErrorSpace = computed(() => Boolean(props.label || props.error));
</script>

<template>
    <label class="block" :for="id">
        <span v-if="label" class="mb-2 block text-sm font-medium text-slate-200">{{ label }}</span>
        <select
            :id="id"
            :value="modelValue"
            :disabled="disabled"
            :aria-invalid="Boolean(error)"
            :aria-describedby="`${id}-error`"
            class="min-h-11 w-full rounded-lg border border-white/20 bg-black/40 px-3 text-sm text-white outline-none transition focus:border-cyan-300/80 focus:ring-2 focus:ring-cyan-300/20 disabled:cursor-not-allowed disabled:opacity-60"
            @change="$emit('update:modelValue', $event.target.value)"
        >
            <option v-if="placeholder" value="" disabled>{{ placeholder }}</option>
            <option v-for="option in options" :key="option.value" :value="option.value">
                {{ option.label }}
            </option>
        </select>
        <span v-if="reservesErrorSpace" :id="`${id}-error`" class="mt-2 block min-h-4 text-xs font-medium text-rose-200" aria-live="polite">{{ error }}</span>
    </label>
</template>
