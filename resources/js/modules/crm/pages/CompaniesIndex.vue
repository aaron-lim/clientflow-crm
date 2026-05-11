<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { Building2, Pencil, Plus, Trash2, X } from 'lucide-vue-next';

import { createCompany, deleteCompany, listCompanies, updateCompany } from '../../../api/crm';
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
import SearchInput from '../../../app/ui/SearchInput.vue';
import StackedCell from '../../../app/ui/StackedCell.vue';
import StatusBadge from '../../../app/ui/StatusBadge.vue';
import TextCell from '../../../app/ui/TextCell.vue';
import Toolbar from '../../../app/ui/Toolbar.vue';

defineOptions({
    name: 'CompaniesIndex',
});

const statusOptions = [
    { value: '', label: 'All statuses' },
    { value: 'lead', label: 'Lead' },
    { value: 'customer', label: 'Customer' },
    { value: 'inactive', label: 'Inactive' },
];

const companies = ref([]);
const meta = ref({
    current_page: 1,
    last_page: 1,
    per_page: 10,
    total: 0,
});
const filters = reactive({
    search: '',
    status: '',
    page: 1,
    per_page: 10,
});
const form = reactive({
    name: '',
    website: '',
    industry: '',
    email: '',
    phone: '',
    status: 'lead',
    notes: '',
});
const loading = ref(false);
const saving = ref(false);
const deletingId = ref(null);
const editingId = ref(null);
const showForm = ref(false);
const pageError = ref(null);
const formError = ref(null);
const formErrors = ref({});

const columns = [
    { key: 'company', label: 'Company' },
    { key: 'status', label: 'Status' },
    { key: 'industry', label: 'Industry' },
    { key: 'owner', label: 'Owner' },
    { key: 'actions', label: 'Actions', align: 'right' },
];

const hasCompanies = computed(() => companies.value.length > 0);
const showingSummary = computed(() => {
    if (meta.value.total === 0) {
        return 'No companies';
    }

    return `${companies.value.length} of ${meta.value.total} companies`;
});

async function loadCompanies() {
    loading.value = true;
    pageError.value = null;

    try {
        const response = await listCompanies({
            page: filters.page,
            per_page: filters.per_page,
            search: filters.search,
            status: filters.status,
        });

        companies.value = response.data;
        meta.value = response.meta;
    } catch (requestError) {
        pageError.value = requestError.response?.data?.message ?? 'Unable to load companies.';
    } finally {
        loading.value = false;
    }
}

function applyFilters() {
    filters.page = 1;

    return loadCompanies();
}

function resetForm() {
    form.name = '';
    form.website = '';
    form.industry = '';
    form.email = '';
    form.phone = '';
    form.status = 'lead';
    form.notes = '';
    editingId.value = null;
    formError.value = null;
    formErrors.value = {};
}

function openCompanyForm() {
    resetForm();
    showForm.value = true;
}

function editCompany(company) {
    resetForm();
    editingId.value = company.id;
    form.name = company.name ?? '';
    form.website = company.website ?? '';
    form.industry = company.industry ?? '';
    form.email = company.email ?? '';
    form.phone = company.phone ?? '';
    form.status = company.status ?? 'lead';
    form.notes = company.notes ?? '';
    showForm.value = true;
}

function closeCompanyForm() {
    showForm.value = false;
    resetForm();
}

function toggleCompanyForm() {
    if (showForm.value) {
        closeCompanyForm();

        return;
    }

    openCompanyForm();
}

async function submitCompany() {
    if (saving.value) {
        return;
    }

    saving.value = true;

    try {
        if (editingId.value) {
            await updateCompany(editingId.value, { ...form });
        } else {
            await createCompany({ ...form });
        }

        closeCompanyForm();
        filters.page = 1;
        await loadCompanies();
    } catch (requestError) {
        formErrors.value = requestError.response?.data?.errors ?? {};
        formError.value = requestError.response?.data?.message ?? 'Unable to create company.';
    } finally {
        saving.value = false;
    }
}

