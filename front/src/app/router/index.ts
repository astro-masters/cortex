import { createRouter, createWebHistory, type RouteRecordRaw } from 'vue-router'
import type { Pinia } from 'pinia'
import type { ApiClient } from '@/shared/api'
import { client } from '@/shared/api/bootstrap'
import { runRouteMiddleware } from './middleware'
import LoginLayout from '../layout/LoginLayout.vue'
import MainLayout from '../layout/MainLayout.vue'
import { RouteNames } from "@/app/router/RouteNames";

type RouteModule = { default: RouteRecordRaw[] }

const modules = import.meta.glob<RouteModule>('../../modules/*/router/routes/index.ts', { eager: true })

export const createAppRouter = (pinia: Pinia, apiClient: ApiClient = client) => {
    const router = createRouter({
        history: createWebHistory(),
        routes: [
            {
                path: '/',
                name: RouteNames.HOME,
                component: MainLayout,
                meta: { middleware: ['auth'] },
                children: []
            },
            {
                path: '/login',
                component: LoginLayout,
                children: [
                    {
                        path: '',
                        name: RouteNames.LOGIN,
                        component: () => import('../pages/LoginPage.vue'),
                        meta: { title: 'Вход' }
                    },
                    {
                        path: 'forgot-password',
                        name: RouteNames.FORGOT_PASSWORD,
                        component: () => import('../pages/ForgotPasswordPage.vue'),
                        meta: { title: 'Восстановление доступа' }
                    },
                    {
                        path: 'reset-password',
                        name: RouteNames.RESET_PASSWORD,
                        component: () => import('../pages/ResetPasswordPage.vue'),
                        meta: { title: 'Новый пароль' }
                    }
                ]
            }
        ]
    })

    for (const path of Object.keys(modules).sort()) {
        for (const route of modules[path]?.default ?? []) {
            router.addRoute(RouteNames.HOME, route)
        }
    }

    router.beforeEach((to, from) => runRouteMiddleware(from, to, pinia, apiClient))

    return router
}
