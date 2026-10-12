import type { App, InjectionKey } from 'vue'
import { inject } from 'vue'
import type { ApiClient } from '../core'

export const apiClientKey: InjectionKey<ApiClient> = Symbol('api-client')

export function provideApiClient(app: App, client: ApiClient): void {
	app.provide(apiClientKey, client)
}

export function useApiClient(): ApiClient {
	const client = inject(apiClientKey)

	if (!client) {
		throw new Error('API клиент не был зарегистрирован в приложении')
	}

	return client
}
