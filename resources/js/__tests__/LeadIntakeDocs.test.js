import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';

import LeadIntakeDocs from '../modules/lead-intake/pages/LeadIntakeDocs.vue';

describe('LeadIntakeDocs', () => {
    it('documents the endpoint, payload, and response contract', () => {
        const wrapper = mount(LeadIntakeDocs);

        expect(wrapper.text()).toContain('Lead Intake');
        expect(wrapper.text()).toContain('POST');
        expect(wrapper.text()).toContain('/api/v1/lead-intake/leads');
        expect(wrapper.text()).toContain('company_name');
        expect(wrapper.text()).toContain('Lead imported successfully.');
    });
});
