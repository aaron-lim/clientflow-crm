import { flushPromises, mount } from '@vue/test-utils';
import { nextTick } from 'vue';
import { beforeEach, describe, expect, it, vi } from 'vitest';

import ContactsIndex from '../modules/crm/pages/ContactsIndex.vue';
import { createContact, deleteContact, listCompanies, listContacts, updateContact } from '../api/crm';

vi.mock('../api/crm', () => ({
    createContact: vi.fn(),
    deleteContact: vi.fn(),
    listCompanies: vi.fn(),
    listContacts: vi.fn(),
    updateContact: vi.fn(),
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
            phone: '+1 555 123 4567',
            job_title: 'Operations Director',
            company: {
                id: 1,
                name: 'Acme Studio',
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

describe('ContactsIndex', () => {
    beforeEach(() => {
        vi.clearAllMocks();
        listCompanies.mockResolvedValue(companyResponse);
        listContacts.mockResolvedValue(contactResponse);
    });

    it('loads and renders contacts from the API', async () => {
        const wrapper = mount(ContactsIndex);

        await flushPromises();

        expect(listContacts).toHaveBeenCalledWith({
            company_id: '',
            page: 1,
            per_page: 10,
            search: '',
        });
        expect(listCompanies).toHaveBeenCalledWith({ per_page: 50 });
        expect(wrapper.text()).toContain('Sarah Lee');
        expect(wrapper.text()).toContain('sarah@acme.example');
        expect(wrapper.text()).toContain('Acme Studio');
    });

    it('applies search and company filters without leaving the page', async () => {
        const wrapper = mount(ContactsIndex);
        await flushPromises();

        listContacts.mockClear();
        await wrapper.find('#contact-search').setValue('sarah');
        await wrapper.find('#contact-company').setValue('1');
        await wrapper.find('form[data-testid="contact-filters"]').trigger('submit');
        await flushPromises();

        expect(listContacts).toHaveBeenCalledWith({
            company_id: '1',
            page: 1,
            per_page: 10,
            search: 'sarah',
        });
    });

    it('creates a contact and refreshes the list', async () => {
        createContact.mockResolvedValue({
            data: {
                id: 2,
                first_name: 'New',
                last_name: 'Contact',
            },
        });

        const wrapper = mount(ContactsIndex);
        await flushPromises();

        await wrapper.find('button[data-testid="show-contact-form"]').trigger('click');
        await wrapper.find('#contact-company-input').setValue('1');
        await wrapper.find('#contact-first-name').setValue('New');
        await wrapper.find('#contact-last-name').setValue('Contact');
        await wrapper.find('#contact-email').setValue('new@acme.example');
        await wrapper.find('form[data-testid="contact-create-form"]').trigger('submit');
        await flushPromises();

        expect(createContact).toHaveBeenCalledWith(expect.objectContaining({
            company_id: '1',
            first_name: 'New',
            last_name: 'Contact',
            email: 'new@acme.example',
        }));
        expect(listContacts).toHaveBeenCalledTimes(2);
    });

    it('updates a contact from the directory row action', async () => {
        updateContact.mockResolvedValue({
            data: {
                id: 1,
                first_name: 'Updated',
                last_name: 'Lee',
            },
        });

        const wrapper = mount(ContactsIndex);
        await flushPromises();

        await wrapper.find('button[data-testid="edit-contact-1"]').trigger('click');
        expect(wrapper.find('form[data-testid="contact-create-form"]').exists()).toBe(true);
        expect(wrapper.find('#contact-first-name').element.value).toBe('Sarah');

        await wrapper.find('#contact-first-name').setValue('Updated');
        await wrapper.find('#contact-job-title').setValue('Revenue Lead');
        await wrapper.find('form[data-testid="contact-create-form"]').trigger('submit');
        await flushPromises();

        expect(updateContact).toHaveBeenCalledWith(1, expect.objectContaining({
            first_name: 'Updated',
            job_title: 'Revenue Lead',
        }));
        expect(listContacts).toHaveBeenCalledTimes(2);
    });

    it('deletes a contact after confirmation and refreshes the list', async () => {
        const confirmSpy = vi.spyOn(window, 'confirm').mockReturnValue(true);
        deleteContact.mockResolvedValue({});

        const wrapper = mount(ContactsIndex);
        await flushPromises();

        const deleteButton = wrapper.findAll('button').find((button) => button.text().includes('Delete'));
        await deleteButton.trigger('click');
        await flushPromises();

        expect(confirmSpy).toHaveBeenCalledWith('Delete Sarah Lee?');
        expect(deleteContact).toHaveBeenCalledWith(1);
        expect(listContacts).toHaveBeenCalledTimes(2);

        confirmSpy.mockRestore();
    });

    it('keeps contact creation errors inside the form without refreshing the directory', async () => {
        createContact.mockRejectedValueOnce({
            response: {
                data: {
                    message: 'The given data was invalid.',
                    errors: {
                        email: ['The email field must be a valid email address.'],
                    },
                },
            },
        });

        const wrapper = mount(ContactsIndex);
        await flushPromises();

        await wrapper.find('button[data-testid="show-contact-form"]').trigger('click');
        await wrapper.find('#contact-company-input').setValue('1');
        await wrapper.find('#contact-first-name').setValue('New');
        await wrapper.find('#contact-last-name').setValue('Contact');
        await wrapper.find('#contact-email').setValue('not-an-email');
        await wrapper.find('form[data-testid="contact-create-form"]').trigger('submit');
        await flushPromises();

        expect(wrapper.find('[data-testid="contact-form-error"]').text()).toContain('The given data was invalid.');
        expect(wrapper.find('form[data-testid="contact-create-form"]').exists()).toBe(true);
        expect(wrapper.text()).toContain('The email field must be a valid email address.');
        expect(listContacts).toHaveBeenCalledTimes(1);
    });

    it('keeps the current validation error visible while resubmitting', async () => {
        createContact.mockRejectedValueOnce({
            response: {
                data: {
                    message: 'The given data was invalid.',
                    errors: {
                        email: ['The email field must be a valid email address.'],
                    },
                },
            },
        });

        const wrapper = mount(ContactsIndex);
        await flushPromises();

        await wrapper.find('button[data-testid="show-contact-form"]').trigger('click');
        await wrapper.find('#contact-company-input').setValue('1');
        await wrapper.find('#contact-first-name').setValue('New');
        await wrapper.find('#contact-last-name').setValue('Contact');
        await wrapper.find('#contact-email').setValue('not-an-email');
        await wrapper.find('form[data-testid="contact-create-form"]').trigger('submit');
        await flushPromises();

        createContact.mockReturnValueOnce(new Promise(() => {}));
        await wrapper.find('form[data-testid="contact-create-form"]').trigger('submit');
        await nextTick();

        const cancelButton = wrapper.findAll('button').find((button) => button.text().includes('Cancel'));
        const createButton = wrapper.findAll('button').find((button) => button.text().includes('Create Contact'));

        expect(wrapper.find('[data-testid="contact-form-error"]').text()).toContain('The given data was invalid.');
        expect(wrapper.text()).toContain('The email field must be a valid email address.');
        expect(cancelButton.attributes('disabled')).toBeUndefined();
        expect(createButton.attributes('disabled')).toBeUndefined();
        expect(createButton.find('[data-testid="button-loader"]').exists()).toBe(false);
    });

    it('clears contact form errors when the form is closed or cancelled', async () => {
        createContact.mockRejectedValue({
            response: {
                data: {
                    message: 'The first name field is required.',
                    errors: {
                        first_name: ['The first name field is required.'],
                    },
                },
            },
        });

        const wrapper = mount(ContactsIndex);
        await flushPromises();

        await wrapper.find('button[data-testid="show-contact-form"]').trigger('click');
        await wrapper.find('form[data-testid="contact-create-form"]').trigger('submit');
        await flushPromises();

        expect(wrapper.find('[data-testid="contact-form-error"]').text()).toContain('The first name field is required.');

        await wrapper.find('button[data-testid="show-contact-form"]').trigger('click');
        expect(wrapper.find('form[data-testid="contact-create-form"]').exists()).toBe(false);

        await wrapper.find('button[data-testid="show-contact-form"]').trigger('click');
        expect(wrapper.find('[data-testid="contact-form-error"]').exists()).toBe(false);
        expect(wrapper.text()).not.toContain('The first name field is required.');

        await wrapper.find('form[data-testid="contact-create-form"]').trigger('submit');
        await flushPromises();
        expect(wrapper.find('[data-testid="contact-form-error"]').text()).toContain('The first name field is required.');

        const cancelButton = wrapper.findAll('button').find((button) => button.text().includes('Cancel'));
        await cancelButton.trigger('click');
        expect(wrapper.find('form[data-testid="contact-create-form"]').exists()).toBe(false);

        await wrapper.find('button[data-testid="show-contact-form"]').trigger('click');
        expect(wrapper.find('[data-testid="contact-form-error"]').exists()).toBe(false);
        expect(wrapper.text()).not.toContain('The first name field is required.');
    });
});
