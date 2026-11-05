import type { ApiClient } from '@/shared/api'
import type { DynamicFormResponse, FormState } from '@/shared/lib/dynamic-form'
import type { ContractDocumentResource, ContractOverviewResource, ContractResource, CustomerProfileResource, CustomerRequisiteResource, CustomerResource, FileResource, UserResource, WorkResource } from './types'
import { http } from '@/shared/api/bootstrap'

export * from './types'

export async function loadContracts(client: ApiClient, page = 1, query = ''): Promise<ContractResource[]> {
    return parseCollection(await client.get<unknown>('/contracts', { params: { page, itemsPerPage: 30, query } }), 'договоров')
}

export function loadContract(client: ApiClient, id: string): Promise<ContractResource> {
    return client.get<ContractResource>(`/contracts/${id}`)
}

export function loadContractOverview(client: ApiClient, id: string): Promise<ContractOverviewResource> {
    return client.get<ContractOverviewResource>(`/contracts/${id}/overview`)
}

export function changeContractStatus(client: ApiClient, id: string, status: ContractResource['status']): Promise<ContractResource> {
    return client.patch<ContractResource>(`/contracts/${id}/status`, { status })
}

export function deleteContract(client: ApiClient, id: string): Promise<void> {
    return client.delete<void>(`/contracts/${id}`)
}

export async function loadContractDocuments(client: ApiClient, id: string): Promise<ContractDocumentResource[]> {
    return parseCollection(await client.get<unknown>(`/contracts/${id}/documents`), 'документов')
}

export function detachContractDocument(client: ApiClient, contractId: string, id: string): Promise<void> {
    return client.delete<void>(`/contracts/${contractId}/documents/${id}`)
}

export async function downloadContractDocument(fileId: string, fileName: string): Promise<void> {
    const response = await http.get<Blob>(`/files/${fileId}/content`, { responseType: 'blob' })
    const url = URL.createObjectURL(response.data)
    const anchor = document.createElement('a')
    anchor.href = url
    anchor.download = fileName
    anchor.click()
    window.setTimeout(() => URL.revokeObjectURL(url), 1000)
}

export function loadCustomerProfile(client: ApiClient, id: string): Promise<CustomerProfileResource> {
    return client.get<CustomerProfileResource>(`/customers/${id}/profile`)
}

export function saveCustomerProfile(client: ApiClient, id: string, profile: Omit<CustomerProfileResource, 'id'>): Promise<CustomerProfileResource> {
    return client.put<CustomerProfileResource>(`/customers/${id}/profile`, {
        title: profile.title,
        inn: profile.inn,
        kpp: profile.kpp,
        ogrn: profile.ogrn,
        legalAddress: profile.legalAddress,
        contactName: profile.contactName,
        phone: profile.phone,
        email: profile.email,
    })
}

export async function loadContractWorks(client: ApiClient, estimateVersionId: string, page = 1): Promise<WorkResource[]> {
    return parseCollection(await client.get<unknown>('/works', { params: { estimateVersionId, page, itemsPerPage: 100 } }), 'работ')
}

export async function loadAllContractWorks(client: ApiClient, estimateVersionId: string): Promise<WorkResource[]> {
    const result: WorkResource[] = []
    for (let page = 1; ; page += 1) {
        const items = await loadContractWorks(client, estimateVersionId, page)
        result.push(...items)
        if (items.length < 100) return result
    }
}

export async function loadCustomers(client: ApiClient, page = 1): Promise<CustomerResource[]> {
    return parseCollection(await client.get<unknown>('/customers', { params: { page, itemsPerPage: 100 } }), 'заказчиков')
}

export async function searchUsers(client: ApiClient, query: string, signal?: AbortSignal): Promise<UserResource[]> {
    return parseCollection(await client.get<unknown>('/users', {
        params: { query, itemsPerPage: 20 },
        signal,
        skipErrorHandler: true,
    }), 'пользователей')
}

