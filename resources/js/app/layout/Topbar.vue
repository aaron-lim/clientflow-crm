<script setup>
import { LogOut, ShieldCheck } from 'lucide-vue-next';

import Button from '../ui/Button.vue';
import Badge from '../ui/Badge.vue';

defineProps({
    title: {
        type: String,
        required: true,
    },
    user: {
        type: Object,
        default: null,
    },
    loading: {
        type: Boolean,
        default: false,
    },
});

defineEmits(['logout']);
</script>

<template>
    <header class="flex min-h-20 items-center justify-between gap-4 border-b border-white/20 px-6">
        <div>
            <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Workspace</p>
            <h2 class="mt-1 text-lg font-semibold text-white">{{ title }}</h2>
        </div>

        <div class="flex items-center gap-3">
            <div v-if="user" class="hidden items-center gap-3 rounded-lg border border-white/20 bg-white/[0.075] px-3 py-2 sm:flex">
                <ShieldCheck class="size-4 text-cyan-200" aria-hidden="true" />
                <div class="text-right">
                    <p class="text-sm font-medium text-white">{{ user.name }}</p>
                    <p class="text-xs text-slate-400">{{ user.email }}</p>
                </div>
                <Badge tone="violet">{{ user.role }}</Badge>
            </div>

            <Button variant="secondary" size="sm" :loading="loading" @click="$emit('logout')">
                <LogOut class="size-4" aria-hidden="true" />
                Logout
            </Button>
        </div>
    </header>
</template>
