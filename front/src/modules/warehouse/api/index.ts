import type { ApiClient } from '@/shared/api'
import type { Product } from '@/modules/catalog/api'

export interface InventoryBalance {
	id: string
	productId: string
	productTitle: string
	metricId: string
	metricTitle: string
	quantity: string
	warehouseCount: number
	warehouseTitles: string
}

export interface ProductWarehouseBalance {
	id: string
	warehouseId: string
	warehouseTitle: string
	quantity: string
}

export interface ProductStockMovement {
	id: string
	documentId: string
	documentNumber: string
	documentDate: string
	warehouseTitle: string
	quantityDelta: string
	documentType: string
}

export interface Warehouse {
	id: string
	title: string
	description: string | null
	address: string
	latitude: string | null
	longitude: string | null
	createdAt: string
	updatedAt: string
	userCreatedId: string
	userUpdatedId: string
}

export interface WarehouseWriteData {
	title: string
	address: string
	latitude: string | null
	longitude: string | null
}

export interface InventoryDocument {
	id: string
	warehouseId: string
	warehouseTitle: string
	type: string
	status: string
	number: string
	documentDate: string
	sourceFileId: string | null
	reversesDocumentId?: string | null
	reversalDocumentId?: string | null
	reversalDocumentNumber?: string | null
	reversalReason?: string | null
	postedAt?: string | null
}

export interface InventoryDocumentLine {
	id: string
	documentId: string
	lineNumber: number
	productId: string
	productTitle: string
	quantity: string
	metricId: string
	metricTitle: string
}

export interface InventoryDocumentPage {
	items: InventoryDocument[]
	total: number
	page: number
	perPage: number
}

export async function loadInventoryDocuments(client: ApiClient, query: {
	page: number
	itemsPerPage: number
	number?: string
	status?: string
	type?: string
}): Promise<InventoryDocumentPage> {
	const payload = await client.get<unknown>('/inventory-documents', { params: query })
	if (Array.isArray(payload)) {
		return {
			items: payload as InventoryDocument[],
			total: (query.page - 1) * query.itemsPerPage + payload.length,
			page: query.page,
			perPage: query.itemsPerPage,
		}
	}
	if (typeof payload === 'object' && payload !== null) {
		const response = payload as { collection?: unknown; meta?: { total?: unknown; page?: unknown; perPage?: unknown } }
		if (Array.isArray(response.collection) && typeof response.meta?.total === 'number') {
			return {
				items: response.collection as InventoryDocument[],
				total: response.meta.total,
				page: typeof response.meta.page === 'number' ? response.meta.page : query.page,
				perPage: typeof response.meta.perPage === 'number' ? response.meta.perPage : query.itemsPerPage,
			}
		}
	}
	throw new TypeError('Сервер вернул некорректный список документов.')
}

export function loadInventoryDocument(client: ApiClient, id: string): Promise<InventoryDocument> {
	return client.get<InventoryDocument>(`/inventory-documents/${id}`)
}

export async function loadInventoryDocumentLines(client: ApiClient, id: string): Promise<InventoryDocumentLine[]> {
	const payload = await client.get<unknown>(`/inventory-documents/${id}/lines`)
	return collectionItems<InventoryDocumentLine>(payload, 'строк документа')
}

export async function loadWarehouses(client: ApiClient): Promise<Warehouse[]> {
	const payload = await client.get<unknown>('/warehouses', { params: { page: 1, itemsPerPage: 100 } })
	return collectionItems<Warehouse>(payload, 'складов')
}

export async function searchReceiptProducts(client: ApiClient, title = ''): Promise<{ items: Product[]; total: number }> {
	const payload = await client.get<unknown>('/products', { params: {
		page: 1,
		itemsPerPage: 20,
		...(title.trim() ? { title: title.trim() } : {}),
	} })
	if (typeof payload === 'object' && payload !== null) {
		const response = payload as { collection?: unknown; meta?: { total?: unknown } }
		if (Array.isArray(response.collection) && typeof response.meta?.total === 'number') {
			return { items: response.collection as Product[], total: response.meta.total }
		}
	}
	throw new TypeError('Сервер вернул неожиданный формат списка товаров.')
}

