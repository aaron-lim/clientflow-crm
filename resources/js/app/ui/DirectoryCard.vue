<script setup>
import { onBeforeUnmount, ref, watch } from 'vue';
import { RefreshCw } from 'lucide-vue-next';

import Card from './Card.vue';
import EmptyState from './EmptyState.vue';
import Button from './Button.vue';

const props = defineProps({
    icon: {
        type: [Object, Function],
        required: true,
    },
    title: {
        type: String,
        required: true,
    },
    summary: {
        type: String,
        required: true,
    },
    loading: {
        type: Boolean,
        default: false,
    },
    hasRows: {
        type: Boolean,
        default: false,
    },
    emptyTitle: {
        type: String,
        required: true,
    },
    emptyDescription: {
        type: String,
        default: '',
    },
    loadingDelay: {
        type: Number,
        default: 150,
    },
});

defineEmits(['refresh']);

const showLoading = ref(false);
let loadingTimer = null;

function clearLoadingTimer() {
    if (loadingTimer) {
        clearTimeout(loadingTimer);
        loadingTimer = null;
    }
}

watch(
    () => props.loading && !props.hasRows,
    (shouldShowLoading) => {
        clearLoadingTimer();

        if (! shouldShowLoading) {
            showLoading.value = false;

            return;
        }

        loadingTimer = setTimeout(() => {
            showLoading.value = true;
        }, props.loadingDelay);
    },
    { immediate: true },
);

onBeforeUnmount(clearLoadingTimer);
</script>

<template>
    <Card>
        <div class="mb-4 flex flex-col gap-3 border-b border-white/20 pb-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-3">
                <div class="grid size-10 place-items-center rounded-lg border border-cyan-300/20 bg-cyan-300/10">
                    <component :is="icon" class="size-5 text-cyan-100" aria-hidden="true" />
                </div>
                <div>
                    <h2 class="text-base font-semibold text-white">{{ title }}</h2>
                    <p class="text-sm text-slate-400">{{ summary }}</p>
                </div>
            </div>
            <Button variant="ghost" size="sm" :loading="loading" @click="$emit('refresh')">
                <RefreshCw class="size-4" aria-hidden="true" />
                Refresh
            </Button>
        </div>

        <div v-if="showLoading" data-testid="directory-loading" class="grid gap-3">
            <div v-for="index in 4" :key="index" class="h-16 animate-pulse rounded-lg border border-white/20 bg-white/[0.065]"></div>
        </div>

        <EmptyState v-else-if="!hasRows" :title="emptyTitle" :description="emptyDescription" />

        <slot v-else />
    </Card>
</template>
