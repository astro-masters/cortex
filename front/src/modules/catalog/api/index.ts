import type { ApiClient } from '@/shared/api'

export interface Product {
	id: string
	title: string
	metricId: string
	metricTitle: string
	metricRate: string
	quantity?: string | null
	createdAt: string
	updatedAt: string
	userCreatedId: string
	userUpdatedId: string
}

export interface MeasurementUnit {
	id: string
	code: string
	title: string
}

export const PRODUCT_PAGE_SIZE = 30

export interface ProductPage {
	items: Product[]
	total: number
}

export async function loadProducts(client: ApiClient, page: number, title?: string, metricId?: string): Promise<ProductPage> {
	const payload = await client.get<unknown>('/products', { params: {
		page,
		itemsPerPage: PRODUCT_PAGE_SIZE,
		...(title ? { title } : {}),
		...(metricId ? { metricId } : {}),
	} })
	if (typeof payload === 'object' && payload !== null) {
		const response = payload as { collection?: unknown; meta?: { total?: unknown } }
		if (Array.isArray(response.collection) && typeof response.meta?.total === 'number') {
			return { items: response.collection as Product[], total: response.meta.total }
		}
	}
	throw new TypeError('Сервер вернул неожиданный формат списка товаров.')
}

export async function loadMeasurementUnits(client: ApiClient): Promise<MeasurementUnit[]> {
	const units: MeasurementUnit[] = []
	let page = 1
	while (true) {
		const payload = await client.get<unknown>('/measurement-units', { params: { page, itemsPerPage: 100 } })
		const portion = collectionItems<MeasurementUnit>(payload, 'единиц измерения')
		units.push(...portion)
		if (portion.length < 100) return units
		page += 1
	}
}

export function createMeasurementUnit(client: ApiClient, data: Pick<MeasurementUnit, 'code' | 'title'>): Promise<MeasurementUnit> {
	return client.post<MeasurementUnit>('/measurement-units', data)
}

export function createProduct(client: ApiClient, data: Pick<Product, 'title' | 'metricId' | 'metricRate'>): Promise<Product> {
	return client.post<Product>('/products', data)
}

export function updateProduct(client: ApiClient, id: string, data: Pick<Product, 'title' | 'metricRate'>): Promise<Product> {
	return client.put<Product>(`/products/${id}`, data)
}

export function deleteProduct(client: ApiClient, id: string): Promise<void> {
	return client.delete<void>(`/products/${id}`)
}

function collectionItems<T>(payload: unknown, label: string): T[] {
	if (Array.isArray(payload)) return payload as T[]
	if (typeof payload === 'object' && payload !== null) {
		const collection = payload as { 'hydra:member'?: unknown; member?: unknown }
		const members = collection['hydra:member'] ?? collection.member
		if (Array.isArray(members)) return members as T[]
	}
	throw new TypeError(`Сервер вернул неожиданный формат списка ${label}.`)
}
