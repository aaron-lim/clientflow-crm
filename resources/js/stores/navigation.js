import { defineStore } from 'pinia';

import client from '../api/client';

export const useNavigationStore = defineStore('navigation', {
    state: () => ({
        items: [],
        initialized: false,
        loading: false,
        refreshing: false,
        error: null,
    }),

    actions: {
        async fetchNavigation({ force = false } = {}) {
            if (this.initialized && !force) {
                return this.items;
            }

            const isInitialLoad = !this.initialized && this.items.length === 0;

            this.loading = isInitialLoad;
            this.refreshing = !isInitialLoad;
            this.error = null;

            try {
                const response = await client.get('/navigation');

                this.items = response.data.data;
                this.initialized = true;

                return this.items;
            } catch (error) {
                this.error = error.response?.data?.message ?? 'Unable to load navigation.';
                throw error;
            } finally {
                this.loading = false;
                this.refreshing = false;
            }
        },

        clear() {
            this.items = [];
            this.initialized = false;
            this.loading = false;
            this.refreshing = false;
            this.error = null;
        },
    },
});
