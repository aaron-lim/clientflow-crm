<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { CheckSquare, CircleCheck, Pencil, Plus, Trash2, X } from 'lucide-vue-next';

import {
    completeTask,
    createTask,
    deleteTask,
    listCompanies,
    listContacts,
    listDeals,
    listTasks,
    updateTask,
} from '../../../api/crm';
import PageHeader from '../../../app/layout/PageHeader.vue';
import Alert from '../../../app/ui/Alert.vue';
import Badge from '../../../app/ui/Badge.vue';
import Button from '../../../app/ui/Button.vue';
import Card from '../../../app/ui/Card.vue';
import DataTable from '../../../app/ui/DataTable.vue';
import DirectoryCard from '../../../app/ui/DirectoryCard.vue';
import FormActions from '../../../app/ui/FormActions.vue';
import FormInput from '../../../app/ui/FormInput.vue';
import FormSelect from '../../../app/ui/FormSelect.vue';
import FormTextarea from '../../../app/ui/FormTextarea.vue';
import Pagination from '../../../app/ui/Pagination.vue';
import RecordForm from '../../../app/ui/RecordForm.vue';
import RowActions from '../../../app/ui/RowActions.vue';
import StackedCell from '../../../app/ui/StackedCell.vue';
import StatusBadge from '../../../app/ui/StatusBadge.vue';
import TextCell from '../../../app/ui/TextCell.vue';
import Toolbar from '../../../app/ui/Toolbar.vue';

defineOptions({
    name: 'TasksIndex',
});

const statusOptions = [
    { value: '', label: 'All statuses' },
    { value: 'pending', label: 'Pending' },
    { value: 'completed', label: 'Completed' },
];
const formStatusOptions = statusOptions.slice(1);
const priorityOptions = [
    { value: '', label: 'All priorities' },
    { value: 'low', label: 'Low' },
    { value: 'medium', label: 'Medium' },
    { value: 'high', label: 'High' },
];
const formPriorityOptions = priorityOptions.slice(1);
const overdueOptions = [
    { value: '', label: 'All due dates' },
    { value: '1', label: 'Overdue' },
];

const tasks = ref([]);
const companies = ref([]);
const contacts = ref([]);
const deals = ref([]);
const meta = ref({
    current_page: 1,
    last_page: 1,
    per_page: 10,
    total: 0,
});
const filters = reactive({
    status: '',
    priority: '',
    overdue: '',
    page: 1,
    per_page: 10,
});
const form = reactive({
    company_id: '',
    contact_id: '',
    deal_id: '',
    title: '',
    description: '',
    due_date: '',
    priority: 'medium',
    status: 'pending',
});
const loading = ref(false);
const companiesLoading = ref(false);
const contactsLoading = ref(false);
const dealsLoading = ref(false);
const saving = ref(false);
const deletingId = ref(null);
const completingId = ref(null);
const editingId = ref(null);
const showForm = ref(false);
const pageError = ref(null);
const formError = ref(null);
const formErrors = ref({});

const columns = [
    { key: 'task', label: 'Task' },
    { key: 'status', label: 'Status' },
    { key: 'priority', label: 'Priority' },
    { key: 'assigned', label: 'Assigned' },
    { key: 'actions', label: 'Actions', align: 'right' },
];

const companyOptions = computed(() => [
    { value: '', label: 'No company' },
    ...companies.value.map((company) => ({ value: String(company.id), label: company.name })),
]);
const contactOptions = computed(() => [
    { value: '', label: 'No contact' },
    ...contacts.value.map((contact) => ({
        value: String(contact.id),
        label: `${contact.first_name} ${contact.last_name}`,
    })),
]);
const dealOptions = computed(() => [
    { value: '', label: 'No deal' },
    ...deals.value.map((deal) => ({ value: String(deal.id), label: deal.title })),
]);
const hasTasks = computed(() => tasks.value.length > 0);
const showingSummary = computed(() => {
    if (meta.value.total === 0) {
        return 'No tasks';
    }

    return `${tasks.value.length} of ${meta.value.total} tasks`;
});

async function loadCompanies() {
    companiesLoading.value = true;

    try {
        const response = await listCompanies({ per_page: 50 });

        companies.value = response.data;
    } finally {
        companiesLoading.value = false;
    }
}