export function loadDynamicForm(client: ApiClient, code: string, id?: string): Promise<DynamicFormResponse> {
    return client.get<DynamicFormResponse>(`/forms/${code}${id ? `/${id}` : ''}`)
}

export interface CustomerRequisitesFormResponse {
    code: 'project.customer_requisites'
    mode: 'create' | 'edit'
    definition: DynamicFormResponse['definition']
    data: Record<string, string | null>
    savedRequisiteIdsByType?: Record<string, string>
}

export async function loadCustomerRequisitesForm(
    client: ApiClient,
    customerId?: string,
): Promise<CustomerRequisitesFormResponse> {
    const response = await client.get<CustomerRequisitesFormResponse>(
        `/forms/project.customer_requisites${customerId ? `/${customerId}` : ''}`,
    )
    return { ...response, savedRequisiteIdsByType: response.savedRequisiteIdsByType ?? {} }
}

export function createCustomer(client: ApiClient, title: string): Promise<CustomerResource> {
    return client.post<CustomerResource>('/customers', { title })
}

export function createRequisite(
    client: ApiClient,
    customerId: string,
    type: string,
    value: string,
): Promise<CustomerRequisiteResource> {
    return client.post<CustomerRequisiteResource>(`/customers/${customerId}/requisites`, { type, value })
}

export function updateRequisite(
    client: ApiClient,
    customerId: string,
    requisiteId: string,
    value: string,
): Promise<CustomerRequisiteResource> {
    return client.put<CustomerRequisiteResource>(`/customers/${customerId}/requisites/${requisiteId}`, { value })
}

export function createContract(client: ApiClient, payload: ContractPayload): Promise<ContractResource> {
    return client.post<ContractResource>('/contracts', payload)
}

export function updateContract(client: ApiClient, contractId: string, payload: ContractPayload): Promise<ContractResource> {
    return client.put<ContractResource>(`/contracts/${contractId}`, payload)
}

export function createResponsibleUser(client: ApiClient, payload: ResponsibleUserPayload): Promise<UserResource> {
    return client.post<UserResource>('/users', payload)
}

export function attachContractDocument(
    client: ApiClient,
    contractId: string,
    fileId: string,
    category: ContractDocumentResource['category'] = 'other',
): Promise<ContractDocumentResource> {
    return client.post<ContractDocumentResource>(`/contracts/${contractId}/documents`, { fileId, category })
}

export function uploadStoredFile(client: ApiClient, file: File): Promise<FileResource> {
    const body = new FormData()
    body.append('file', file)
    return client.post<FileResource>('/files', body)
}

export interface ContractPayload {
    number: string
    address: string
    description: string | null
    customerId: string
    latitude: string | null
    longitude: string | null
    responsibleId: string | null
    warehouses?: Array<{ title: string; address: string; latitude: string | null; longitude: string | null }>
}

export interface ResponsibleUserPayload {
    email: string
    phone: string
    fio: string
    workPosition: string
    roles: string[]
}

export function formStateToContractPayload(
    state: FormState,
    customerId: string,
    responsibleId: string | null,
    coordinates?: { latitude: string | null; longitude: string | null },
): ContractPayload {
    return {
        number: stringValue(state.number),
        address: stringValue(state.address),
        description: stringValue(state.description).trim() || null,
        customerId,
        latitude: coordinates?.latitude ?? null,
        longitude: coordinates?.longitude ?? null,
        responsibleId,
    }
}

function stringValue(value: FormState[string]): string {
    return typeof value === 'string' ? value : ''
}

function parseCollection<T>(payload: unknown, label: string): T[] {
    if (Array.isArray(payload)) {
        return payload as T[]
    }

    if (typeof payload === 'object' && payload !== null && 'collection' in payload && Array.isArray(payload.collection)) {
        return payload.collection as T[]
    }

    throw new TypeError(`Сервер вернул неожиданный формат списка ${label}.`)
}
