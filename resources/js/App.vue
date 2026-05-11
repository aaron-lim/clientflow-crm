<script setup>
import { RouterView } from 'vue-router';
import { computed } from 'vue';
import { useRoute } from 'vue-router';

import AppShell from './app/layout/AppShell.vue';
import { useAuthStore } from './stores/auth';

const route = useRoute();
const auth = useAuthStore();

const usesShell = computed(() => Boolean(route.meta.requiresAuth));
const cachedRouteComponents = ['CompaniesIndex', 'ContactsIndex', 'DealsIndex', 'TasksIndex', 'ActivitiesIndex'];
</script>

<template>
    <div v-if="usesShell && !auth.initialized" class="grid min-h-screen place-items-center bg-[#080a12] text-sm text-slate-400">
        Loading workspace
    </div>

    <AppShell v-else-if="usesShell">
        <RouterView v-slot="{ Component }">
            <KeepAlive :include="cachedRouteComponents">
                <component :is="Component" />
            </KeepAlive>
        </RouterView>
    </AppShell>

    <RouterView v-else />
</template>
