<script setup>
defineProps({
    columns: {
        type: Array,
        required: true,
    },
    rows: {
        type: Array,
        default: () => [],
    },
    rowKey: {
        type: String,
        default: 'id',
    },
    minWidth: {
        type: String,
        default: '860px',
    },
});
</script>

<template>
    <div class="overflow-x-auto rounded-lg border border-white/20">
        <table class="w-full text-left text-sm" :style="{ minWidth }">
            <thead class="bg-white/[0.075] text-xs uppercase text-slate-300">
                <tr>
                    <th
                        v-for="column in columns"
                        :key="column.key"
                        class="px-4 py-3 font-semibold"
                        :class="{ 'text-right': column.align === 'right' }"
                    >
                        {{ column.label }}
                    </th>
                </tr>
            </thead>
            <tbody class="divide-y divide-white/20">
                <tr v-for="row in rows" :key="row[rowKey]" class="bg-black/25">
                    <td
                        v-for="column in columns"
                        :key="`${row[rowKey]}:${column.key}`"
                        class="px-4 py-4"
                        :class="{ 'text-right': column.align === 'right' }"
                    >
                        <slot :name="`cell-${column.key}`" :row="row">
                            <span class="text-slate-200">{{ row[column.key] || '—' }}</span>
                        </slot>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
