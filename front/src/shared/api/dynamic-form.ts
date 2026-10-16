import type { DynamicFormResponse, FormState } from '../lib/dynamic-form/core'
import type { ApiClient } from './core'

export function submitDynamicForm<TResponse>(
	client: ApiClient,
	form: DynamicFormResponse,
	data: FormState,
): Promise<TResponse> {
	const body = Object.fromEntries(
		Object.entries(data).filter((entry): entry is [string, Exclude<FormState[string], undefined>] => entry[1] !== undefined),
	)

	switch (form.submit.method) {
		case 'POST':
			return client.post<TResponse, typeof body>(form.submit.url, body)
		case 'PUT':
			return client.put<TResponse, typeof body>(form.submit.url, body)
		case 'PATCH':
			return client.patch<TResponse, typeof body>(form.submit.url, body)
	}
}
