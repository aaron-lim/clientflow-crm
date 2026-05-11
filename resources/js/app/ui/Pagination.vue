<script setup>
import Button from './Button.vue';

defineProps({
    meta: {
        type: Object,
        required: true,
    },
});

defineEmits(['change']);
</script>

<template>
    <div v-if="meta.last_page > 1" class="mt-4 flex items-center justify-between gap-3">
        <p class="text-sm text-slate-400">Page {{ meta.current_page }} of {{ meta.last_page }}</p>
        <div class="flex gap-2">
            <Button
                variant="secondary"
                size="sm"
                :disabled="meta.current_page <= 1"
                @click="$emit('change', meta.current_page - 1)"
            >
                Previous
            </Button>
            <Button
                variant="secondary"
                size="sm"
                :disabled="meta.current_page >= meta.last_page"
                @click="$emit('change', meta.current_page + 1)"
            >
                Next
            </Button>
        </div>
    </div>
</template>
