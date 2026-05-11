<script setup>
import Alert from './Alert.vue';

defineProps({
    testId: {
        type: String,
        default: null,
    },
    error: {
        type: String,
        default: '',
    },
    errorTestId: {
        type: String,
        default: null,
    },
});

defineEmits(['submit']);
</script>

<template>
    <form :data-testid="testId" class="grid gap-4 lg:grid-cols-2" @submit.prevent="$emit('submit')">
        <Alert v-if="error" class="lg:col-span-2" :test-id="errorTestId">
            {{ error }}
        </Alert>
        <slot />
    </form>
</template>
