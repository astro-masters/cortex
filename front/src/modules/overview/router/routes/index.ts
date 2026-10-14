import type { RouteRecordRaw } from 'vue-router'
import { contractRegistryMiddleware } from '../middleware/contractRegistry'

const routes: RouteRecordRaw[] = [
    {
        path: '',
        name: 'overview',
        component: () => import('../../pages/OverviewPage.vue'),
        meta: { title: 'Обзор', middleware: [contractRegistryMiddleware] }
    }
]

export default routes
