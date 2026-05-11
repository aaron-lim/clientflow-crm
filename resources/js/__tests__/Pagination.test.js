import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';

import Pagination from '../app/ui/Pagination.vue';

function mountPagination(meta) {
    return mount(Pagination, {
        props: { meta },
    });
}

describe('Pagination', () => {
    it('stays hidden when there is only one page', () => {
        const wrapper = mountPagination({
            current_page: 1,
            last_page: 1,
        });

        expect(wrapper.text()).toBe('');
    });

    it('emits previous and next page changes', async () => {
        const wrapper = mountPagination({
            current_page: 2,
            last_page: 4,
        });

        const buttons = wrapper.findAll('button');

        await buttons[0].trigger('click');
        await buttons[1].trigger('click');

        expect(wrapper.text()).toContain('Page 2 of 4');
        expect(wrapper.emitted('change')).toEqual([[1], [3]]);
    });

    it('disables the edge buttons at the first and last page', () => {
        const firstPage = mountPagination({
            current_page: 1,
            last_page: 3,
        });
        const lastPage = mountPagination({
            current_page: 3,
            last_page: 3,
        });

        expect(firstPage.findAll('button')[0].attributes('disabled')).toBeDefined();
        expect(lastPage.findAll('button')[1].attributes('disabled')).toBeDefined();
    });
});
