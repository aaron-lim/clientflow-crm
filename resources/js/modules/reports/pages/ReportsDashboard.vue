<script setup>
import { computed, onMounted, ref } from 'vue';
import { ChartColumn } from 'lucide-vue-next';

import { getReportsSummary } from '../../../api/reports';
import PageHeader from '../../../app/layout/PageHeader.vue';
import Alert from '../../../app/ui/Alert.vue';
import DataTable from '../../../app/ui/DataTable.vue';
import DirectoryCard from '../../../app/ui/DirectoryCard.vue';
import MetricCard from '../../../app/ui/MetricCard.vue';
import MetricGrid from '../../../app/ui/MetricGrid.vue';
import TextCell from '../../../app/ui/TextCell.vue';

defineOptions({
    name: 'ReportsDashboard',
});

const summary = ref(null);
const loading = ref(false);
const pageError = ref(null);

const columns = [
    { key: 'stage', label: 'Stage' },
    { key: 'count', label: 'Deals' },
    { key: 'value', label: 'Value' },
];

const dealsByStage = computed(() => summary.value?.deals_by_stage ?? []);
const hasStageRows = computed(() => dealsByStage.value.length > 0);

function money(value) {
    return new Intl.NumberFormat('en-US', {
        currency: 'USD',
        style: 'currency',
    }).format(Number(value || 0));
}

async function loadSummary() {
    loading.value = true;
    pageError.value = null;

    try {
        const response = await getReportsSummary();

        summary.value = response.data;
    } catch (requestError) {
        pageError.value = requestError.response?.data?.message ?? 'Unable to load reports.';
    } finally {
        loading.value = false;
    }
}

onMounted(loadSummary);
</script>

<template>
    <PageHeader
        eyebrow="Reports"
        title="Reports"
        description="Review CRM pipeline value and task health from one compact summary."
    />

    <Alert v-if="pageError" spaced>{{ pageError }}</Alert>

    <MetricGrid>
        <MetricCard label="Open deal value" :value="money(summary?.total_open_deal_value)" accent="cyan" />
        <MetricCard label="Won deal value" :value="money(summary?.total_won_deal_value)" accent="violet" />
        <MetricCard label="Completed tasks" :value="summary?.completed_tasks ?? 0" accent="blue" />
        <MetricCard label="Overdue tasks" :value="summary?.overdue_tasks ?? 0" accent="pink" />
    </MetricGrid>

    <DirectoryCard
        :icon="ChartColumn"
        title="Deals by Stage"
        :summary="`${dealsByStage.length} pipeline stages`"
        :loading="loading"
        :has-rows="hasStageRows"
        empty-title="No deal data yet"
        empty-description="Create deals to populate stage reporting."
        @refresh="loadSummary"
    >
        <DataTable :columns="columns" :rows="dealsByStage" row-key="stage" min-width="680px">
            <template #cell-stage="{ row }">
                <TextCell :value="row.label" />
            </template>
            <template #cell-count="{ row }">
                <TextCell :value="String(row.count)" />
            </template>
            <template #cell-value="{ row }">
                <TextCell :value="money(row.value)" />
            </template>
        </DataTable>
    </DirectoryCard>
</template>
