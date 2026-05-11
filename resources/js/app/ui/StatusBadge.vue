<script setup>
import { computed } from 'vue';

import Badge from './Badge.vue';

const props = defineProps({
    status: {
        type: String,
        required: true,
    },
});

const tone = computed(() => {
    if (['enabled', 'installed', 'active', 'won'].includes(props.status)) {
        return 'emerald';
    }

    if (['disabled', 'inactive', 'lost'].includes(props.status)) {
        return 'rose';
    }

    return 'slate';
});
</script>

<template>
    <Badge :tone="tone">
        {{ status }}
    </Badge>
</template>
