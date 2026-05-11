<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { LoaderCircle } from 'lucide-vue-next';

defineOptions({
    inheritAttrs: false,
});

const props = defineProps({
    type: {
        type: String,
        default: 'button',
    },
    variant: {
        type: String,
        default: 'primary',
    },
    size: {
        type: String,
        default: 'md',
    },
    loading: {
        type: Boolean,
        default: false,
    },
    disabled: {
        type: Boolean,
        default: false,
    },
    shrink: {
        type: Boolean,
        default: false,
    },
    showLoader: {
        type: Boolean,
        default: true,
    },
    loadingDelay: {
        type: Number,
        default: 180,
    },
});

const emit = defineEmits(['click']);

const variantClasses = {
    primary: 'border-violet-400/60 bg-violet-500 text-white shadow-lg shadow-violet-950/30 hover:bg-violet-400',
    secondary: 'border-white/20 bg-white/[0.09] text-slate-50 hover:border-white/30 hover:bg-white/[0.14]',
    danger: 'border-rose-400/65 bg-rose-500/20 text-rose-50 hover:bg-rose-500/30',
    ghost: 'border-transparent bg-transparent text-slate-200 hover:border-white/25 hover:bg-white/[0.09] hover:text-white',
};

const sizeClasses = {
    sm: 'min-h-8 px-3 text-xs',
    md: 'min-h-10 px-4 text-sm',
};

const classes = computed(() => [
    'inline-flex items-center justify-center gap-2 rounded-lg border font-medium transition disabled:cursor-not-allowed disabled:opacity-60 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-cyan-300 [&_svg]:size-4',
    variantClasses[props.variant],
    sizeClasses[props.size],
    { 'shrink-0': props.shrink },
]);

const visualLoading = ref(false);
let loadingTimer = null;

const nativeDisabled = computed(() => props.disabled || visualLoading.value);

function clearLoadingTimer() {
    if (loadingTimer) {
        clearTimeout(loadingTimer);
        loadingTimer = null;
    }
}

watch(
    () => props.loading,
    (loading) => {
        clearLoadingTimer();

        if (! loading) {
            visualLoading.value = false;

            return;
        }

        loadingTimer = setTimeout(() => {
            visualLoading.value = true;
        }, props.loadingDelay);
    },
    { immediate: true },
);

function handleClick(event) {
    if (props.loading || props.disabled) {
        event.preventDefault();
        event.stopPropagation();
        event.stopImmediatePropagation?.();

        return;
    }

    emit('click', event);
}

onBeforeUnmount(clearLoadingTimer);
</script>

<template>
    <button v-bind="$attrs" :type="type" :disabled="nativeDisabled" :class="classes" @click="handleClick">
        <LoaderCircle v-if="visualLoading && showLoader" data-testid="button-loader" aria-hidden="true" />
        <slot />
    </button>
</template>
