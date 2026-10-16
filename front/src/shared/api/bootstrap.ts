import axios from 'axios'
import { env } from '../config/env'
import { createApiClient } from './core'
import { AxiosHttpProvider, normalizeAxiosError } from './providers'

export const http = axios.create({
    baseURL: env.apiBaseUrl,
    timeout: 10000,
    withCredentials: true,
    headers: { Accept: 'application/json' }
})

http.interceptors.request.use(config => {
    const method = config.method?.toUpperCase()
    if (method && !['GET', 'HEAD', 'OPTIONS'].includes(method) && typeof document !== 'undefined') {
        const cookie = document.cookie.split(';').map(value => value.trim()).find(value => value.startsWith('cortex_csrf='))
        if (cookie) {
            config.headers.set('X-CSRF-Token', decodeURIComponent(cookie.slice('cortex_csrf='.length)))
        }
    }

    return config
})

export const client = createApiClient({
    provider: new AxiosHttpProvider(http),
    normalizeError: normalizeAxiosError
})
