import type { RouteRecordRaw } from 'vue-router'

const routes: RouteRecordRaw[] = [
  {
    path: '',
    name: 'overview',
    component: () => import('../../pages/OverviewPage.vue'),
    meta: { title: 'Обзор' }
  }
]

export default routes
