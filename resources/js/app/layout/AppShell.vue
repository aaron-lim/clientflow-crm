<script setup>
import { computed, onMounted, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';

import { useAuthStore } from '../../stores/auth';
import { useNavigationStore } from '../../stores/navigation';
import Sidebar from './Sidebar.vue';
import Topbar from './Topbar.vue';

const route = useRoute();
const router = useRouter();
const auth = useAuthStore();
const navigation = useNavigationStore();

const title = computed(() => route.meta.title ?? 'ClientFlow CRM');

async function loadNavigation(force = false) {
    if (auth.isAuthenticated) {
        await navigation.fetchNavigation({ force });
    }
}

async function logout() {
    await auth.logout();
    navigation.clear();
    await router.push('/login');
}

onMounted(() => loadNavigation());

watch(() => auth.user?.id, () => loadNavigation(true));
</script>

<template>
    <div class="min-h-screen bg-[#050711] text-slate-100">
        <div class="flex min-h-screen">
            <Sidebar :navigation="navigation.items" :loading="navigation.loading" :active-route="route.path" />

            <div class="min-w-0 flex-1">
                <Topbar :title="title" :user="auth.user" :loading="auth.loading" @logout="logout" />

                <main class="mx-auto w-full max-w-7xl px-6 py-7">
                    <div v-if="navigation.error" class="mb-5 rounded-lg border border-rose-300/20 bg-rose-400/10 px-4 py-3 text-sm text-rose-100">
                        {{ navigation.error }}
                    </div>

                    <slot />
                </main>
            </div>
        </div>
    </div>
</template>
