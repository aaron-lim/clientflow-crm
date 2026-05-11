<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { ContactRound, Pencil, Plus, Trash2, X } from 'lucide-vue-next';

import { createContact, deleteContact, listCompanies, listContacts, updateContact } from '../../../api/crm';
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
import Pagination from '../../../app/ui/Pagination.vue';
import RecordForm from '../../../app/ui/RecordForm.vue';
import RowActions from '../../../app/ui/RowActions.vue';
import SearchInput from '../../../app/ui/SearchInput.vue';
import StackedCell from '../../../app/ui/StackedCell.vue';
import TextCell from '../../../app/ui/TextCell.vue';
import Toolbar from '../../../app/ui/Toolbar.vue';

defineOptions({
    name: 'ContactsIndex',
});

const contacts = ref([]);
const companies = ref([]);
const meta = ref({
    current_page: 1,
    last_page: 1,
    per_page: 10,
    total: 0,
});
const filters = reactive({
    search: '',
    company_id: '',
    page: 1,
    per_page: 10,
});
const form = reactive({
    company_id: '',
    first_name: '',
    last_name: '',
    email: '',
    phone: '',
    job_title: '',
});
const loading = ref(false);
const companiesLoading = ref(false);
const saving = ref(false);
const deletingId = ref(null);
const editingId = ref(null);
const showForm = ref(false);
const pageError = ref(null);
const formError = ref(null);
const formErrors = ref({});

const columns = [
    { key: 'contact', label: 'Contact' },
    { key: 'company', label: 'Company' },
    { key: 'job_title', label: 'Job title' },
    { key: 'owner', label: 'Owner' },
    { key: 'actions', label: 'Actions', align: 'right' },
];

const companyOptions = computed(() => [
    { value: '', label: 'All companies' },
    ...companies.value.map((company) => ({ value: String(company.id), label: company.name })),
]);
const companyFormOptions = computed(() => companies.value.map((company) => ({ value: String(company.id), label: company.name })));
const hasContacts = computed(() => contacts.value.length > 0);
const showingSummary = computed(() => {
    if (meta.value.total === 0) {
        return 'No contacts';
    }

    return `${contacts.value.length} of ${meta.value.total} contacts`;
});

async function loadCompanies() {
    companiesLoading.value = true;

    try {
        const response = await listCompanies({ per_page: 50 });

        companies.value = response.data;
        form.company_id ||= response.data[0]?.id ? String(response.data[0].id) : '';
    } finally {
        companiesLoading.value = false;
    }
}

async function loadContacts() {
    loading.value = true;
    pageError.value = null;

    try {
        const response = await listContacts({
            company_id: filters.company_id,
            page: filters.page,
            per_page: filters.per_page,
            search: filters.search,
        });

        contacts.value = response.data;
        meta.value = response.meta;
    } catch (requestError) {
        pageError.value = requestError.response?.data?.message ?? 'Unable to load contacts.';
    } finally {
        loading.value = false;
    }
}

function applyFilters() {
    filters.page = 1;

    return loadContacts();
}

function resetForm() {
    form.company_id = companies.value[0]?.id ? String(companies.value[0].id) : '';
    form.first_name = '';
    form.last_name = '';
    form.email = '';
    form.phone = '';
    form.job_title = '';
    editingId.value = null;
    formError.value = null;
    formErrors.value = {};
}

function openContactForm() {
    resetForm();
    showForm.value = true;
}

function editContact(contact) {
    resetForm();
    editingId.value = contact.id;
    form.company_id = contact.company?.id ? String(contact.company.id) : '';
    form.first_name = contact.first_name ?? '';
    form.last_name = contact.last_name ?? '';
    form.email = contact.email ?? '';
    form.phone = contact.phone ?? '';
    form.job_title = contact.job_title ?? '';
    showForm.value = true;
}

function closeContactForm() {
    showForm.value = false;
    resetForm();
}

function toggleContactForm() {
    if (showForm.value) {
        closeContactForm();

        return;
    }

    openContactForm();
}

async function submitContact() {
    if (saving.value) {
        return;
    }

    saving.value = true;

    try {
        if (editingId.value) {
            await updateContact(editingId.value, { ...form });
        } else {
            await createContact({ ...form });
        }

        closeContactForm();
        filters.page = 1;
        await loadContacts();
    } catch (requestError) {
        formErrors.value = requestError.response?.data?.errors ?? {};
        formError.value = requestError.response?.data?.message ?? 'Unable to create contact.';
    } finally {
        saving.value = false;
    }
}

