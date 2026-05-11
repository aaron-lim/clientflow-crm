import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';

import FormSelect from '../app/ui/FormSelect.vue';

const options = [
    { value: '', label: 'All statuses' },
    { value: 'lead', label: 'Lead' },
];

describe('FormSelect', () => {
    it('does not reserve error space for compact unlabeled toolbar filters', () => {
        const wrapper = mount(FormSelect, {
            props: {
                id: 'company-status',
                modelValue: '',
                options,
            },
        });

        expect(wrapper.find('#company-status-error').exists()).toBe(false);
    });

    it('reserves stable error space for labeled form fields', () => {
        const wrapper = mount(FormSelect, {
            props: {
                id: 'company-status-input',
                label: 'Status',
                modelValue: 'lead',
                options,
            },
        });

        expect(wrapper.find('#company-status-input-error').exists()).toBe(true);
    });
});