export function createInventoryDocument(client: ApiClient, data: {
	warehouseId: string
	number: string
	documentDate: string
	sourceFileId: string | null
}): Promise<InventoryDocument> {
	return client.post<InventoryDocument>('/inventory-documents', data)
}

export function updateInventoryDocument(client: ApiClient, id: string, data: {
	warehouseId: string
	number: string
	documentDate: string
	sourceFileId: string | null
}): Promise<InventoryDocument> {
	return client.put<InventoryDocument>(`/inventory-documents/${id}`, data)
}

export function createInventoryDocumentLine(client: ApiClient, documentId: string, data: {
	productId: string
	quantity: string
}): Promise<InventoryDocumentLine> {
	return client.post<InventoryDocumentLine>(`/inventory-documents/${documentId}/lines`, data)
}

export function updateInventoryDocumentLine(client: ApiClient, documentId: string, lineId: string, data: {
	productId: string
	quantity: string
}): Promise<InventoryDocumentLine> {
	return client.put<InventoryDocumentLine>(`/inventory-documents/${documentId}/lines/${lineId}`, data)
}

export function deleteInventoryDocumentLine(client: ApiClient, documentId: string, lineId: string): Promise<void> {
	return client.delete<void>(`/inventory-documents/${documentId}/lines/${lineId}`)
}

export function postInventoryDocument(client: ApiClient, id: string): Promise<InventoryDocument> {
	return client.post<InventoryDocument>(`/inventory-documents/${id}/post`)
}

export function reverseInventoryDocument(client: ApiClient, id: string, reason: string): Promise<InventoryDocument> {
	return client.post<InventoryDocument>(`/inventory-documents/${id}/reverse`, { reason })
}

export function createWarehouse(client: ApiClient, data: WarehouseWriteData): Promise<Warehouse> {
	return client.post<Warehouse>('/warehouses', data)
}

export function updateWarehouse(client: ApiClient, id: string, data: WarehouseWriteData): Promise<Warehouse> {
	return client.put<Warehouse>(`/warehouses/${id}`, data)
}

export function deleteWarehouse(client: ApiClient, id: string): Promise<void> {
	return client.delete<void>(`/warehouses/${id}`)
}

export async function loadProductWarehouseBalances(client: ApiClient, productId: string): Promise<ProductWarehouseBalance[]> {
	const payload = await client.get<unknown>(`/products/${productId}/inventory-balances`)
	if (Array.isArray(payload)) return payload as ProductWarehouseBalance[]
	if (typeof payload === 'object' && payload !== null) {
		const collection = payload as { collection?: unknown; member?: unknown; 'hydra:member'?: unknown }
		const items = collection.collection ?? collection.member ?? collection['hydra:member']
		if (Array.isArray(items)) return items as ProductWarehouseBalance[]
	}
	throw new TypeError('Сервер вернул некорректное распределение остатков.')
}

export async function loadProductStockMovements(client: ApiClient, productId: string): Promise<ProductStockMovement[]> {
	const payload = await client.get<unknown>(`/products/${productId}/inventory-movements`)
	if (Array.isArray(payload)) return payload as ProductStockMovement[]
	if (typeof payload === 'object' && payload !== null) {
		const collection = payload as { collection?: unknown; member?: unknown; 'hydra:member'?: unknown }
		const items = collection.collection ?? collection.member ?? collection['hydra:member']
		if (Array.isArray(items)) return items as ProductStockMovement[]
	}
	throw new TypeError('Сервер вернул некорректную историю движений товара.')
}

function collectionItems<T>(payload: unknown, label: string): T[] {
	if (Array.isArray(payload)) return payload as T[]
	if (typeof payload === 'object' && payload !== null) {
		const collection = payload as { collection?: unknown; member?: unknown; 'hydra:member'?: unknown }
		const items = collection.collection ?? collection.member ?? collection['hydra:member']
		if (Array.isArray(items)) return items as T[]
	}
	throw new TypeError(`Сервер вернул некорректный список ${label}.`)
}
