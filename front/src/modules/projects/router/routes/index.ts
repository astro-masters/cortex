import type { RouteRecordRaw } from 'vue-router'

const routes: RouteRecordRaw[] = [
    {
        path: 'contracts/new',
        name: 'contract-create-wizard',
        component: () => import('../../pages/ContractCreateWizardPage.vue'),
        meta: { title: 'Новый договор' }
    },
    {
        path: 'projects',
        name: 'projects',
        component: () => import('../../pages/ProjectsPage.vue'),
        meta: { title: 'Проекты' }
    },
    {
        path: 'projects/:id',
        name: 'project-detail',
        component: () => import('../../pages/ProjectDetailPage.vue'),
        meta: { title: 'Проект' }
    }
]

export default routes
