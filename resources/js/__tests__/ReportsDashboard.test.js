import { flushPromises, mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';

import ReportsDashboard from '../modules/reports/pages/ReportsDashboard.vue';
import { getReportsSummary } from '../api/reports';

vi.mock('../api/reports', () => ({
    getReportsSummary: vi.fn(),
}));

const summaryResponse = {
    data: {
        total_open_deal_value: '400.00',
        total_won_deal_value: '500.00',
        completed_tasks: 1,
        overdue_tasks: 1,
        deals_by_stage: [
            { stage: 'new_lead', label: 'New lead', count: 1, value: '100.00' },
            { stage: 'negotiation', label: 'Negotiation', count: 1, value: '300.00' },
            { stage: 'won', label: 'Won', count: 1, value: '500.00' },
        ],
    },
};

describe('ReportsDashboard', () => {
    beforeEach(() => {
        vi.clearAllMocks();
        getReportsSummary.mockResolvedValue(summaryResponse);
    });

    it('loads and renders report summary metrics', async () => {
        const wrapper = mount(ReportsDashboard);

        await flushPromises();

        expect(getReportsSummary).toHaveBeenCalledOnce();
        expect(wrapper.text()).toContain('Reports');
        expect(wrapper.text()).toContain('$400.00');
        expect(wrapper.text()).toContain('$500.00');
        expect(wrapper.text()).toContain('Completed tasks');
        expect(wrapper.text()).toContain('New lead');
        expect(wrapper.text()).toContain('Negotiation');
    });
});
