import { computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import type { SortingState } from '@tanstack/vue-table'
import type { GridTableFilterValue } from '../types'

export interface GridQueryField {
	name: string
	key: string
	queryKey?: string
	valueType?: 'boolean'
	operator?: '=' | '>=' | '<='
}

export function useGridQuery(fields: () => GridQueryField[]) {
	const route = useRoute()
	const router = useRouter()
	const filterKey = (field: GridQueryField) => field.queryKey ?? `filter[${field.operator && field.operator !== '=' ? field.operator : ''}${field.key}]`

	const filterValue = computed<GridTableFilterValue>(() => ({
		search: typeof route.query['filter[query]'] === 'string' ? route.query['filter[query]'] : '',
		values: Object.fromEntries(fields().flatMap(field => {
			const value = route.query[filterKey(field)]
			if (typeof value !== 'string' || value === '') return []
			return [[field.name, field.valueType === 'boolean' ? value === 'true' : value]]
		})),
	}))
	const sorting = computed<SortingState>(() => Object.entries(route.query).flatMap(([key, value]) => {
		const match = /^sort\[([^\]]+)\]$/.exec(key)
		return match && (value === 'asc' || value === 'desc') ? [{ id: match[1]!, desc: value === 'desc' }] : []
	}))

	function applyFilter(value: GridTableFilterValue): void {
		const query = { ...route.query }
		for (const key of Object.keys(query)) if (key.startsWith('filter[') || key === 'page' || fields().some(field => field.queryKey === key)) delete query[key]
		if (value.search.trim()) query['filter[query]'] = value.search.trim()
		for (const field of fields()) {
			const fieldValue = value.values[field.name]
			if (fieldValue !== undefined && fieldValue !== null && fieldValue !== '') {
				query[filterKey(field)] = String(fieldValue)
			}
		}
		void router.replace({ query })
	}

	function applySort(value: SortingState): void {
		const query = { ...route.query }
		for (const key of Object.keys(query)) if (key.startsWith('sort[') || key === 'page') delete query[key]
		for (const item of value) query[`sort[${item.id}]`] = item.desc ? 'desc' : 'asc'
		void router.replace({ query })
	}

	return { filterValue, sorting, applyFilter, applySort }
}
