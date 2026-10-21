import { acceptHMRUpdate, defineStore } from 'pinia'
import { shallowRef } from 'vue'
import { z } from 'zod'
import type { ApiClient } from '@/shared/api'

const userSchema = z.object({
    id: z.uuid(),
    email: z.email(),
    fio: z.string(),
    permissions: z.array(z.string())
})

const authResponseSchema = z.object({ user: userSchema })

export type SessionUser = z.infer<typeof userSchema>

export const useSessionStore = defineStore('session', () => {
    const user = shallowRef<SessionUser | null>(null)

    function setUser(response: unknown): SessionUser {
        const parsed = authResponseSchema.parse(response).user
        user.value = parsed
        return parsed
    }

    async function loadCurrentUser(client: ApiClient): Promise<SessionUser> {
        return setUser(await client.get<unknown>('/auth/me', { skipErrorHandler: true }))
    }

    async function refresh(client: ApiClient): Promise<SessionUser> {
        return setUser(await client.post<unknown>('/auth/refresh', undefined, { skipErrorHandler: true }))
    }

    async function login(client: ApiClient, identifier: string, password: string): Promise<SessionUser> {
        return setUser(await client.post<unknown>('/auth/login', { identifier, password }))
    }

    async function logout(client: ApiClient): Promise<void> {
        try {
            await client.post<unknown>('/auth/logout')
        } finally {
            clear()
        }
    }

    function clear(): void {
        user.value = null
    }

    return { user, loadCurrentUser, refresh, login, logout, clear }
})

if (import.meta.hot) {
    import.meta.hot.accept(acceptHMRUpdate(useSessionStore, import.meta.hot))
}
