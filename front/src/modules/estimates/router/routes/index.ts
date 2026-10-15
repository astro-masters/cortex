import type { RouteRecordRaw } from 'vue-router'

const routes: RouteRecordRaw[] = [
    {
        path: 'estimates',
        name: 'estimates',
        component: () => import('../../pages/EstimatesPage.vue'),
        meta: { title: 'Сметы' }
    },
    {
        path: 'estimates/:contractId/:estimateId/:contractNumber',
        name: 'estimate-detail',
        component: () => import('../../pages/EstimateDetailPage.vue'),
        meta: { title: 'Смета договора' },
    },
]

export default routes
