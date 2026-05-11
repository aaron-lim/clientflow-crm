import { flushPromises, mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';

import DealsIndex from '../modules/crm/pages/DealsIndex.vue';
import { createDeal, deleteDeal, listCompanies, listContacts, listDeals, updateDeal, updateDealStage } from '../api/crm';

vi.mock('../api/crm', () => ({
    createDeal: vi.fn(),
    deleteDeal: vi.fn(),
    listCompanies: vi.fn(),
    listContacts: vi.fn(),
    listDeals: vi.fn(),
    updateDeal: vi.fn(),
    updateDealStage: vi.fn(),
}));

const companyResponse = {
    data: [
        {
            id: 1,
            name: 'Acme Studio',
        },
    ],
    meta: {
        current_page: 1,
        last_page: 1,
        per_page: 50,
        total: 1,
    },
};

const contactResponse = {
    data: [
        {
            id: 1,
            first_name: 'Sarah',
            last_name: 'Lee',
            email: 'sarah@acme.example',
            company: {
                id: 1,
                name: 'Acme Studio',
            },
        },
    ],
    meta: {
        current_page: 1,
        last_page: 1,
        per_page: 50,
        total: 1,
    },
};

const dealResponse = {
    data: [
        {
            id: 1,
            title: 'Website redesign',
            value: '2500.00',
            stage: 'proposal_sent',
            expected_close_date: '2026-06-15',
            notes: 'Inbound lead.',
            company: {
                id: 1,
                name: 'Acme Studio',
            },
            contact: {
                id: 1,
                first_name: 'Sarah',
                last_name: 'Lee',
                email: 'sarah@acme.example',
            },
            owner: {
                id: 2,
                name: 'Sales User',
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

describe('DealsIndex', () => {
    beforeEach(() => {
        vi.clearAllMocks();
        listCompanies.mockResolvedValue(companyResponse);
        listContacts.mockResolvedValue(contactResponse);
        listDeals.mockResolvedValue(dealResponse);
    });

    it('loads and renders deals from the API', async () => {
        const wrapper = mount(DealsIndex);

        await flushPromises();

        expect(listDeals).toHaveBeenCalledWith({
            owner_id: '',
            page: 1,
            per_page: 10,
            search: '',
            stage: '',
        });
        expect(listCompanies).toHaveBeenCalledWith({ per_page: 50 });
        expect(listContacts).toHaveBeenCalledWith({ per_page: 50 });
        expect(wrapper.text()).toContain('Website redesign');
        expect(wrapper.text()).toContain('Acme Studio');
        expect(wrapper.text()).toContain('$2,500.00');
    });

    it('applies search, stage, and owner filters without leaving the page', async () => {
        const wrapper = mount(DealsIndex);
        await flushPromises();

        listDeals.mockClear();
        await wrapper.find('#deal-search').setValue('website');
        await wrapper.find('#deal-stage').setValue('proposal_sent');
        await wrapper.find('#deal-owner').setValue('2');
        await wrapper.find('form[data-testid="deal-filters"]').trigger('submit');
        await flushPromises();

        expect(listDeals).toHaveBeenCalledWith({
            owner_id: '2',
            page: 1,
            per_page: 10,
            search: 'website',
            stage: 'proposal_sent',
        });
    });

    it('creates a deal and refreshes the list', async () => {
        createDeal.mockResolvedValue({
            data: {
                id: 2,
                title: 'New Deal',
            },
        });

        const wrapper = mount(DealsIndex);
        await flushPromises();

        await wrapper.find('button[data-testid="show-deal-form"]').trigger('click');
        await wrapper.find('#deal-company-input').setValue('1');
        await wrapper.find('#deal-contact-input').setValue('1');
        await wrapper.find('#deal-title').setValue('New Deal');
        await wrapper.find('#deal-value').setValue('5000');
        await wrapper.find('#deal-stage-input').setValue('new_lead');
        await wrapper.find('form[data-testid="deal-create-form"]').trigger('submit');
        await flushPromises();

        expect(createDeal).toHaveBeenCalledWith(expect.objectContaining({
            company_id: '1',
            contact_id: '1',
            title: 'New Deal',
            value: '5000',
            stage: 'new_lead',
        }));
        expect(listDeals).toHaveBeenCalledTimes(2);
    });

    it('updates a deal from the directory row action', async () => {
        updateDeal.mockResolvedValue({
            data: {
                id: 1,
                title: 'Updated Deal',
            },
        });

        const wrapper = mount(DealsIndex);
        await flushPromises();

        await wrapper.find('button[data-testid="edit-deal-1"]').trigger('click');
        expect(wrapper.find('form[data-testid="deal-create-form"]').exists()).toBe(true);
        expect(wrapper.find('#deal-title').element.value).toBe('Website redesign');

        await wrapper.find('#deal-title').setValue('Updated Deal');
        await wrapper.find('#deal-stage-input').setValue('negotiation');
        await wrapper.find('form[data-testid="deal-create-form"]').trigger('submit');
        await flushPromises();

        expect(updateDeal).toHaveBeenCalledWith(1, expect.objectContaining({
            title: 'Updated Deal',
            stage: 'negotiation',
        }));
        expect(listDeals).toHaveBeenCalledTimes(2);
    });

    it('clears deal form errors when the form is closed or cancelled', async () => {
        createDeal.mockRejectedValue({
            response: {
                data: {
                    message: 'The title field is required.',
                    errors: {
                        title: ['The title field is required.'],
                    },
                },
            },
        });

        const wrapper = mount(DealsIndex);
        await flushPromises();

        await wrapper.find('button[data-testid="show-deal-form"]').trigger('click');
        await wrapper.find('form[data-testid="deal-create-form"]').trigger('submit');
        await flushPromises();

        expect(wrapper.find('[data-testid="deal-form-error"]').text()).toContain('The title field is required.');

        await wrapper.find('button[data-testid="show-deal-form"]').trigger('click');
        expect(wrapper.find('form[data-testid="deal-create-form"]').exists()).toBe(false);

        await wrapper.find('button[data-testid="show-deal-form"]').trigger('click');
        expect(wrapper.find('[data-testid="deal-form-error"]').exists()).toBe(false);
        expect(wrapper.text()).not.toContain('The title field is required.');

        await wrapper.find('form[data-testid="deal-create-form"]').trigger('submit');
        await flushPromises();
        expect(wrapper.find('[data-testid="deal-form-error"]').text()).toContain('The title field is required.');

        const cancelButton = wrapper.findAll('button').find((button) => button.text().includes('Cancel'));
        await cancelButton.trigger('click');
        expect(wrapper.find('form[data-testid="deal-create-form"]').exists()).toBe(false);

        await wrapper.find('button[data-testid="show-deal-form"]').trigger('click');
        expect(wrapper.find('[data-testid="deal-form-error"]').exists()).toBe(false);
        expect(wrapper.text()).not.toContain('The title field is required.');
    });

    it('deletes a deal after confirmation and refreshes the list', async () => {
        const confirmSpy = vi.spyOn(window, 'confirm').mockReturnValue(true);
        deleteDeal.mockResolvedValue({});

        const wrapper = mount(DealsIndex);
        await flushPromises();

        const deleteButton = wrapper.findAll('button').find((button) => button.text().includes('Delete'));
        await deleteButton.trigger('click');
        await flushPromises();

        expect(confirmSpy).toHaveBeenCalledWith('Delete Website redesign?');
        expect(deleteDeal).toHaveBeenCalledWith(1);
        expect(listDeals).toHaveBeenCalledTimes(2);

        confirmSpy.mockRestore();
    });

    it('updates a deal stage inline', async () => {
        updateDealStage.mockResolvedValue({
            data: {
                id: 1,
                stage: 'won',
            },
        });

        const wrapper = mount(DealsIndex);
        await flushPromises();

        await wrapper.find('#deal-stage-1').setValue('won');
        await flushPromises();

        expect(updateDealStage).toHaveBeenCalledWith(1, 'won');
        expect(listDeals).toHaveBeenCalledTimes(2);
    });
});
