<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { BadgeDollarSign, Pencil, Plus, Trash2, X } from 'lucide-vue-next';

import {
    createDeal,
    deleteDeal,
    listCompanies,
    listContacts,
    listDeals,
    updateDeal,
    updateDealStage,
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
import SearchInput from '../../../app/ui/SearchInput.vue';
import StackedCell from '../../../app/ui/StackedCell.vue';
import TextCell from '../../../app/ui/TextCell.vue';
import Toolbar from '../../../app/ui/Toolbar.vue';

defineOptions({
    name: 'DealsIndex',
});

const stageOptions = [
    { value: '', label: 'All stages' },
    { value: 'new_lead', label: 'New lead' },
    { value: 'contacted', label: 'Contacted' },
    { value: 'proposal_sent', label: 'Proposal sent' },
    { value: 'negotiation', label: 'Negotiation' },
    { value: 'won', label: 'Won' },
    { value: 'lost', label: 'Lost' },
];
const formStageOptions = stageOptions.slice(1);

const deals = ref([]);
const companies = ref([]);
const contacts = ref([]);
const meta = ref({
    current_page: 1,
    last_page: 1,
    per_page: 10,
    total: 0,
});
const filters = reactive({
    search: '',
    stage: '',
    owner_id: '',
    page: 1,
    per_page: 10,
});
const form = reactive({
    company_id: '',
    contact_id: '',
    title: '',
    value: '',
    stage: 'new_lead',
    expected_close_date: '',
    notes: '',
});
const loading = ref(false);
const companiesLoading = ref(false);
const contactsLoading = ref(false);
const saving = ref(false);
const deletingId = ref(null);
const stageSavingId = ref(null);
const editingId = ref(null);
const showForm = ref(false);
const pageError = ref(null);
const formError = ref(null);
const formErrors = ref({});

const columns = [
    { key: 'deal', label: 'Deal' },
    { key: 'stage', label: 'Stage' },
    { key: 'value', label: 'Value' },
    { key: 'owner', label: 'Owner' },
    { key: 'actions', label: 'Actions', align: 'right' },
];

const companyOptions = computed(() => companies.value.map((company) => ({ value: String(company.id), label: company.name })));
const contactOptions = computed(() => [
    { value: '', label: 'No contact' },
    ...contacts.value.map((contact) => ({
        value: String(contact.id),
        label: `${contact.first_name} ${contact.last_name}`,
    })),
]);
const ownerOptions = computed(() => {
    const owners = new Map();

    deals.value.forEach((deal) => {
        if (deal.owner?.id) {
            owners.set(String(deal.owner.id), deal.owner.name);
        }
    });

    return [
        { value: '', label: 'All owners' },
        ...Array.from(owners, ([value, label]) => ({ value, label })),
    ];
});
const hasDeals = computed(() => deals.value.length > 0);
const showingSummary = computed(() => {
    if (meta.value.total === 0) {
        return 'No deals';
    }

    return `${deals.value.length} of ${meta.value.total} deals`;
});

function stageLabel(stage) {
    return formStageOptions.find((option) => option.value === stage)?.label ?? stage;
}

function formatMoney(value) {
    return new Intl.NumberFormat('en-US', {
        currency: 'USD',
        style: 'currency',
    }).format(Number(value || 0));
}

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
    contactsLoading.value = true;

    try {
        const response = await listContacts({ per_page: 50 });

        contacts.value = response.data;
    } finally {
        contactsLoading.value = false;
    }
}

async function loadDeals() {
    loading.value = true;
    pageError.value = null;

    try {
        const response = await listDeals({
            owner_id: filters.owner_id,
            page: filters.page,
            per_page: filters.per_page,
            search: filters.search,
            stage: filters.stage,
        });

        deals.value = response.data;
        meta.value = response.meta;
    } catch (requestError) {
        pageError.value = requestError.response?.data?.message ?? 'Unable to load deals.';
    } finally {
        loading.value = false;
    }
}

function applyFilters() {
    filters.page = 1;

    return loadDeals();
}

function resetForm() {
    form.company_id = companies.value[0]?.id ? String(companies.value[0].id) : '';
    form.contact_id = '';
    form.title = '';
    form.value = '';
    form.stage = 'new_lead';
    form.expected_close_date = '';
    form.notes = '';
    editingId.value = null;
    formError.value = null;
    formErrors.value = {};
}

function openDealForm() {
    resetForm();
    showForm.value = true;
}

function editDeal(deal) {
    resetForm();
    editingId.value = deal.id;
    form.company_id = deal.company?.id ? String(deal.company.id) : '';
    form.contact_id = deal.contact?.id ? String(deal.contact.id) : '';
    form.title = deal.title ?? '';
    form.value = deal.value ?? '';
    form.stage = deal.stage ?? 'new_lead';
    form.expected_close_date = deal.expected_close_date ?? '';
    form.notes = deal.notes ?? '';
    showForm.value = true;
}

function closeDealForm() {
    showForm.value = false;
    resetForm();
}

function toggleDealForm() {
    if (showForm.value) {
        closeDealForm();

        return;
    }

    openDealForm();
}

function dealPayload() {
    return {
        ...form,
        contact_id: form.contact_id || null,
        expected_close_date: form.expected_close_date || null,
    };
}

async function submitDeal() {
    if (saving.value) {
        return;
    }

    saving.value = true;

    try {
        if (editingId.value) {
            await updateDeal(editingId.value, dealPayload());
        } else {
            await createDeal(dealPayload());
        }

        closeDealForm();
        filters.page = 1;
        await loadDeals();
    } catch (requestError) {
        formErrors.value = requestError.response?.data?.errors ?? {};
        formError.value = requestError.response?.data?.message ?? 'Unable to save deal.';
    } finally {
        saving.value = false;
    }
}

