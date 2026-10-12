import type { RouteRecordRaw } from 'vue-router'

const routes: RouteRecordRaw[] = [
  {
    path: 'projects',
    name: 'projects',
    component: () => import('../../pages/ProjectsPage.vue'),
    meta: { title: 'Проекты' }
  }
]

export default routes
