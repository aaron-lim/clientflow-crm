import { createPinia, setActivePinia } from 'pinia';
import { beforeEach, describe, expect, it, vi } from 'vitest';

import client from '../api/client';
import { useAuthStore } from '../stores/auth';

vi.mock('../api/client', () => ({
    default: {
        get: vi.fn(),
        post: vi.fn(),
    },
}));

describe('auth store', () => {
    beforeEach(() => {
        setActivePinia(createPinia());
        vi.clearAllMocks();
    });

    it('fetches and stores the current user', async () => {
        client.get.mockResolvedValueOnce({
            data: {
                data: {
                    id: 1,
                    name: 'Admin User',
                    email: 'admin@example.com',
                    role: 'admin',
                },
            },
        });

        const auth = useAuthStore();

        await auth.fetchUser();

        expect(client.get).toHaveBeenCalledWith('/auth/user');
        expect(auth.user.email).toBe('admin@example.com');
        expect(auth.isAuthenticated).toBe(true);
        expect(auth.canManageModules).toBe(true);
        expect(auth.initialized).toBe(true);
    });

    it('treats a missing session as an initialized guest state', async () => {
        client.get.mockRejectedValueOnce({
            response: {
                status: 401,
            },
        });

        const auth = useAuthStore();

        await auth.fetchUser();

        expect(auth.user).toBeNull();
        expect(auth.isAuthenticated).toBe(false);
        expect(auth.initialized).toBe(true);
    });

    it('logs in with email and password and stores the returned user', async () => {
        client.post.mockResolvedValueOnce({
            data: {
                data: {
                    id: 2,
                    name: 'Sales User',
                    email: 'sales@example.com',
                    role: 'sales',
                },
            },
        });

        const auth = useAuthStore();

        await auth.login({
            email: 'sales@example.com',
            password: 'password',
        });

        expect(client.post).toHaveBeenCalledWith('/auth/login', {
            email: 'sales@example.com',
            password: 'password',
        });
        expect(auth.user.role).toBe('sales');
        expect(auth.error).toBeNull();
    });

    it('logs out and clears the current user', async () => {
        client.post.mockResolvedValueOnce({});

        const auth = useAuthStore();
        auth.user = {
            id: 3,
            name: 'Viewer User',
            email: 'viewer@example.com',
            role: 'viewer',
        };

        await auth.logout();

        expect(client.post).toHaveBeenCalledWith('/auth/logout');
        expect(auth.user).toBeNull();
    });
});
