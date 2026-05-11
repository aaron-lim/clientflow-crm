<script setup>
import { computed, onMounted, ref } from 'vue';
import { Boxes, Power, PowerOff, RefreshCw } from 'lucide-vue-next';

import { disableModule, enableModule, installModule, listModules } from '../api/modules';
import PageHeader from '../app/layout/PageHeader.vue';
import Alert from '../app/ui/Alert.vue';
import Badge from '../app/ui/Badge.vue';
import Button from '../app/ui/Button.vue';
import Card from '../app/ui/Card.vue';
import EmptyState from '../app/ui/EmptyState.vue';
import StatusBadge from '../app/ui/StatusBadge.vue';
import { useNavigationStore } from '../stores/navigation';

const navigation = useNavigationStore();
const modules = ref([]);
const initialLoading = ref(false);
const refreshing = ref(false);
const savingKey = ref(null);
const error = ref(null);

const hasModules = computed(() => modules.value.length > 0);
const isBusy = computed(() => initialLoading.value || refreshing.value || Boolean(savingKey.value));
const moduleActions = {
    disable: disableModule,
    enable: enableModule,
    install: installModule,
};

async function fetchModules({ quiet = false } = {}) {
    if (quiet || modules.value.length > 0) {
        refreshing.value = true;
    } else {
        initialLoading.value = true;
    }
    error.value = null;

    try {
        const response = await listModules();

        modules.value = response.data;
    } catch (requestError) {
        error.value = requestError.response?.data?.message ?? 'Unable to load modules.';
    } finally {
        initialLoading.value = false;
        refreshing.value = false;
    }
}

function replaceModule(updatedModule) {
    modules.value = modules.value.map((module) => (module.key === updatedModule.key ? updatedModule : module));
}

async function runAction(moduleKey, action) {
    savingKey.value = `${moduleKey}:${action}`;
    error.value = null;

    try {
        const response = await moduleActions[action](moduleKey);

        replaceModule(response.data);
        await fetchModules({ quiet: true });
        await navigation.fetchNavigation({ force: true });
    } catch (requestError) {
        error.value = requestError.response?.data?.message ?? `Unable to ${action} module.`;
    } finally {
        savingKey.value = null;
    }
}

onMounted(fetchModules);
</script>

<template>
    <PageHeader
        eyebrow="Admin"
        title="Module Manager"
        description="Install, enable, and disable internal modules. Sidebar navigation refreshes from enabled module manifests."
    />

    <div class="mb-4 flex items-center justify-between gap-3">
        <Alert v-if="error">{{ error }}</Alert>
        <div v-else></div>

        <Button class="min-w-24" variant="secondary" size="sm" :disabled="isBusy" @click="fetchModules">
            <RefreshCw class="size-4" :class="{ 'animate-spin': refreshing }" aria-hidden="true" />
            Refresh
        </Button>
    </div>

    <EmptyState v-if="!initialLoading && !hasModules" title="No modules discovered" description="Add module manifests under app/Modules to make them available here." />

    <div v-else class="grid gap-4 xl:grid-cols-2">
        <Card v-for="module in modules" :key="module.key">
            <div class="flex flex-col gap-5 sm:flex-row sm:items-start sm:justify-between">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <Boxes class="size-5 text-cyan-200" aria-hidden="true" />
                        <h3 class="text-base font-semibold text-white">{{ module.name }}</h3>
                        <Badge tone="slate">{{ module.key }}</Badge>
                    </div>
                    <p class="mt-3 text-sm leading-6 text-slate-300">{{ module.description }}</p>
                    <div class="mt-4 flex flex-wrap gap-2">
                        <StatusBadge :status="module.installed ? 'installed' : 'not installed'" />
                        <StatusBadge :status="module.enabled ? 'enabled' : 'disabled'" />
                        <Badge tone="cyan">v{{ module.version }}</Badge>
                    </div>
                </div>

                <div class="flex shrink-0 flex-wrap gap-2">
                    <Button
                        v-if="!module.installed"
                        :data-testid="`install-module-${module.key}`"
                        class="min-w-24"
                        size="sm"
                        :loading="savingKey === `${module.key}:install`"
                        :disabled="isBusy && savingKey !== `${module.key}:install`"
                        @click="runAction(module.key, 'install')"
                    >
                        Install
                    </Button>
                    <Button
                        v-else-if="!module.enabled"
                        :data-testid="`enable-module-${module.key}`"
                        class="min-w-24"
                        size="sm"
                        :loading="savingKey === `${module.key}:enable`"
                        :disabled="isBusy && savingKey !== `${module.key}:enable`"
                        @click="runAction(module.key, 'enable')"
                    >
                        <Power class="size-4" aria-hidden="true" />
                        Enable
                    </Button>
                    <Button
                        v-else-if="module.key !== 'core'"
                        :data-testid="`disable-module-${module.key}`"
                        class="min-w-24"
                        variant="secondary"
                        size="sm"
                        :loading="savingKey === `${module.key}:disable`"
                        :disabled="isBusy && savingKey !== `${module.key}:disable`"
                        @click="runAction(module.key, 'disable')"
                    >
                        <PowerOff class="size-4" aria-hidden="true" />
                        Disable
                    </Button>
                </div>
            </div>
        </Card>
    </div>
</template>
