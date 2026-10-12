import type { FormOptionItem, NormalizedFormOption } from './types'

export function normalizeFormOptions(items: FormOptionItem[]): NormalizedFormOption[] {
	const normalizedItems = new Map<string | number, NormalizedFormOption>()

	for (const item of items) {
		if (item.id === null || item.id === undefined) {
			continue
		}

		normalizedItems.set(item.id, {
			...item,
			id: item.id,
			label: item.title ?? item.code ?? String(item.id),
		})
	}

	return [...normalizedItems.values()]
}

export function mergeFormOptions(
	...collections: FormOptionItem[][]
): NormalizedFormOption[] {
	return normalizeFormOptions(collections.flat())
}

export function extractFormOptions(
	response: unknown,
	responsePath?: string,
): FormOptionItem[] {
	const value = responsePath
		? getValueByPath(response, responsePath)
		: response

	if (!Array.isArray(value)) {
		throw new Error('Источник вариантов формы вернул некорректный ответ')
	}

	return value.filter(isFormOptionItem)
}

function getValueByPath(value: unknown, path: string): unknown {
	return path.split('.').reduce<unknown>((currentValue, segment) => {
		if (
			typeof currentValue !== 'object'
			|| currentValue === null
			|| !Object.hasOwn(currentValue, segment)
		) {
			return undefined
		}

		return (currentValue as Record<string, unknown>)[segment]
	}, value)
}

function isFormOptionItem(value: unknown): value is FormOptionItem {
	return typeof value === 'object' && value !== null
}
