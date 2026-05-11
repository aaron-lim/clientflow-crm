import { defineStore } from 'pinia';

import client from '../api/client';

export const useAuthStore = defineStore('auth', {
    state: () => ({
        user: null,
        initialized: false,
        loading: false,
        error: null,
    }),

    getters: {
        isAuthenticated: (state) => Boolean(state.user),
        canManageModules: (state) => state.user?.role === 'admin',
    },

    actions: {
        hasRole(...roles) {
            return roles.includes(this.user?.role);
        },

        async fetchUser({ force = false } = {}) {
            if (this.initialized && !force) {
                return this.user;
            }

            this.loading = true;
            this.error = null;

            try {
                const response = await client.get('/auth/user');

                this.user = response.data.data;

                return this.user;
            } catch (error) {
                this.user = null;

                if (error.response?.status !== 401) {
                    this.error = error.response?.data?.message ?? 'Unable to load the current user.';
                    throw error;
                }

                return null;
            } finally {
                this.loading = false;
                this.initialized = true;
            }
        },

        async login(credentials) {
            this.loading = true;
            this.error = null;

            try {
                const response = await client.post('/auth/login', credentials);

                this.user = response.data.data;
                this.initialized = true;

                return this.user;
            } catch (error) {
                this.error = error.response?.data?.message ?? 'Unable to sign in.';
                throw error;
            } finally {
                this.loading = false;
            }
        },

        async logout() {
            this.loading = true;

            try {
                await client.post('/auth/logout');
            } finally {
                this.user = null;
                this.initialized = true;
                this.loading = false;
            }
        },
    },
});
