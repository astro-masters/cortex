import type { ApiClient } from '@/shared/api'
import type { BackgroundTaskSnapshot, ContractEstimateResource, EstimateImportIssue, EstimateImportResource, EstimateImportRow, EstimatePosition, TaskSubscription, } from './types'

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

export function getContractEstimate(client: ApiClient, contractId: string): Promise<ContractEstimateResource> {
    return client.get(`/contracts/${contractId}/estimate`)
}

export function getEstimatePositions(client: ApiClient, versionId: string): Promise<EstimatePosition[]> {
    return client.get(`/estimate-versions/${versionId}/positions`)
}

export function updateEstimatePosition(
    client: ApiClient,
    position: EstimatePosition,
    payload: Pick<EstimatePosition, 'name' | 'unit' | 'quantity' | 'materialUnitPrice' | 'workUnitPrice' | 'note'>,
): Promise<EstimatePosition> {
    return client.put(`/estimate-positions/${position.id}`, payload)
}

export function getImportIssues(client: ApiClient, id: string): Promise<EstimateImportIssue[]> {
    return client.get(`/estimate-imports/${id}/issues`)
}

export function confirmEstimateImport(client: ApiClient, id: string): Promise<EstimateImportResource> {
    return client.post(`/estimate-imports/${id}/confirm`)
}

export function refreshImportPreview(client: ApiClient, id: string): Promise<EstimateImportResource> {
    return client.post(`/estimate-imports/${id}/refresh-preview`)
}

export function deleteEstimateImport(client: ApiClient, id: string): Promise<void> {
    return client.delete(`/estimate-imports/${id}`)
}

export function updateImportRow(client: ApiClient, importId: string, rowId: number, request: Record<string, unknown>): Promise<EstimateImportResource> {
    return client.post(`/estimate-imports/${importId}/rows/${rowId}`, request)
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
