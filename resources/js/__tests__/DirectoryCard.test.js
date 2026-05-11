import { mount } from '@vue/test-utils';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { Building2 } from 'lucide-vue-next';

import DirectoryCard from '../app/ui/DirectoryCard.vue';

function mountDirectoryCard(props = {}) {
    return mount(DirectoryCard, {
        props: {
            icon: Building2,
            title: 'Directory',
            summary: 'No records',
            loading: false,
            hasRows: false,
            emptyTitle: 'Nothing here',
            emptyDescription: 'Create a record first.',
            ...props,
        },
        slots: {
            default: '<p>Loaded rows</p>',
        },
    });
}

describe('DirectoryCard', () => {
    afterEach(() => {
        vi.useRealTimers();
    });

    it('defers the initial loading skeleton so fast route switches do not flash', async () => {
        vi.useFakeTimers();

        const wrapper = mountDirectoryCard({ loading: true });

        expect(wrapper.find('[data-testid="directory-loading"]').exists()).toBe(false);

        await vi.advanceTimersByTimeAsync(149);
        expect(wrapper.find('[data-testid="directory-loading"]').exists()).toBe(false);

        await vi.advanceTimersByTimeAsync(1);
        expect(wrapper.find('[data-testid="directory-loading"]').exists()).toBe(true);

        await wrapper.setProps({ loading: false });
        expect(wrapper.find('[data-testid="directory-loading"]').exists()).toBe(false);
    });
});
