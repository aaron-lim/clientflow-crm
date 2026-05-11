import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';

import Sidebar from '../app/layout/Sidebar.vue';

describe('Sidebar', () => {
    it('renders navigation from API-provided items', () => {
        const wrapper = mount(Sidebar, {
            props: {
                navigation: [
                    {
                        label: 'Dashboard',
                        route: '/dashboard',
                        icon: 'layout-dashboard',
                    },
                    {
                        label: 'Lead Intake',
                        route: '/lead-intake',
                        icon: 'inbox',
                    },
                ],
            },
            global: {
                stubs: {
                    RouterLink: {
                        props: ['to'],
                        template: '<a :href="to"><slot /></a>',
                    },
                },
            },
        });

        expect(wrapper.text()).toContain('Dashboard');
        expect(wrapper.text()).toContain('Lead Intake');
        expect(wrapper.text()).not.toContain('Reports');
        expect(wrapper.find('a[href="/dashboard"]').exists()).toBe(true);
        expect(wrapper.find('a[href="/lead-intake"]').exists()).toBe(true);
    });

    it('shows a loading state while navigation is being fetched', () => {
        const wrapper = mount(Sidebar, {
            props: {
                loading: true,
                navigation: [],
            },
        });

        expect(wrapper.text()).toContain('Loading navigation');
    });

    it('keeps existing navigation visible during refreshes', () => {
        const wrapper = mount(Sidebar, {
            props: {
                loading: true,
                navigation: [
                    {
                        label: 'Dashboard',
                        route: '/dashboard',
                        icon: 'layout-dashboard',
                    },
                ],
            },
            global: {
                stubs: {
                    RouterLink: {
                        props: ['to'],
                        template: '<a :href="to"><slot /></a>',
                    },
                },
            },
        });

        expect(wrapper.text()).toContain('Dashboard');
        expect(wrapper.text()).not.toContain('Loading navigation');
    });
});
