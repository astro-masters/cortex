import type { ApiClient } from '@/shared/api'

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
