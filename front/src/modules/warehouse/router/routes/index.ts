import type { RouteRecordRaw } from 'vue-router'

const placeholder = () => import('../../pages/WarehousePlaceholderPage.vue')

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
		component: placeholder,
		props: {
			title: 'Документы',
			description: 'Приходы, перемещения и другие складские операции.',
			icon: 'i-lucide-files',
		},
		meta: { title: 'Документы' },
	},
	{
		path: 'warehouses',
		name: 'warehouses',
		component: placeholder,
		props: {
			title: 'Склады',
			description: 'Места хранения материалов и их адреса.',
			icon: 'i-lucide-warehouse',
		},
		meta: { title: 'Склады' },
	},
]

export default routes
