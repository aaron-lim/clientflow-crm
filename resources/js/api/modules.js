import client from './client';

export async function listModules() {
    const response = await client.get('/modules');

    return response.data;
}

export async function installModule(moduleKey) {
    const response = await client.post(`/modules/${moduleKey}/install`);

    return response.data;
}

export async function enableModule(moduleKey) {
    const response = await client.post(`/modules/${moduleKey}/enable`);

    return response.data;
}

export async function disableModule(moduleKey) {
    const response = await client.post(`/modules/${moduleKey}/disable`);

    return response.data;
}
