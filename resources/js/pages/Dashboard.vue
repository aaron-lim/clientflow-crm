<script setup>
import { computed, onMounted, ref } from 'vue';
import { Activity } from 'lucide-vue-next';

import { getDashboardSummary } from '../api/dashboard';
import PageHeader from '../app/layout/PageHeader.vue';
import Alert from '../app/ui/Alert.vue';
import Badge from '../app/ui/Badge.vue';
import DataTable from '../app/ui/DataTable.vue';
import DirectoryCard from '../app/ui/DirectoryCard.vue';
import MetricCard from '../app/ui/MetricCard.vue';
import MetricGrid from '../app/ui/MetricGrid.vue';
import StackedCell from '../app/ui/StackedCell.vue';
import TextCell from '../app/ui/TextCell.vue';

const summary = ref(null);
const loading = ref(false);
const pageError = ref(null);

const columns = [
    { key: 'activity', label: 'Activity' },
    { key: 'actor', label: 'Actor' },
    { key: 'time', label: 'Time' },
];

const recentActivities = computed(() => summary.value?.recent_activities ?? []);
const hasActivities = computed(() => recentActivities.value.length > 0);

function money(value) {
    return new Intl.NumberFormat('en-US', {
        currency: 'USD',
        style: 'currency',
    }).format(Number(value || 0));
}

function actionLabel(action) {
    return action
        .split('.')
        .map((part) => part.replace('_', ' '))
        .join(' ');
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

async function loadDashboard() {
    loading.value = true;
    pageError.value = null;

    try {
        const response = await getDashboardSummary();

        summary.value = response.data;
    } catch (requestError) {
        pageError.value = requestError.response?.data?.message ?? 'Unable to load dashboard.';
    } finally {
        loading.value = false;
    }
}

onMounted(loadDashboard);
</script>

<template>
    <PageHeader
        eyebrow="Workspace"
        title="Dashboard"
        description="Track the current CRM pipeline, task pressure, and recent activity."
    />

    <Alert v-if="pageError" spaced>{{ pageError }}</Alert>

    <MetricGrid>
        <MetricCard label="Companies" :value="summary?.total_companies ?? 0" accent="cyan" />
        <MetricCard label="Contacts" :value="summary?.total_contacts ?? 0" accent="violet" />
        <MetricCard label="Open deals" :value="summary?.open_deals ?? 0" accent="blue" />
        <MetricCard label="Won deals" :value="summary?.won_deals ?? 0" accent="pink" />
        <MetricCard label="Open deal value" :value="money(summary?.total_open_deal_value)" accent="cyan" />
        <MetricCard label="Overdue tasks" :value="summary?.overdue_tasks ?? 0" accent="pink" />
    </MetricGrid>

    <DirectoryCard
        :icon="Activity"
        title="Recent Activity"
        :summary="`${recentActivities.length} recent events`"
        :loading="loading"
        :has-rows="hasActivities"
        empty-title="No activity yet"
        empty-description="Important CRM actions will appear here as records are created and updated."
        @refresh="loadDashboard"
    >
        <DataTable :columns="columns" :rows="recentActivities" min-width="780px">
            <template #cell-activity="{ row: activity }">
                <StackedCell :title="activity.description" :details="[activity.subject?.label, actionLabel(activity.action)]" />
            </template>
            <template #cell-actor="{ row: activity }">
                <Badge tone="cyan">{{ activity.user?.name ?? 'System' }}</Badge>
            </template>
            <template #cell-time="{ row: activity }">
                <TextCell :value="formatDate(activity.created_at)" />
            </template>
        </DataTable>
    </DirectoryCard>
</template>
