import { flushPromises, mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';

import CompaniesIndex from '../modules/crm/pages/CompaniesIndex.vue';
import { createCompany, deleteCompany, listCompanies, updateCompany } from '../api/crm';

vi.mock('../api/crm', () => ({
    createCompany: vi.fn(),
    deleteCompany: vi.fn(),
    listCompanies: vi.fn(),
    updateCompany: vi.fn(),
}));

const companyResponse = {
    data: [
        {
            id: 1,
            name: 'Acme Studio',
            website: 'https://acme.example',
            industry: 'Design',
            email: 'hello@acme.example',
            phone: '+1 555 100 2000',
            status: 'lead',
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

describe('CompaniesIndex', () => {
    beforeEach(() => {
        vi.clearAllMocks();
        listCompanies.mockResolvedValue(companyResponse);
    });

    it('loads and renders companies from the API', async () => {
        const wrapper = mount(CompaniesIndex);

        await flushPromises();

        expect(listCompanies).toHaveBeenCalledWith({
            page: 1,
            per_page: 10,
            search: '',
            status: '',
        });
        expect(wrapper.text()).toContain('Acme Studio');
        expect(wrapper.text()).toContain('hello@acme.example');
        expect(wrapper.text()).toContain('Sales User');
    });

    it('applies search and status filters without leaving the page', async () => {
        const wrapper = mount(CompaniesIndex);
        await flushPromises();

        listCompanies.mockClear();
        await wrapper.find('#company-search').setValue('acme');
        await wrapper.find('#company-status').setValue('lead');
        await wrapper.find('form[data-testid="company-filters"]').trigger('submit');
        await flushPromises();

        expect(listCompanies).toHaveBeenCalledWith({
            page: 1,
            per_page: 10,
            search: 'acme',
            status: 'lead',
        });
    });

    it('creates a company and refreshes the list', async () => {
        createCompany.mockResolvedValue({
            data: {
                id: 2,
                name: 'New Company',
            },
        });

        const wrapper = mount(CompaniesIndex);
        await flushPromises();

        await wrapper.find('button[data-testid="show-company-form"]').trigger('click');
        await wrapper.find('#company-name').setValue('New Company');
        await wrapper.find('#company-status-input').setValue('customer');
        await wrapper.find('form[data-testid="company-create-form"]').trigger('submit');
        await flushPromises();

        expect(createCompany).toHaveBeenCalledWith(expect.objectContaining({
            name: 'New Company',
            status: 'customer',
        }));
        expect(listCompanies).toHaveBeenCalledTimes(2);
    });

    it('updates a company from the directory row action', async () => {
        updateCompany.mockResolvedValue({
            data: {
                id: 1,
                name: 'Updated Studio',
            },
        });

        const wrapper = mount(CompaniesIndex);
        await flushPromises();

        await wrapper.find('button[data-testid="edit-company-1"]').trigger('click');
        expect(wrapper.find('form[data-testid="company-create-form"]').exists()).toBe(true);
        expect(wrapper.find('#company-name').element.value).toBe('Acme Studio');

        await wrapper.find('#company-name').setValue('Updated Studio');
        await wrapper.find('#company-status-input').setValue('customer');
        await wrapper.find('form[data-testid="company-create-form"]').trigger('submit');
        await flushPromises();

        expect(updateCompany).toHaveBeenCalledWith(1, expect.objectContaining({
            name: 'Updated Studio',
            status: 'customer',
        }));
        expect(listCompanies).toHaveBeenCalledTimes(2);
    });

    it('deletes a company after confirmation and refreshes the list', async () => {
        const confirmSpy = vi.spyOn(window, 'confirm').mockReturnValue(true);
        deleteCompany.mockResolvedValue({});

        const wrapper = mount(CompaniesIndex);
        await flushPromises();

        const deleteButton = wrapper.findAll('button').find((button) => button.text().includes('Delete'));
        await deleteButton.trigger('click');
        await flushPromises();

        expect(confirmSpy).toHaveBeenCalledWith('Delete Acme Studio?');
        expect(deleteCompany).toHaveBeenCalledWith(1);
        expect(listCompanies).toHaveBeenCalledTimes(2);

        confirmSpy.mockRestore();
    });

    it('clears company form errors when the form is closed or cancelled', async () => {
        createCompany.mockRejectedValue({
            response: {
                data: {
                    message: 'The name field is required.',
                    errors: {
                        name: ['The name field is required.'],
                    },
                },
            },
        });

        const wrapper = mount(CompaniesIndex);
        await flushPromises();

        await wrapper.find('button[data-testid="show-company-form"]').trigger('click');
        await wrapper.find('form[data-testid="company-create-form"]').trigger('submit');
        await flushPromises();

        expect(wrapper.find('[data-testid="company-form-error"]').text()).toContain('The name field is required.');

        await wrapper.find('button[data-testid="show-company-form"]').trigger('click');
        expect(wrapper.find('form[data-testid="company-create-form"]').exists()).toBe(false);

        await wrapper.find('button[data-testid="show-company-form"]').trigger('click');
        expect(wrapper.find('[data-testid="company-form-error"]').exists()).toBe(false);
        expect(wrapper.text()).not.toContain('The name field is required.');

        await wrapper.find('form[data-testid="company-create-form"]').trigger('submit');
        await flushPromises();
        expect(wrapper.find('[data-testid="company-form-error"]').text()).toContain('The name field is required.');

        const cancelButton = wrapper.findAll('button').find((button) => button.text().includes('Cancel'));
        await cancelButton.trigger('click');
        expect(wrapper.find('form[data-testid="company-create-form"]').exists()).toBe(false);

        await wrapper.find('button[data-testid="show-company-form"]').trigger('click');
        expect(wrapper.find('[data-testid="company-form-error"]').exists()).toBe(false);
        expect(wrapper.text()).not.toContain('The name field is required.');
    });
});
