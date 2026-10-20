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
        component: () => import('../../pages/EstimateDetailLayout.vue'),
        children: [
            {
                path: '',
                name: 'estimate-detail',
                component: () => import('../../pages/EstimateGroupedPage.vue'),
                meta: { title: 'Смета договора' },
            },
            {
                path: 'flat',
                name: 'estimate-detail-flat',
                component: () => import('../../pages/EstimateDetailPage.vue'),
                meta: { title: 'Смета договора' },
            },
        ],
    },
]

export default routes
