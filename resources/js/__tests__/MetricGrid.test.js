import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';

import MetricGrid from '../app/ui/MetricGrid.vue';

describe('MetricGrid', () => {
    it('adds bottom spacing before the next dashboard surface by default', () => {
        const wrapper = mount(MetricGrid, {
            slots: {
                default: '<div>Metric</div>',
            },
        });

        expect(wrapper.classes()).toContain('mb-6');
    });

    it('can remove bottom spacing when a layout needs to own the gap', () => {
        const wrapper = mount(MetricGrid, {
            props: {
                spaced: false,
            },
            slots: {
                default: '<div>Metric</div>',
            },
        });

        expect(wrapper.classes()).not.toContain('mb-6');
    });
});
