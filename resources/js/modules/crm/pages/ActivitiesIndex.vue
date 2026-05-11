<script setup>
import { computed, onMounted, ref } from 'vue';
import { Activity } from 'lucide-vue-next';

import { listActivities } from '../../../api/crm';
import PageHeader from '../../../app/layout/PageHeader.vue';
import Alert from '../../../app/ui/Alert.vue';
import Badge from '../../../app/ui/Badge.vue';
import DataTable from '../../../app/ui/DataTable.vue';
import DirectoryCard from '../../../app/ui/DirectoryCard.vue';
import Pagination from '../../../app/ui/Pagination.vue';
import StackedCell from '../../../app/ui/StackedCell.vue';
import TextCell from '../../../app/ui/TextCell.vue';

defineOptions({
    name: 'ActivitiesIndex',
});

const activities = ref([]);
const meta = ref({
    current_page: 1,
    last_page: 1,
    per_page: 10,
    total: 0,
});
const loading = ref(false);
const pageError = ref(null);
const page = ref(1);

const columns = [
    { key: 'activity', label: 'Activity' },
    { key: 'actor', label: 'Actor' },
    { key: 'subject', label: 'Subject' },
    { key: 'time', label: 'Time' },
];

const hasActivities = computed(() => activities.value.length > 0);
const showingSummary = computed(() => {
    if (meta.value.total === 0) {
        return 'No activity';
    }

    return `${activities.value.length} of ${meta.value.total} activities`;
});

function actionLabel(action) {
    return action
        .split('.')
        .map((part) => part.replace('_', ' '))
        .join(' ');
}

function subjectLabel(activity) {
    return activity.subject?.label ?? activity.subject?.type ?? '—';
}

function formatDate(value) {
    if (! value) {
        return '—';
    }

    return new Intl.DateTimeFormat('en-US', {
        dateStyle: 'medium',
        timeStyle: 'short',
    }).format(new Date(value));
}

async function loadActivities() {
    loading.value = true;
    pageError.value = null;

    try {
        const response = await listActivities({
            page: page.value,
            per_page: meta.value.per_page,
        });

        activities.value = response.data;
        meta.value = response.meta;
    } catch (requestError) {
        pageError.value = requestError.response?.data?.message ?? 'Unable to load activity.';
    } finally {
        loading.value = false;
    }
}

function goToPage(nextPage) {
    if (nextPage < 1 || nextPage > meta.value.last_page || nextPage === meta.value.current_page) {
        return;
    }

    page.value = nextPage;
    loadActivities();
}

onMounted(loadActivities);
</script>

<template>
    <PageHeader
        eyebrow="CRM"
        title="Activity"
        description="Review important CRM events across companies, contacts, deals, and tasks."
    />

    <Alert v-if="pageError" spaced>{{ pageError }}</Alert>

    <DirectoryCard
        :icon="Activity"
        title="Activity Log"
        :summary="showingSummary"
        :loading="loading"
        :has-rows="hasActivities"
        empty-title="No activity yet"
        empty-description="Important CRM actions will appear here as records are created and updated."
        @refresh="loadActivities"
    >
        <DataTable :columns="columns" :rows="activities" min-width="920px">
            <template #cell-activity="{ row: activity }">
                <StackedCell :title="activity.description" :details="[actionLabel(activity.action)]" />
            </template>
            <template #cell-actor="{ row: activity }">
                <Badge tone="cyan">{{ activity.user?.name ?? 'System' }}</Badge>
            </template>
            <template #cell-subject="{ row: activity }">
                <TextCell :value="subjectLabel(activity)" />
            </template>
            <template #cell-time="{ row: activity }">
                <TextCell :value="formatDate(activity.created_at)" />
            </template>
        </DataTable>

        <Pagination :meta="meta" @change="goToPage" />
    </DirectoryCard>
</template>
