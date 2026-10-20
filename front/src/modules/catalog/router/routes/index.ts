import type { RouteRecordRaw } from 'vue-router'

const routes: RouteRecordRaw[] = [
	{
		path: 'products',
		name: 'products',
		component: () => import('../../pages/ProductsPage.vue'),
		meta: { title: 'Товары' },
	},
]

export default routes
