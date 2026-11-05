import type { RouteRecordRaw } from 'vue-router'

const routes: RouteRecordRaw[] = [
	{
		path: 'inventory',
		name: 'warehouse-inventory',
		component: () => import('../../pages/InventoryBalancesPage.vue'),
		meta: { title: 'Остатки' },
	},
	{
		path: 'documents',
		name: 'warehouse-documents',
		component: () => import('../../pages/DocumentsPage.vue'),
		meta: { title: 'Документы' },
	},
	{
		path: 'documents/new',
		name: 'warehouse-document-create',
		component: () => import('../../pages/UpdReceiptPage.vue'),
		meta: { title: 'Импорт ЭДО' },
	},
	{
		path: 'documents/manual',
		name: 'warehouse-document-manual',
		component: () => import('../../pages/ReceiptCreatePage.vue'),
		meta: { title: 'Приёмка материалов вручную' },
	},
	{
		path: 'documents/inventory/drafts',
		name: 'warehouse-document-drafts',
		component: () => import('../../pages/InventoryDraftsPage.vue'),
		meta: { title: 'Черновики приёмки' },
	},
	{
		path: 'warehouses',
		name: 'warehouses',
		component: () => import('../../pages/WarehousesPage.vue'),
		meta: { title: 'Склады' },
	},
	{
		path: 'warehouses/:warehouseId(\\d+)',
		name: 'warehouse-balances',
		component: () => import('../../pages/InventoryBalancesPage.vue'),
		meta: { title: 'Остатки склада' },
	},
]

export default routes
