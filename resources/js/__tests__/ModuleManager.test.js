import { flushPromises, mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';

import ModuleManager from '../pages/ModuleManager.vue';
import { disableModule, enableModule, installModule, listModules } from '../api/modules';

const fetchNavigation = vi.fn();

vi.mock('../api/modules', () => ({
    disableModule: vi.fn(),
    enableModule: vi.fn(),
    installModule: vi.fn(),
    listModules: vi.fn(),
}));

vi.mock('../stores/navigation', () => ({
    useNavigationStore: () => ({
        fetchNavigation,
    }),
}));

const moduleList = [
    {
        key: 'reports',
        name: 'Reports',
        description: 'Show CRM reporting summaries and pipeline metrics.',
        version: '1.0.0',
        installed: true,
        enabled: false,
    },
];
const enabledModuleList = [
    {
        ...moduleList[0],
        enabled: true,
    },
];
const uninstalledModuleList = [
    {
        ...moduleList[0],
        installed: false,
        enabled: false,
    },
];

describe('ModuleManager', () => {
    beforeEach(() => {
        vi.clearAllMocks();
        listModules.mockResolvedValue({ data: moduleList });
        enableModule.mockResolvedValue({
            data: {
                ...moduleList[0],
                enabled: true,
            },
        });
        disableModule.mockResolvedValue({
            data: {
                ...moduleList[0],
                enabled: false,
            },
        });
        installModule.mockResolvedValue({
            data: {
                ...moduleList[0],
                installed: true,
                enabled: false,
            },
        });
    });

    it('loads modules through the shared module API client', async () => {
        const wrapper = mount(ModuleManager);
        await flushPromises();

        expect(listModules).toHaveBeenCalledTimes(1);
        expect(wrapper.text()).toContain('Reports');
        expect(wrapper.text()).toContain('disabled');
    });

    it('refreshes module state and navigation after enabling a module', async () => {
        const wrapper = mount(ModuleManager);
        await flushPromises();

        await wrapper.find('button[data-testid="enable-module-reports"]').trigger('click');
        await flushPromises();

        expect(enableModule).toHaveBeenCalledWith('reports');
        expect(listModules).toHaveBeenCalledTimes(2);
        expect(fetchNavigation).toHaveBeenCalledWith({ force: true });
    });

    it('refreshes module state and navigation after disabling a module', async () => {
        listModules.mockResolvedValue({ data: enabledModuleList });

        const wrapper = mount(ModuleManager);
        await flushPromises();

        await wrapper.find('button[data-testid="disable-module-reports"]').trigger('click');
        await flushPromises();

        expect(disableModule).toHaveBeenCalledWith('reports');
        expect(listModules).toHaveBeenCalledTimes(2);
        expect(fetchNavigation).toHaveBeenCalledWith({ force: true });
    });

    it('installs a discovered module through the shared module API client', async () => {
        listModules.mockResolvedValue({ data: uninstalledModuleList });

        const wrapper = mount(ModuleManager);
        await flushPromises();

        await wrapper.find('button[data-testid="install-module-reports"]').trigger('click');
        await flushPromises();

        expect(installModule).toHaveBeenCalledWith('reports');
        expect(listModules).toHaveBeenCalledTimes(2);
        expect(fetchNavigation).toHaveBeenCalledWith({ force: true });
    });
});
