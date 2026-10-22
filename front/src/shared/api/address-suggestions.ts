import type { FormOptionsLoader } from '../lib/dynamic-form/core'
import type { ApiClient } from './core'

export interface AddressSuggestion {
	value: string
	unrestrictedValue: string
	latitude: string | null
	longitude: string | null
}

export function createAddressSuggestionLoader(client: ApiClient): FormOptionsLoader {
	return async ({ datasource, query, signal }) => {
		const payload = await client.get<unknown>(datasource.url, {
			params: { [datasource.queryParam ?? 'query']: query },
			signal,
		})

		if (!Array.isArray(payload)) {
			throw new TypeError('Сервер вернул некорректные подсказки адресов.')
		}

		return payload.flatMap((item: unknown) => {
			if (typeof item !== 'object' || item === null) return []

			const suggestion = item as Record<string, unknown>
			const id = suggestion[datasource.idKey ?? 'value']
			const title = suggestion[datasource.labelKey ?? 'value']
			if ((typeof id !== 'string' && typeof id !== 'number') || typeof title !== 'string' || title.trim() === '') return []

			return [{
				...suggestion,
				id,
				title,
			}]
		})
	}
}
