import type { RouteRecordRaw } from 'vue-router'

const routes: RouteRecordRaw[] = [
    {
        path: 'identity',
        component: () => import('../../pages/IdentityLayout.vue'),
        meta: { title: 'Пользователи и доступы' },
        children: [
            { path: '', redirect: { name: 'identity-users' } },
            {
                path: 'users',
                name: 'identity-users',
                component: () => import('../../pages/IdentityPage.vue'),
                props: { section: 'users' },
                meta: { title: 'Пользователи' },
            },
            {
                path: 'roles',
                name: 'identity-roles',
                component: () => import('../../pages/IdentityPage.vue'),
                props: { section: 'roles' },
                meta: { title: 'Роли' },
            },
            {
                path: 'permissions',
                name: 'identity-permissions',
                component: () => import('../../pages/IdentityPage.vue'),
                props: { section: 'permissions' },
                meta: { title: 'Права доступа' },
            },
        ],
    },
]

export default routes
