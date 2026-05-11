import { mount } from '@vue/test-utils';
import { afterEach, describe, expect, it, vi } from 'vitest';

import Button from '../app/ui/Button.vue';

describe('Button', () => {
    afterEach(() => {
        vi.useRealTimers();
    });

    it('defers loading visuals so fast requests do not flash the button', async () => {
        vi.useFakeTimers();

        const wrapper = mount(Button, {
            props: {
                loading: true,
                loadingDelay: 150,
            },
            slots: {
                default: 'Create Contact',
            },
        });

        expect(wrapper.find('[data-testid="button-loader"]').exists()).toBe(false);
        expect(wrapper.attributes('disabled')).toBeUndefined();

        await vi.advanceTimersByTimeAsync(149);
        expect(wrapper.find('[data-testid="button-loader"]').exists()).toBe(false);
        expect(wrapper.attributes('disabled')).toBeUndefined();

        await vi.advanceTimersByTimeAsync(1);
        expect(wrapper.find('[data-testid="button-loader"]').exists()).toBe(true);
        expect(wrapper.attributes('disabled')).toBeDefined();

        await wrapper.setProps({ loading: false });
        expect(wrapper.find('[data-testid="button-loader"]').exists()).toBe(false);
        expect(wrapper.attributes('disabled')).toBeUndefined();
    });

    it('blocks clicks while loading even before the loading visuals appear', async () => {
        const onClick = vi.fn();
        const wrapper = mount(Button, {
            attrs: {
                onClick,
            },
            props: {
                loading: true,
                loadingDelay: 150,
            },
            slots: {
                default: 'Create Contact',
            },
        });

        await wrapper.trigger('click');
        expect(onClick).not.toHaveBeenCalled();

        await wrapper.setProps({ loading: false });
        await wrapper.trigger('click');
        expect(onClick).toHaveBeenCalledTimes(1);
    });
});
