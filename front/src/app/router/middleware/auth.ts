import type { RouteMiddleware } from '../middleware'
import { isAppApiError } from '@/shared/api'
import { useSessionStore } from '../../model/useSessionStore'

export const authMiddleware: RouteMiddleware = async (_from, to, pinia, client) => {
    const session = useSessionStore(pinia)

    try {
        await session.loadCurrentUser(client)
        return true
    } catch (error) {
        if (!isAppApiError(error) || error.type !== 'unauthorized') {
            throw error
        }
    }

    try {
        await session.refresh(client)
        return true
    } catch (error) {
        if (!isAppApiError(error) || error.type !== 'unauthorized') {
            throw error
        }

        session.clear()
        return { name: 'login', query: { redirect: to.fullPath } }
    }
}
