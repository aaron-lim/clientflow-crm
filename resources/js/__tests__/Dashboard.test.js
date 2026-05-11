import { flushPromises, mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';

import Dashboard from '../pages/Dashboard.vue';
import { getDashboardSummary } from '../api/dashboard';

vi.mock('../api/dashboard', () => ({
    getDashboardSummary: vi.fn(),
}));

const dashboardResponse = {
    data: {
        total_companies: 8,
        total_contacts: 15,
        open_deals: 7,
        won_deals: 3,
        total_open_deal_value: '42600.00',
        overdue_tasks: 2,
        recent_activities: [
            {
                id: 1,
                action: 'deal.stage_changed',
                description: 'Deal Website redesign moved from proposal_sent to won.',
                created_at: '2026-05-10T12:30:00.000000Z',
                user: { id: 2, name: 'Sales User' },
                subject: { type: 'deal', id: 1, label: 'Website redesign' },
            },
        ],
    },
};

describe('Dashboard', () => {
    beforeEach(() => {
        vi.clearAllMocks();
        getDashboardSummary.mockResolvedValue(dashboardResponse);
    });

    it('loads and renders CRM dashboard metrics and recent activity', async () => {
        const wrapper = mount(Dashboard);

        await flushPromises();

        expect(getDashboardSummary).toHaveBeenCalledOnce();
        expect(wrapper.text()).toContain('Dashboard');
        expect(wrapper.text()).toContain('8');
        expect(wrapper.text()).toContain('15');
        expect(wrapper.text()).toContain('$42,600.00');
        expect(wrapper.text()).toContain('Deal Website redesign moved from proposal_sent to won.');
    });
});
