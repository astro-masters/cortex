import type { ApiClient } from '../../../shared/api/core'
import type { BackgroundTaskSnapshot, EstimateImportIssue, EstimateImportResource, EstimateImportRow, TaskSubscription, } from './types'

export * from './types'

export function createEstimateImport(
    client: ApiClient,
    request: { fileId: string; contractId: string; name: string },
): Promise<EstimateImportResource> {
    return client.post<EstimateImportResource>('/estimate-imports', request)
}

export function getEstimateImport(client: ApiClient, id: string): Promise<EstimateImportResource> {
    return client.get(`/estimate-imports/${id}`)
}

export function getImportRows(client: ApiClient, id: string): Promise<EstimateImportRow[]> {
    return client.get(`/estimate-imports/${id}/rows`)
}

export function getImportIssues(client: ApiClient, id: string): Promise<EstimateImportIssue[]> {
    return client.get(`/estimate-imports/${id}/issues`)
}

export function confirmEstimateImport(client: ApiClient, id: string): Promise<EstimateImportResource> {
    return client.post(`/estimate-imports/${id}/confirm`)
}

export function resolveCatalogRate(
    client: ApiClient,
    id: string,
    request: {
        rowId: string
        decision: 'use_catalog_rate' | 'update_catalog_rate'
        expectedProductId: string
        expectedMetricId: string
        expectedMetricRate: string
    },
): Promise<EstimateImportResource> {
    return client.post(`/estimate-imports/${id}/catalog-resolutions`, request)
}

export function getBackgroundTask(client: ApiClient, id: string): Promise<BackgroundTaskSnapshot> {
    return client.get(`/background-tasks/${id}`)
}

export function createTaskSubscription(client: ApiClient, id: string): Promise<TaskSubscription> {
    return client.post(`/background-tasks/${id}/subscription`)
}

export function retryBackgroundTask(client: ApiClient, id: string): Promise<BackgroundTaskSnapshot> {
    return client.post(`/background-tasks/${id}/retry`)
}
