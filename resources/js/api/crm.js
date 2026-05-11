import client from './client';

export async function listCompanies(params = {}) {
    const response = await client.get('/companies', { params });

    return response.data;
}

export async function createCompany(payload) {
    const response = await client.post('/companies', payload);

    return response.data;
}

export async function updateCompany(companyId, payload) {
    const response = await client.put(`/companies/${companyId}`, payload);

    return response.data;
}

export async function deleteCompany(companyId) {
    await client.delete(`/companies/${companyId}`);
}

export async function listContacts(params = {}) {
    const response = await client.get('/contacts', { params });

    return response.data;
}

export async function createContact(payload) {
    const response = await client.post('/contacts', payload);

    return response.data;
}

export async function updateContact(contactId, payload) {
    const response = await client.put(`/contacts/${contactId}`, payload);

    return response.data;
}

export async function deleteContact(contactId) {
    await client.delete(`/contacts/${contactId}`);
}

export async function listDeals(params = {}) {
    const response = await client.get('/deals', { params });

    return response.data;
}

export async function createDeal(payload) {
    const response = await client.post('/deals', payload);

    return response.data;
}

export async function updateDeal(dealId, payload) {
    const response = await client.put(`/deals/${dealId}`, payload);

    return response.data;
}

export async function updateDealStage(dealId, stage) {
    const response = await client.patch(`/deals/${dealId}/stage`, { stage });

    return response.data;
}

export async function deleteDeal(dealId) {
    await client.delete(`/deals/${dealId}`);
}

export async function listTasks(params = {}) {
    const response = await client.get('/tasks', { params });

    return response.data;
}

export async function createTask(payload) {
    const response = await client.post('/tasks', payload);

    return response.data;
}

export async function updateTask(taskId, payload) {
    const response = await client.put(`/tasks/${taskId}`, payload);

    return response.data;
}

export async function completeTask(taskId) {
    const response = await client.patch(`/tasks/${taskId}/complete`);

    return response.data;
}

export async function deleteTask(taskId) {
    await client.delete(`/tasks/${taskId}`);
}

export async function listActivities(params = {}) {
    const response = await client.get('/activities', { params });

    return response.data;
}
