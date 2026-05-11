<script setup>
defineProps({
    formTestId: {
        type: String,
        default: null,
    },
});

defineEmits(['submit']);
</script>

<template>
    <div class="mb-5">
        <form
            :data-testid="formTestId"
            class="grid w-full items-center gap-3 md:grid-cols-2 xl:grid-cols-[minmax(260px,1fr)_repeat(2,minmax(160px,190px))_minmax(120px,160px)]"
            @submit.prevent="$emit('submit')"
        >
            <slot name="filters" />
        </form>

        <div v-if="$slots.actions" class="mt-3 flex justify-end">
            <slot name="actions" />
        </div>
    </div>
</template>
