import { flushPromises, mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';

import TasksIndex from '../modules/crm/pages/TasksIndex.vue';
import { completeTask, createTask, deleteTask, listCompanies, listContacts, listDeals, listTasks, updateTask } from '../api/crm';

vi.mock('../api/crm', () => ({
    completeTask: vi.fn(),
    createTask: vi.fn(),
    deleteTask: vi.fn(),
    listCompanies: vi.fn(),
    listContacts: vi.fn(),
    listDeals: vi.fn(),
    listTasks: vi.fn(),
    updateTask: vi.fn(),
}));

const companyResponse = {
    data: [{ id: 1, name: 'Acme Studio' }],
    meta: { current_page: 1, last_page: 1, per_page: 50, total: 1 },
};

const contactResponse = {
    data: [
        {
            id: 1,
            first_name: 'Sarah',
            last_name: 'Lee',
            company: { id: 1, name: 'Acme Studio' },
        },
    ],
    meta: { current_page: 1, last_page: 1, per_page: 50, total: 1 },
};

const dealResponse = {
    data: [
        {
            id: 1,
            title: 'Website redesign',
            company: { id: 1, name: 'Acme Studio' },
        },
    ],
    meta: { current_page: 1, last_page: 1, per_page: 50, total: 1 },
};

const taskResponse = {
    data: [
        {
            id: 1,
            title: 'Follow up on proposal',
            description: 'Send revised scope.',
            due_date: '2026-06-20',
            priority: 'high',
            status: 'pending',
            completed_at: null,
            company: { id: 1, name: 'Acme Studio' },
            contact: { id: 1, first_name: 'Sarah', last_name: 'Lee' },
            deal: { id: 1, title: 'Website redesign' },
            assigned_to: { id: 2, name: 'Sales User' },
        },
    ],
    meta: { current_page: 1, last_page: 1, per_page: 10, total: 1 },
};

describe('TasksIndex', () => {
    beforeEach(() => {
        vi.clearAllMocks();
        listCompanies.mockResolvedValue(companyResponse);
        listContacts.mockResolvedValue(contactResponse);
        listDeals.mockResolvedValue(dealResponse);
        listTasks.mockResolvedValue(taskResponse);
    });

    it('loads and renders tasks from the API', async () => {
        const wrapper = mount(TasksIndex);

        await flushPromises();

        expect(listTasks).toHaveBeenCalledWith({
            overdue: '',
            page: 1,
            per_page: 10,
            priority: '',
            status: '',
        });
        expect(listCompanies).toHaveBeenCalledWith({ per_page: 50 });
        expect(listContacts).toHaveBeenCalledWith({ per_page: 50 });
        expect(listDeals).toHaveBeenCalledWith({ per_page: 50 });
        expect(wrapper.text()).toContain('Follow up on proposal');
        expect(wrapper.text()).toContain('Acme Studio');
        expect(wrapper.text()).toContain('Sales User');
    });

    it('applies status, priority, and overdue filters without leaving the page', async () => {
        const wrapper = mount(TasksIndex);
        await flushPromises();

        listTasks.mockClear();
        await wrapper.find('#task-status').setValue('pending');
        await wrapper.find('#task-priority').setValue('high');
        await wrapper.find('#task-overdue').setValue('1');
        await wrapper.find('form[data-testid="task-filters"]').trigger('submit');
        await flushPromises();

        expect(listTasks).toHaveBeenCalledWith({
            overdue: '1',
            page: 1,
            per_page: 10,
            priority: 'high',
            status: 'pending',
        });
    });

    it('creates a task and refreshes the list', async () => {
        createTask.mockResolvedValue({
            data: { id: 2, title: 'New Task' },
        });

        const wrapper = mount(TasksIndex);
        await flushPromises();

        await wrapper.find('button[data-testid="show-task-form"]').trigger('click');
        await wrapper.find('#task-title').setValue('New Task');
        await wrapper.find('#task-company-input').setValue('1');
        await wrapper.find('#task-contact-input').setValue('1');
        await wrapper.find('#task-deal-input').setValue('1');
        await wrapper.find('#task-priority-input').setValue('high');
        await wrapper.find('#task-status-input').setValue('pending');
        await wrapper.find('form[data-testid="task-create-form"]').trigger('submit');
        await flushPromises();

        expect(createTask).toHaveBeenCalledWith(expect.objectContaining({
            company_id: '1',
            contact_id: '1',
            deal_id: '1',
            title: 'New Task',
            priority: 'high',
            status: 'pending',
        }));
        expect(listTasks).toHaveBeenCalledTimes(2);
    });

    it('updates a task from the directory row action', async () => {
        updateTask.mockResolvedValue({
            data: { id: 1, title: 'Updated Task' },
        });

        const wrapper = mount(TasksIndex);
        await flushPromises();

        await wrapper.find('button[data-testid="edit-task-1"]').trigger('click');
        expect(wrapper.find('form[data-testid="task-create-form"]').exists()).toBe(true);
        expect(wrapper.find('#task-title').element.value).toBe('Follow up on proposal');

        await wrapper.find('#task-title').setValue('Updated Task');
        await wrapper.find('#task-priority-input').setValue('medium');
        await wrapper.find('form[data-testid="task-create-form"]').trigger('submit');
        await flushPromises();

        expect(updateTask).toHaveBeenCalledWith(1, expect.objectContaining({
            title: 'Updated Task',
            priority: 'medium',
        }));
        expect(listTasks).toHaveBeenCalledTimes(2);
    });

    it('clears task form errors when the form is closed or cancelled', async () => {
        createTask.mockRejectedValue({
            response: {
                data: {
                    message: 'The title field is required.',
                    errors: {
                        title: ['The title field is required.'],
                    },
                },
            },
        });

        const wrapper = mount(TasksIndex);
        await flushPromises();

        await wrapper.find('button[data-testid="show-task-form"]').trigger('click');
        await wrapper.find('form[data-testid="task-create-form"]').trigger('submit');
        await flushPromises();

        expect(wrapper.find('[data-testid="task-form-error"]').text()).toContain('The title field is required.');

        await wrapper.find('button[data-testid="show-task-form"]').trigger('click');
        expect(wrapper.find('form[data-testid="task-create-form"]').exists()).toBe(false);

        await wrapper.find('button[data-testid="show-task-form"]').trigger('click');
        expect(wrapper.find('[data-testid="task-form-error"]').exists()).toBe(false);
        expect(wrapper.text()).not.toContain('The title field is required.');

        await wrapper.find('form[data-testid="task-create-form"]').trigger('submit');
        await flushPromises();
        expect(wrapper.find('[data-testid="task-form-error"]').text()).toContain('The title field is required.');

        const cancelButton = wrapper.findAll('button').find((button) => button.text().includes('Cancel'));
        await cancelButton.trigger('click');
        expect(wrapper.find('form[data-testid="task-create-form"]').exists()).toBe(false);

        await wrapper.find('button[data-testid="show-task-form"]').trigger('click');
        expect(wrapper.find('[data-testid="task-form-error"]').exists()).toBe(false);
        expect(wrapper.text()).not.toContain('The title field is required.');
    });

    it('deletes a task after confirmation and refreshes the list', async () => {
        const confirmSpy = vi.spyOn(window, 'confirm').mockReturnValue(true);
        deleteTask.mockResolvedValue({});

        const wrapper = mount(TasksIndex);
        await flushPromises();

        const deleteButton = wrapper.findAll('button').find((button) => button.text().includes('Delete'));
        await deleteButton.trigger('click');
        await flushPromises();

        expect(confirmSpy).toHaveBeenCalledWith('Delete Follow up on proposal?');
        expect(deleteTask).toHaveBeenCalledWith(1);
        expect(listTasks).toHaveBeenCalledTimes(2);

        confirmSpy.mockRestore();
    });

    it('marks a pending task as completed', async () => {
        completeTask.mockResolvedValue({
            data: { id: 1, status: 'completed' },
        });

        const wrapper = mount(TasksIndex);
        await flushPromises();

        await wrapper.find('button[data-testid="complete-task-1"]').trigger('click');
        await flushPromises();

        expect(completeTask).toHaveBeenCalledWith(1);
        expect(listTasks).toHaveBeenCalledTimes(2);
    });
});
