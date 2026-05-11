<script setup>
import { computed, ref } from 'vue';
import { KeyRound, Mail, ShieldCheck } from 'lucide-vue-next';
import { useRoute, useRouter } from 'vue-router';

import Button from '../app/ui/Button.vue';
import Card from '../app/ui/Card.vue';
import FormInput from '../app/ui/FormInput.vue';
import { useAuthStore } from '../stores/auth';
import { useNavigationStore } from '../stores/navigation';

const route = useRoute();
const router = useRouter();
const auth = useAuthStore();
const navigation = useNavigationStore();

const email = ref('admin@example.com');
const password = ref('secretPwd123');
const fieldErrors = ref({});

const error = computed(() => auth.error);

async function submit() {
    fieldErrors.value = {};

    try {
        await auth.login({
            email: email.value,
            password: password.value,
        });

        await navigation.fetchNavigation({ force: true });
        await router.push(route.query.redirect || '/dashboard');
    } catch (requestError) {
        fieldErrors.value = requestError.response?.data?.errors ?? {};
    }
}
</script>

<template>
    <main class="grid min-h-screen bg-[#050711] px-5 py-8 text-slate-100 lg:grid-cols-[1.05fr_0.95fr]">
        <section class="flex items-center justify-center">
            <div class="w-full max-w-md">
                <div class="mb-8 flex items-center gap-3">
                    <div class="grid size-11 place-items-center rounded-lg border border-violet-300/25 bg-violet-400/15 text-sm font-semibold text-violet-100">
                        CF
                    </div>
                    <div>
                        <p class="text-base font-semibold text-white">ClientFlow CRM</p>
                        <p class="text-sm text-slate-400">Secure workspace access</p>
                    </div>
                </div>

                <Card>
                    <div class="mb-6">
                        <p class="text-sm font-medium text-cyan-200">Welcome back</p>
                        <h1 class="mt-2 text-3xl font-semibold text-white">Sign in to your CRM.</h1>
                    </div>

                    <form class="space-y-4" @submit.prevent="submit">
                        <FormInput
                            id="email"
                            v-model="email"
                            label="Email"
                            type="email"
                            autocomplete="email"
                            :error="fieldErrors.email?.[0]"
                        />
                        <FormInput
                            id="password"
                            v-model="password"
                            label="Password"
                            type="password"
                            autocomplete="current-password"
                            :error="fieldErrors.password?.[0]"
                        />

                        <div v-if="error" class="rounded-lg border border-rose-300/20 bg-rose-400/10 px-3 py-2 text-sm text-rose-100">
                            {{ error }}
                        </div>

                        <Button class="w-full" type="submit" :loading="auth.loading">
                            <ShieldCheck class="size-4" aria-hidden="true" />
                            Sign in
                        </Button>
                    </form>

                    <div class="mt-5 rounded-lg border border-white/20 bg-black/40 p-3 text-sm text-slate-300">
                        <p class="font-medium text-slate-200">Demo access</p>
                        <p class="mt-1">admin@example.com / secretPwd123</p>
                    </div>
                </Card>
            </div>
        </section>

        <section class="hidden min-h-full items-center justify-center p-8 lg:flex">
            <div class="w-full max-w-xl rounded-lg border border-white/20 bg-white/[0.075] p-6 shadow-2xl shadow-black/35">
                <div class="grid gap-4 md:grid-cols-2">
                    <div class="rounded-lg border border-cyan-300/30 bg-cyan-300/15 p-5">
                        <Mail class="mb-5 size-6 text-cyan-100" aria-hidden="true" />
                        <p class="text-sm font-semibold text-white">Session Auth</p>
                        <p class="mt-2 text-sm leading-6 text-slate-300">Laravel-backed login with CSRF protection for the Vue workspace.</p>
                    </div>
                    <div class="rounded-lg border border-violet-300/30 bg-violet-400/15 p-5">
                        <KeyRound class="mb-5 size-6 text-violet-100" aria-hidden="true" />
                        <p class="text-sm font-semibold text-white">Role Aware</p>
                        <p class="mt-2 text-sm leading-6 text-slate-300">Admin module tools stay out of the sidebar for sales and viewer users.</p>
                    </div>
                </div>

                <div class="mt-4 rounded-lg border border-white/20 bg-black/40 p-5">
                    <p class="text-sm font-semibold text-white">Module-driven navigation</p>
                    <div class="mt-5 space-y-3">
                        <div class="h-3 w-2/3 rounded-full bg-cyan-300/30"></div>
                        <div class="h-3 w-1/2 rounded-full bg-violet-300/30"></div>
                        <div class="h-3 w-3/4 rounded-full bg-pink-300/25"></div>
                    </div>
                </div>
            </div>
        </section>
    </main>
</template>
