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
	contractNumbers: string
}

export interface UpdPreviewLine {
	sourceLineNumber: string
	title: string
	sourceUnit: string
	unitCode: string
	quantity: string
	price: string | null
	vat: string | null
	metricId: string | null
	zoneId: string | null
	errors: string[]
	validationErrors: string[]
}

export interface UpdPreview {
	fileHash: string
	externalId: string
	number: string
	date: string
	seller: Record<string, unknown>
	buyer: Record<string, unknown>
	lines: UpdPreviewLine[]
	warnings: string[]
	importedDocumentNumber: string | null
}

export interface UpdLineAssignment {
	contractId: string | null
	warehouseId: string | null
	zoneId: string | null
	estimatePositionId: string | null
	metricId: string | null
}

export interface UpdDraft {
	id: string
	fileId: string
	fileHash: string
	preview: UpdPreview
	assignments: Record<string, UpdLineAssignment>
	documentIds: string[]
}

export function createUpdDraft(client: ApiClient, fileId: string): Promise<UpdDraft> {
	return client.post<UpdDraft>('/inventory-upd-drafts', { fileId })
}

export function loadUpdDraft(client: ApiClient, id: string): Promise<UpdDraft> {
	return client.get<UpdDraft>(`/inventory-upd-drafts/${id}`)
}

export function saveUpdDraft(client: ApiClient, id: string, assignments: Record<string, UpdLineAssignment>): Promise<UpdDraft> {
	return client.put<UpdDraft>(`/inventory-upd-drafts/${id}`, { assignments })
}

export function postUpdDraft(client: ApiClient, id: string): Promise<UpdDraft> {
	return client.post<UpdDraft>(`/inventory-upd-drafts/${id}/post`)
}

export function previewReceiptImport(client: ApiClient, fileId: string, contractId: string): Promise<UpdPreview> {
	return client.post<UpdPreview>('/inventory-receipt-imports/preview', { fileId, contractId })
}

export function confirmReceiptImport(client: ApiClient, data: { fileId: string; fileHash: string; warehouseId: string; estimateVersionId: string | null; requestKey: string; units: Record<string, string>; zones: Record<string, string> }): Promise<InventoryDocument> {
	return client.post<InventoryDocument>('/inventory-receipt-imports/confirm', data)
}

export function assignReceiptEstimatePosition(client: ApiClient, documentId: string, lineIds: string[], estimatePositionId: string | null): Promise<InventoryDocumentLine[]> {
	return client.post<InventoryDocumentLine[]>(`/inventory-documents/${documentId}/lines/estimate-position`, { lineIds, estimatePositionId })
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
	actorName: string
	createdAt: string
	destinationWarehouseTitle: string | null
}

export function transferInventory(client: ApiClient, data: { productId: string; sourceWarehouseId: string; destinationWarehouseId: string; quantity: string }): Promise<unknown> {
	return client.post('/inventory-transfers', data)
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
	contractId: string | null
	responsibleUserId: string
}

export interface WarehouseWriteData {
	title: string
	description?: string | null
	contractId?: string | null
	address: string
	latitude: string | null
	longitude: string | null
	responsibleUserId: string
}

export function loadWarehouse(client: ApiClient, id: string): Promise<Warehouse> {
	return client.get<Warehouse>(`/warehouses/${id}`)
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
	sourceFileName?: string | null
	sourceHash?: string | null
	reversesDocumentId?: string | null
	reversalDocumentId?: string | null
	reversalDocumentNumber?: string | null
	reversalReason?: string | null
	postedAt?: string | null
	estimateVersionId?: string | null
}

export interface InventoryDocumentLine {
	id: string
	documentId: string
	lineNumber: number
	productId: string | null
	productTitle: string
	quantity: string
	metricId: string
	metricTitle: string
	title: string
	estimatePositionId?: string | null
	estimatePositionCode?: string | null
	estimatePositionName?: string | null
	zoneId?: string | null
	zoneTitle?: string | null
	zoneCode?: string | null
}

export interface WarehouseZone {
	warehouseId: string | null
	id: string
	code: string
	title: string
}

export async function loadWarehouseZones(client: ApiClient): Promise<WarehouseZone[]> {
	return collectionItems<WarehouseZone>(await client.get<unknown>('/warehouse-zones'), 'зон склада')
}

export function createWarehouseZone(client: ApiClient, data: { warehouseId: string; code: string; title: string }): Promise<WarehouseZone> {
	return client.post<WarehouseZone>('/warehouse-zones', data)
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
	warehouseId?: string
	sort?: 'createdAt'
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
	const warehouses: Warehouse[] = []
	for (let page = 1; ; page++) {
		const payload = await client.get<unknown>('/warehouses', { params: { page, itemsPerPage: 100 } })
		const items = collectionItems<Warehouse>(payload, 'складов')
		warehouses.push(...items)
		if (items.length < 100) return warehouses
	}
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
	estimateVersionId?: string | null
}): Promise<InventoryDocument> {
	return client.post<InventoryDocument>('/inventory-documents', data)
}

export function updateInventoryDocument(client: ApiClient, id: string, data: {
	warehouseId: string
	number: string
	documentDate: string
	sourceFileId: string | null
	estimateVersionId?: string | null
}): Promise<InventoryDocument> {
	return client.put<InventoryDocument>(`/inventory-documents/${id}`, data)
}

export function createInventoryDocumentLine(client: ApiClient, documentId: string, data: {
	productId?: string | null
	title: string
	metricId: string
	quantity: string
	zoneId?: string | null
}): Promise<InventoryDocumentLine> {
	return client.post<InventoryDocumentLine>(`/inventory-documents/${documentId}/lines`, data)
}

export function updateInventoryDocumentLine(client: ApiClient, documentId: string, lineId: string, data: {
	productId?: string | null
	title: string
	metricId: string
	quantity: string
	zoneId?: string | null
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
