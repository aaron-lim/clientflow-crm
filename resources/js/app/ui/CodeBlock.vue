<script setup>
defineProps({
    code: {
        type: String,
        required: true,
    },
    language: {
        type: String,
        default: 'text',
    },
});
</script>

<template>
    <pre class="overflow-x-auto rounded-lg border border-white/20 bg-black/50 p-4 text-sm leading-6 text-cyan-50"><code :data-language="language">{{ code }}</code></pre>
</template>