async function loadContacts() {
    contactsLoading.value = true;

    try {
        const response = await listContacts({ per_page: 50 });

        contacts.value = response.data;
    } finally {
        contactsLoading.value = false;
    }
}

async function loadDeals() {
    dealsLoading.value = true;

    try {
        const response = await listDeals({ per_page: 50 });

        deals.value = response.data;
    } finally {
        dealsLoading.value = false;
    }
}

async function loadTasks() {
    loading.value = true;
    pageError.value = null;

    try {
        const response = await listTasks({
            overdue: filters.overdue,
            page: filters.page,
            per_page: filters.per_page,
            priority: filters.priority,
            status: filters.status,
        });

        tasks.value = response.data;
        meta.value = response.meta;
    } catch (requestError) {
        pageError.value = requestError.response?.data?.message ?? 'Unable to load tasks.';
    } finally {
        loading.value = false;
    }
}

function applyFilters() {
    filters.page = 1;

    return loadTasks();
}

function resetForm() {
    form.company_id = '';
    form.contact_id = '';
    form.deal_id = '';
    form.title = '';
    form.description = '';
    form.due_date = '';
    form.priority = 'medium';
    form.status = 'pending';
    editingId.value = null;
    formError.value = null;
    formErrors.value = {};
}

function openTaskForm() {
    resetForm();
    showForm.value = true;
}

function editTask(task) {
    resetForm();
    editingId.value = task.id;
    form.company_id = task.company?.id ? String(task.company.id) : '';
    form.contact_id = task.contact?.id ? String(task.contact.id) : '';
    form.deal_id = task.deal?.id ? String(task.deal.id) : '';
    form.title = task.title ?? '';
    form.description = task.description ?? '';
    form.due_date = task.due_date ?? '';
    form.priority = task.priority ?? 'medium';
    form.status = task.status ?? 'pending';
    showForm.value = true;
}

function closeTaskForm() {
    showForm.value = false;
    resetForm();
}

function toggleTaskForm() {
    if (showForm.value) {
        closeTaskForm();

        return;
    }

    openTaskForm();
}

function taskPayload() {
    return {
        ...form,
        company_id: form.company_id || null,
        contact_id: form.contact_id || null,
        deal_id: form.deal_id || null,
        due_date: form.due_date || null,
    };
}

async function submitTask() {
    if (saving.value) {
        return;
    }

    saving.value = true;

    try {
        if (editingId.value) {
            await updateTask(editingId.value, taskPayload());
        } else {
            await createTask(taskPayload());
        }

        closeTaskForm();
        filters.page = 1;
        await loadTasks();
    } catch (requestError) {
        formErrors.value = requestError.response?.data?.errors ?? {};
        formError.value = requestError.response?.data?.message ?? 'Unable to save task.';
    } finally {
        saving.value = false;
    }
}

async function markCompleted(task) {
    completingId.value = task.id;
    pageError.value = null;

    try {
        await completeTask(task.id);
        await loadTasks();
    } catch (requestError) {
        pageError.value = requestError.response?.data?.message ?? 'Unable to complete task.';
    } finally {
        completingId.value = null;
    }
}

async function removeTask(task) {
    if (! window.confirm(`Delete ${task.title}?`)) {
        return;
    }

    deletingId.value = task.id;
    pageError.value = null;

    try {
        await deleteTask(task.id);
        await loadTasks();
    } catch (requestError) {
        pageError.value = requestError.response?.data?.message ?? 'Unable to delete task.';
    } finally {
        deletingId.value = null;
    }
}

function goToPage(page) {
    if (page < 1 || page > meta.value.last_page || page === meta.value.current_page) {
        return;
    }

    filters.page = page;
    loadTasks();
}

onMounted(async () => {
    await Promise.all([loadCompanies(), loadContacts(), loadDeals(), loadTasks()]);
});
</script>

