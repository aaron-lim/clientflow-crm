import client from './client';

export async function getReportsSummary() {
    const response = await client.get('/reports/summary');

    return response.data;
}
