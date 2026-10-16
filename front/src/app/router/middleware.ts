import type { Pinia } from 'pinia'
import type { NavigationGuardReturn, RouteLocationNormalized } from 'vue-router'
import type { ApiClient } from '@/shared/api'
import { authMiddleware } from './middleware/auth'

export type RouteMiddleware = (
    from: RouteLocationNormalized,
    to: RouteLocationNormalized,
    pinia: Pinia,
    client: ApiClient
) => NavigationGuardReturn | Promise<NavigationGuardReturn>

const middlewareRegistry = {
    auth: authMiddleware
} satisfies Record<string, RouteMiddleware>

export type RouteMiddlewareEntry = keyof typeof middlewareRegistry | RouteMiddleware

declare module 'vue-router' {
    interface RouteMeta {
        middleware?: RouteMiddlewareEntry[]
        title?: string
    }
}

export async function runRouteMiddleware(
    from: RouteLocationNormalized,
    to: RouteLocationNormalized,
    pinia: Pinia,
    client: ApiClient
): Promise<NavigationGuardReturn> {
    for (const record of to.matched) {
        for (const entry of record.meta.middleware ?? []) {
            const middleware = typeof entry === 'string' ? middlewareRegistry[entry] : entry
            const result = await middleware(from, to, pinia, client)

            if (result !== undefined && result !== true) {
                return result
            }
        }
    }

    return true
}
