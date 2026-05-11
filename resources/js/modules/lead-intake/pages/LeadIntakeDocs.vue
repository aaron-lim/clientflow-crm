<script setup>
import PageHeader from '../../../app/layout/PageHeader.vue';
import Card from '../../../app/ui/Card.vue';
import CodeBlock from '../../../app/ui/CodeBlock.vue';
import DocSection from '../../../app/ui/DocSection.vue';
import KeyValueList from '../../../app/ui/KeyValueList.vue';

defineOptions({
    name: 'LeadIntakeDocs',
});

const endpointItems = [
    { label: 'Method', value: 'POST' },
    { label: 'Endpoint', value: '/api/v1/lead-intake/leads' },
    { label: 'Module gate', value: 'lead-intake must be enabled' },
    { label: 'Result', value: 'Creates or reuses CRM records and logs the import' },
];

const examplePayload = JSON.stringify({
    company_name: 'Acme Inc',
    contact_first_name: 'Sarah',
    contact_last_name: 'Lee',
    email: 'sarah@acme.com',
    phone: '+1 555 123 4567',
    deal_title: 'Website redesign',
    deal_value: 2500,
    source: 'website_form',
}, null, 2);

const exampleResponse = JSON.stringify({
    message: 'Lead imported successfully.',
    data: {
        company: {
            id: 1,
            name: 'Acme Inc',
            status: 'lead',
        },
        contact: {
            id: 1,
            first_name: 'Sarah',
            last_name: 'Lee',
            email: 'sarah@acme.com',
            phone: '+1 555 123 4567',
        },
        deal: {
            id: 1,
            title: 'Website redesign',
            value: '2500.00',
            stage: 'new_lead',
        },
    },
}, null, 2);
</script>

<template>
    <PageHeader
        eyebrow="Lead Intake"
        title="Lead Intake"
        description="Accept external lead payloads and turn them into CRM company, contact, deal, and activity records."
    />

    <Card stacked>
        <DocSection
            title="Endpoint"
            description="Use this endpoint for website forms, landing pages, or integration tests that need to submit a lead into the CRM."
        >
            <KeyValueList :items="endpointItems" />
        </DocSection>

        <DocSection
            title="Example Payload"
            description="The company is matched by name, the contact is matched by email, and a new deal is created for each accepted lead."
        >
            <CodeBlock language="json" :code="examplePayload" />
        </DocSection>

        <DocSection
            title="Example Response"
            description="The response returns the CRM records created or reused by the import workflow."
        >
            <CodeBlock language="json" :code="exampleResponse" />
        </DocSection>
    </Card>
</template>
