import { flushPromises, mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';

import ActivitiesIndex from '../modules/crm/pages/ActivitiesIndex.vue';
import { listActivities } from '../api/crm';

vi.mock('../api/crm', () => ({
    listActivities: vi.fn(),
}));

const activityResponse = {
    data: [
        {
            id: 1,
            action: 'deal.stage_changed',
            description: 'Deal Website redesign moved from proposal_sent to won.',
            metadata: {
                from_stage: 'proposal_sent',
                to_stage: 'won',
            },
            created_at: '2026-05-10T12:30:00.000000Z',
            updated_at: '2026-05-10T12:30:00.000000Z',
            user: {
                id: 2,
                name: 'Sales User',
                email: 'sales@example.com',
                role: 'sales',
            },
            subject: {
                type: 'deal',
                id: 1,
                label: 'Website redesign',
            },
        },
    ],
    meta: {
        current_page: 1,
        last_page: 1,
        per_page: 10,
        total: 1,
    },
};

describe('ActivitiesIndex', () => {
    beforeEach(() => {
        vi.clearAllMocks();
        listActivities.mockResolvedValue(activityResponse);
    });

    it('loads and renders activity rows from the API', async () => {
        const wrapper = mount(ActivitiesIndex);

        await flushPromises();

        expect(listActivities).toHaveBeenCalledWith({
            page: 1,
            per_page: 10,
        });
        expect(wrapper.text()).toContain('Deal Website redesign moved from proposal_sent to won.');
        expect(wrapper.text()).toContain('Sales User');
        expect(wrapper.text()).toContain('Website redesign');
        expect(wrapper.text()).toContain('deal stage changed');
    });
});