async function removeContact(contact) {
    if (! window.confirm(`Delete ${contact.first_name} ${contact.last_name}?`)) {
        return;
    }

    deletingId.value = contact.id;
    pageError.value = null;

    try {
        await deleteContact(contact.id);
        await loadContacts();
    } catch (requestError) {
        pageError.value = requestError.response?.data?.message ?? 'Unable to delete contact.';
    } finally {
        deletingId.value = null;
    }
}

function goToPage(page) {
    if (page < 1 || page > meta.value.last_page || page === meta.value.current_page) {
        return;
    }

    filters.page = page;
    loadContacts();
}

onMounted(async () => {
    await Promise.all([loadCompanies(), loadContacts()]);
});
</script>

<template>
    <PageHeader
        eyebrow="CRM"
        title="Contacts"
        description="Track the people connected to each company, including ownership, job title, and direct contact details."
    >
        <template #actions>
            <Button data-testid="show-contact-form" shrink :disabled="companies.length === 0" @click="toggleContactForm">
                <X v-if="showForm" aria-hidden="true" />
                <Plus v-else aria-hidden="true" />
                {{ showForm ? 'Close' : 'New Contact' }}
            </Button>
        </template>
    </PageHeader>

    <Toolbar form-test-id="contact-filters" @submit="applyFilters">
        <template #filters>
            <SearchInput id="contact-search" v-model="filters.search" placeholder="Search name or email" />
            <FormSelect id="contact-company" v-model="filters.company_id" :options="companyOptions" />
            <Button type="submit" variant="secondary" :loading="loading">Apply</Button>
        </template>
    </Toolbar>

    <Alert v-if="pageError" spaced>{{ pageError }}</Alert>

    <Card v-if="showForm" spaced>
        <RecordForm test-id="contact-create-form" :error="formError" error-test-id="contact-form-error" @submit="submitContact">
            <FormSelect
                id="contact-company-input"
                v-model="form.company_id"
                label="Company"
                placeholder="Select company"
                :options="companyFormOptions"
                :disabled="companiesLoading"
                :error="formErrors.company_id?.[0]"
            />
            <FormInput id="contact-first-name" v-model="form.first_name" label="First name" :error="formErrors.first_name?.[0]" />
            <FormInput id="contact-last-name" v-model="form.last_name" label="Last name" :error="formErrors.last_name?.[0]" />
            <FormInput id="contact-email" v-model="form.email" label="Email" type="email" :error="formErrors.email?.[0]" />
            <FormInput id="contact-phone" v-model="form.phone" label="Phone" :error="formErrors.phone?.[0]" />
            <FormInput id="contact-job-title" v-model="form.job_title" label="Job title" :error="formErrors.job_title?.[0]" />
            <FormActions>
                <Button type="button" variant="secondary" :loading="saving" :show-loader="false" @click="closeContactForm">Cancel</Button>
                <Button type="submit" :loading="saving">{{ editingId ? 'Update Contact' : 'Create Contact' }}</Button>
            </FormActions>
        </RecordForm>
    </Card>

    <DirectoryCard
        :icon="ContactRound"
        title="Contact Directory"
        :summary="showingSummary"
        :loading="loading"
        :has-rows="hasContacts"
        empty-title="No contacts yet"
        empty-description="Create a contact after adding at least one company."
        @refresh="loadContacts"
    >
        <DataTable :columns="columns" :rows="contacts" min-width="900px">
            <template #cell-contact="{ row: contact }">
                <StackedCell :title="`${contact.first_name} ${contact.last_name}`" :details="[contact.email, contact.phone]" />
            </template>
            <template #cell-company="{ row: contact }">
                <Badge tone="cyan">{{ contact.company?.name || 'No company' }}</Badge>
            </template>
            <template #cell-job_title="{ row: contact }">
                <TextCell :value="contact.job_title" />
            </template>
            <template #cell-owner="{ row: contact }">
                <Badge tone="slate">{{ contact.owner?.name || 'Unassigned' }}</Badge>
            </template>
            <template #cell-actions="{ row: contact }">
                <RowActions>
                    <Button :data-testid="`edit-contact-${contact.id}`" variant="secondary" size="sm" @click="editContact(contact)">
                        <Pencil aria-hidden="true" />
                        Edit
                    </Button>
                    <Button
                        variant="danger"
                        size="sm"
                        :loading="deletingId === contact.id"
                        @click="removeContact(contact)"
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
