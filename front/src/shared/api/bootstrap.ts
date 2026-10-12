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

export const client = createApiClient({
    provider: new AxiosHttpProvider(http),
    normalizeError: normalizeAxiosError
})