async function removeCompany(company) {
    if (! window.confirm(`Delete ${company.name}?`)) {
        return;
    }

    deletingId.value = company.id;
    pageError.value = null;

    try {
        await deleteCompany(company.id);
        await loadCompanies();
    } catch (requestError) {
        pageError.value = requestError.response?.data?.message ?? 'Unable to delete company.';
    } finally {
        deletingId.value = null;
    }
}

function goToPage(page) {
    if (page < 1 || page > meta.value.last_page || page === meta.value.current_page) {
        return;
    }

    filters.page = page;
    loadCompanies();
}

onMounted(loadCompanies);
</script>

<template>
    <PageHeader
        eyebrow="CRM"
        title="Companies"
        description="Manage account records, ownership, status, and contact details from one compact workspace."
    >
        <template #actions>
            <Button data-testid="show-company-form" shrink @click="toggleCompanyForm">
                <X v-if="showForm" aria-hidden="true" />
                <Plus v-else aria-hidden="true" />
                {{ showForm ? 'Close' : 'New Company' }}
            </Button>
        </template>
    </PageHeader>

    <Toolbar form-test-id="company-filters" @submit="applyFilters">
        <template #filters>
            <SearchInput id="company-search" v-model="filters.search" placeholder="Search name or email" />
            <FormSelect id="company-status" v-model="filters.status" :options="statusOptions" />
            <Button type="submit" variant="secondary" :loading="loading">Apply</Button>
        </template>
    </Toolbar>

    <Alert v-if="pageError" spaced>{{ pageError }}</Alert>

    <Card v-if="showForm" spaced>
        <RecordForm test-id="company-create-form" :error="formError" error-test-id="company-form-error" @submit="submitCompany">
            <FormInput id="company-name" v-model="form.name" label="Name" :error="formErrors.name?.[0]" />
            <FormSelect id="company-status-input" v-model="form.status" label="Status" :options="statusOptions.slice(1)" :error="formErrors.status?.[0]" />
            <FormInput id="company-email" v-model="form.email" label="Email" type="email" :error="formErrors.email?.[0]" />
            <FormInput id="company-website" v-model="form.website" label="Website" :error="formErrors.website?.[0]" />
            <FormInput id="company-industry" v-model="form.industry" label="Industry" :error="formErrors.industry?.[0]" />
            <FormInput id="company-phone" v-model="form.phone" label="Phone" :error="formErrors.phone?.[0]" />
            <FormTextarea id="company-notes" v-model="form.notes" label="Notes" :error="formErrors.notes?.[0]" wide />
            <FormActions>
                <Button type="button" variant="secondary" :loading="saving" :show-loader="false" @click="closeCompanyForm">Cancel</Button>
                <Button type="submit" :loading="saving">{{ editingId ? 'Update Company' : 'Create Company' }}</Button>
            </FormActions>
        </RecordForm>
    </Card>

    <DirectoryCard
        :icon="Building2"
        title="Company Directory"
        :summary="showingSummary"
        :loading="loading"
        :has-rows="hasCompanies"
        empty-title="No companies yet"
        empty-description="Create a company to start building the CRM account list."
        @refresh="loadCompanies"
    >
        <DataTable :columns="columns" :rows="companies" min-width="860px">
            <template #cell-company="{ row: company }">
                <StackedCell :title="company.name" :details="[company.email, company.website]" />
            </template>
            <template #cell-status="{ row: company }">
                <StatusBadge :status="company.status" />
            </template>
            <template #cell-industry="{ row: company }">
                <TextCell :value="company.industry" />
            </template>
            <template #cell-owner="{ row: company }">
                <Badge tone="slate">{{ company.owner?.name || 'Unassigned' }}</Badge>
            </template>
            <template #cell-actions="{ row: company }">
                <RowActions>
                    <Button :data-testid="`edit-company-${company.id}`" variant="secondary" size="sm" @click="editCompany(company)">
                        <Pencil aria-hidden="true" />
                        Edit
                    </Button>
                    <Button
                        variant="danger"
                        size="sm"
                        :loading="deletingId === company.id"
                        @click="removeCompany(company)"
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
