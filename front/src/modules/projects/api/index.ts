import type { ApiClient } from '@/shared/api'
import type { DynamicFormResponse, FormState } from '@/shared/lib/dynamic-form'
import type { ContractDocumentResource, ContractResource, CustomerRequisiteResource, CustomerResource, FileResource, UserResource, } from './types'

export * from './types'

export async function loadContracts(client: ApiClient, page = 1): Promise<ContractResource[]> {
    return parseCollection(await client.get<unknown>('/contracts', { params: { page, itemsPerPage: 30 } }), 'договоров')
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
): Promise<ContractDocumentResource> {
    return client.post<ContractDocumentResource>(`/contracts/${contractId}/documents`, { fileId })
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
