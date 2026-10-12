import type { RouteRecordRaw } from 'vue-router'

const routes: RouteRecordRaw[] = [
    {
        path: 'estimates',
        name: 'estimates',
        component: () => import('../../pages/EstimatesPage.vue'),
        meta: { title: 'Сметы' }
    }
]

export default routes
