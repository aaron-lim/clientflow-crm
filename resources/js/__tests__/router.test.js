import { describe, expect, it } from 'vitest';

import { routes } from '../router';

describe('router', () => {
    it('registers the auth screen and every module-backed app route', () => {
        expect(routes.map((route) => route.path)).toEqual([
            '/',
            '/login',
            '/dashboard',
            '/companies',
            '/contacts',
            '/deals',
            '/tasks',
            '/activities',
            '/lead-intake',
            '/reports',
            '/admin/modules',
        ]);
    });

    it('keeps module-backed routes behind auth metadata', () => {
        const publicRoutes = routes.filter((route) => route.meta?.guest);
        const protectedRoutes = routes.filter((route) => route.meta?.requiresAuth);

        expect(publicRoutes.map((route) => route.path)).toEqual(['/login']);
        expect(protectedRoutes.map((route) => route.path)).toEqual([
            '/dashboard',
            '/companies',
            '/contacts',
            '/deals',
            '/tasks',
            '/activities',
            '/lead-intake',
            '/reports',
            '/admin/modules',
        ]);
    });
});