async function changeDealStage(deal, stage) {
    if (stage === deal.stage || stageSavingId.value) {
        return;
    }

    stageSavingId.value = deal.id;
    pageError.value = null;

    try {
        await updateDealStage(deal.id, stage);
        await loadDeals();
    } catch (requestError) {
        pageError.value = requestError.response?.data?.message ?? 'Unable to update deal stage.';
    } finally {
        stageSavingId.value = null;
    }
}

async function removeDeal(deal) {
    if (! window.confirm(`Delete ${deal.title}?`)) {
        return;
    }

    deletingId.value = deal.id;
    pageError.value = null;

    try {
        await deleteDeal(deal.id);
        await loadDeals();
    } catch (requestError) {
        pageError.value = requestError.response?.data?.message ?? 'Unable to delete deal.';
    } finally {
        deletingId.value = null;
    }
}

function goToPage(page) {
    if (page < 1 || page > meta.value.last_page || page === meta.value.current_page) {
        return;
    }

    filters.page = page;
    loadDeals();
}

onMounted(async () => {
    await Promise.all([loadCompanies(), loadContacts(), loadDeals()]);
});
</script>

<template>
    <PageHeader
        eyebrow="CRM"
        title="Deals"
        description="Track opportunities by company, stage, expected close date, and value."
    >
        <template #actions>
            <Button data-testid="show-deal-form" shrink :disabled="companies.length === 0" @click="toggleDealForm">
                <X v-if="showForm" aria-hidden="true" />
                <Plus v-else aria-hidden="true" />
                {{ showForm ? 'Close' : 'New Deal' }}
            </Button>
        </template>
    </PageHeader>

    <Toolbar form-test-id="deal-filters" @submit="applyFilters">
        <template #filters>
            <SearchInput id="deal-search" v-model="filters.search" placeholder="Search title or company" />
            <FormSelect id="deal-stage" v-model="filters.stage" :options="stageOptions" />
            <FormSelect id="deal-owner" v-model="filters.owner_id" :options="ownerOptions" />
            <Button type="submit" variant="secondary" :loading="loading">Apply</Button>
        </template>
    </Toolbar>

    <Alert v-if="pageError" spaced>{{ pageError }}</Alert>

    <Card v-if="showForm" spaced>
        <RecordForm test-id="deal-create-form" :error="formError" error-test-id="deal-form-error" @submit="submitDeal">
            <FormSelect
                id="deal-company-input"
                v-model="form.company_id"
                label="Company"
                placeholder="Select company"
                :options="companyOptions"
                :disabled="companiesLoading"
                :error="formErrors.company_id?.[0]"
            />
            <FormSelect
                id="deal-contact-input"
                v-model="form.contact_id"
                label="Contact"
                :options="contactOptions"
                :disabled="contactsLoading"
                :error="formErrors.contact_id?.[0]"
            />
            <FormInput id="deal-title" v-model="form.title" label="Title" :error="formErrors.title?.[0]" />
            <FormInput id="deal-value" v-model="form.value" label="Value" type="number" :error="formErrors.value?.[0]" />
            <FormSelect id="deal-stage-input" v-model="form.stage" label="Stage" :options="formStageOptions" :error="formErrors.stage?.[0]" />
            <FormInput id="deal-expected-close-date" v-model="form.expected_close_date" label="Expected close date" type="date" :error="formErrors.expected_close_date?.[0]" />
            <FormTextarea id="deal-notes" v-model="form.notes" label="Notes" :error="formErrors.notes?.[0]" wide />
            <FormActions>
                <Button type="button" variant="secondary" :loading="saving" :show-loader="false" @click="closeDealForm">Cancel</Button>
                <Button type="submit" :loading="saving">{{ editingId ? 'Update Deal' : 'Create Deal' }}</Button>
            </FormActions>
        </RecordForm>
    </Card>

    <DirectoryCard
        :icon="BadgeDollarSign"
        title="Deal Pipeline"
        :summary="showingSummary"
        :loading="loading"
        :has-rows="hasDeals"
        empty-title="No deals yet"
        empty-description="Create a deal after adding at least one company."
        @refresh="loadDeals"
    >
        <DataTable :columns="columns" :rows="deals" min-width="980px">
            <template #cell-deal="{ row: deal }">
                <StackedCell :title="deal.title" :details="[deal.company?.name, deal.contact ? `${deal.contact.first_name} ${deal.contact.last_name}` : null]" />
            </template>
            <template #cell-stage="{ row: deal }">
                <FormSelect
                    :id="`deal-stage-${deal.id}`"
                    :model-value="deal.stage"
                    :options="formStageOptions"
                    :disabled="stageSavingId === deal.id"
                    @update:model-value="changeDealStage(deal, $event)"
                />
            </template>
            <template #cell-value="{ row: deal }">
                <TextCell :value="formatMoney(deal.value)" />
            </template>
            <template #cell-owner="{ row: deal }">
                <Badge tone="slate">{{ deal.owner?.name || 'Unassigned' }}</Badge>
            </template>
            <template #cell-actions="{ row: deal }">
                <RowActions>
                    <Button :data-testid="`edit-deal-${deal.id}`" variant="secondary" size="sm" @click="editDeal(deal)">
                        <Pencil aria-hidden="true" />
                        Edit
                    </Button>
                    <Button
                        variant="danger"
                        size="sm"
                        :loading="deletingId === deal.id"
                        @click="removeDeal(deal)"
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