<template>
    <PageHeader
        eyebrow="CRM"
        title="Tasks"
        description="Manage CRM follow-ups across companies, contacts, and active deals."
    >
        <template #actions>
            <Button data-testid="show-task-form" shrink @click="toggleTaskForm">
                <X v-if="showForm" aria-hidden="true" />
                <Plus v-else aria-hidden="true" />
                {{ showForm ? 'Close' : 'New Task' }}
            </Button>
        </template>
    </PageHeader>

    <Toolbar form-test-id="task-filters" @submit="applyFilters">
        <template #filters>
            <FormSelect id="task-status" v-model="filters.status" :options="statusOptions" />
            <FormSelect id="task-priority" v-model="filters.priority" :options="priorityOptions" />
            <FormSelect id="task-overdue" v-model="filters.overdue" :options="overdueOptions" />
            <Button type="submit" variant="secondary" :loading="loading">Apply</Button>
        </template>
    </Toolbar>

    <Alert v-if="pageError" spaced>{{ pageError }}</Alert>

    <Card v-if="showForm" spaced>
        <RecordForm test-id="task-create-form" :error="formError" error-test-id="task-form-error" @submit="submitTask">
            <FormSelect
                id="task-company-input"
                v-model="form.company_id"
                label="Company"
                :options="companyOptions"
                :disabled="companiesLoading"
                :error="formErrors.company_id?.[0]"
            />
            <FormSelect
                id="task-contact-input"
                v-model="form.contact_id"
                label="Contact"
                :options="contactOptions"
                :disabled="contactsLoading"
                :error="formErrors.contact_id?.[0]"
            />
            <FormSelect
                id="task-deal-input"
                v-model="form.deal_id"
                label="Deal"
                :options="dealOptions"
                :disabled="dealsLoading"
                :error="formErrors.deal_id?.[0]"
            />
            <FormInput id="task-title" v-model="form.title" label="Title" :error="formErrors.title?.[0]" />
            <FormInput id="task-due-date" v-model="form.due_date" label="Due date" type="date" :error="formErrors.due_date?.[0]" />
            <FormSelect id="task-priority-input" v-model="form.priority" label="Priority" :options="formPriorityOptions" :error="formErrors.priority?.[0]" />
            <FormSelect id="task-status-input" v-model="form.status" label="Status" :options="formStatusOptions" :error="formErrors.status?.[0]" />
            <FormTextarea id="task-description" v-model="form.description" label="Description" :error="formErrors.description?.[0]" wide />
            <FormActions>
                <Button type="button" variant="secondary" :loading="saving" :show-loader="false" @click="closeTaskForm">Cancel</Button>
                <Button type="submit" :loading="saving">{{ editingId ? 'Update Task' : 'Create Task' }}</Button>
            </FormActions>
        </RecordForm>
    </Card>

    <DirectoryCard
        :icon="CheckSquare"
        title="Task Queue"
        :summary="showingSummary"
        :loading="loading"
        :has-rows="hasTasks"
        empty-title="No tasks yet"
        empty-description="Create a task to start tracking CRM follow-ups."
        @refresh="loadTasks"
    >
        <DataTable :columns="columns" :rows="tasks" min-width="980px">
            <template #cell-task="{ row: task }">
                <StackedCell :title="task.title" :details="[task.company?.name, task.deal?.title, task.due_date ? `Due ${task.due_date}` : null]" />
            </template>
            <template #cell-status="{ row: task }">
                <StatusBadge :status="task.status" />
            </template>
            <template #cell-priority="{ row: task }">
                <Badge :tone="task.priority === 'high' ? 'rose' : 'slate'">{{ task.priority }}</Badge>
            </template>
            <template #cell-assigned="{ row: task }">
                <TextCell :value="task.assigned_to?.name" />
            </template>
            <template #cell-actions="{ row: task }">
                <RowActions>
                    <Button
                        v-if="task.status !== 'completed'"
                        :data-testid="`complete-task-${task.id}`"
                        variant="secondary"
                        size="sm"
                        :loading="completingId === task.id"
                        @click="markCompleted(task)"
                    >
                        <CircleCheck aria-hidden="true" />
                        Complete
                    </Button>
                    <Button :data-testid="`edit-task-${task.id}`" variant="secondary" size="sm" @click="editTask(task)">
                        <Pencil aria-hidden="true" />
                        Edit
                    </Button>
                    <Button
                        variant="danger"
                        size="sm"
                        :loading="deletingId === task.id"
                        @click="removeTask(task)"
                    >
                        <Trash2 aria-hidden="true" />
                        Delete
                    </Button>
                </RowActions>
            </template>
        </DataTable>

        <Pagination :meta="meta" @change="goToPage" />
    </DirectoryCard>
</template>
