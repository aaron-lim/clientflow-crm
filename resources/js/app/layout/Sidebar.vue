<script setup>
import { RouterLink } from 'vue-router';

import { iconFor } from '../theme/moduleIcons';

defineProps({
    navigation: {
        type: Array,
        default: () => [],
    },
    loading: {
        type: Boolean,
        default: false,
    },
    activeRoute: {
        type: String,
        default: '',
    },
});
</script>

<template>
    <aside class="flex min-h-screen w-20 flex-col border-r border-white/20 bg-[#0c0f1d]/95 px-3 py-5 lg:w-72 lg:px-4">
        <div class="mb-7 flex items-center justify-center gap-3 px-2 lg:justify-start">
            <div class="grid size-10 place-items-center rounded-lg border border-violet-300/25 bg-violet-400/15 text-sm font-semibold text-violet-100">
                CF
            </div>
            <div class="hidden lg:block">
                <p class="text-sm font-semibold text-white">ClientFlow</p>
                <p class="text-xs text-slate-400">Modular CRM</p>
            </div>
        </div>

        <nav class="space-y-1" aria-label="Main navigation">
            <div v-if="loading && navigation.length === 0" class="grid min-h-11 place-items-center rounded-lg border border-white/20 bg-white/[0.065] text-slate-400">
                <span class="size-4 animate-pulse rounded-full bg-slate-600" aria-hidden="true"></span>
                <span class="sr-only">Loading navigation</span>
            </div>

            <RouterLink
                v-for="item in navigation"
                :key="`${item.module_key}:${item.route}`"
                :to="item.route"
                :title="item.label"
                class="flex min-h-11 items-center justify-center gap-3 rounded-lg border px-3 text-sm font-medium transition lg:justify-start"
                :class="activeRoute === item.route
                    ? 'border-violet-300/55 bg-violet-400/20 text-white shadow-lg shadow-violet-950/25'
                    : 'border-transparent text-slate-300 hover:border-white/25 hover:bg-white/[0.09] hover:text-white'"
            >
                <component :is="iconFor(item.icon)" class="size-4 shrink-0" aria-hidden="true" />
                <span class="hidden lg:inline">{{ item.label }}</span>
            </RouterLink>
        </nav>
    </aside>
</template>
