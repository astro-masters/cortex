<script setup lang="ts" generic="TData extends object">
	import { computed, h, onBeforeUnmount, ref, resolveComponent, shallowRef, watch } from 'vue'
	import { useRoute } from 'vue-router'
	import type { CellContext, Row } from '@tanstack/vue-table'
	import { isAppApiError, useApiClient } from '@/shared/api'
	import type { FormOptionItem, FormOptionsLoader } from '@/shared/lib/dynamic-form/core'
	import GridTable from './GridTable.vue'
	import { type GridQueryField, useGridQuery } from './composable/useGridQuery'
	import type { GridTableColumn, GridTableFilterField } from './types'

	type ColumnDescription = {
		key: string
		label: string
		sortable: boolean
		format?: 'join' | 'map' | 'badges'
		labels?: Record<string, string>
		wrap?: boolean
		width?: string
	}
	type TableDescription = {
		code: string
		searchTitle: string
		columns: ColumnDescription[]
		filters: (GridTableFilterField & GridQueryField)[]
		pagination: { defaultPerPage: number; allowedPerPage: number[] }
	}
	type GridResponse<T> = {
		table: TableDescription
		collection: T[]
		meta: { page: number; perPage: number; total: number; cntPages: number }
	}

	const props = withDefaults(defineProps<{
		uri: string
		queryParams?: string[]
		fixedParams?: Record<string, string>
		empty?: string
		rowActions?: (row: Row<TData>) => Record<string, unknown>[]
		withSelection?: boolean
		withRowActions?: boolean
	}>(), {
		withRowActions: true,
	})
	defineSlots<Record<string, (scope: any) => any>>()

	const client = useApiClient()
	const route = useRoute()
	const response = shallowRef<GridResponse<TData> | null>(null)
	const loading = ref(false)
	const error = ref('')
	const query = useGridQuery(() => response.value?.table.filters ?? [])
	let sequence = 0
	let controller: AbortController | null = null

	const columns = computed<GridTableColumn<TData>[]>(() => (response.value?.table.columns ?? []).map(description => ({
		accessorKey: description.key,
		label: description.label,
		isSortable: description.sortable,
		meta: description.wrap || description.width ? {
			style: {
				th: description.width ? { width: description.width, maxWidth: description.width } : undefined,
				td: { ...(description.width ? { width: description.width, maxWidth: description.width } : {}), whiteSpace: 'normal', overflowWrap: 'anywhere' },
			}
		} : undefined,
		cell: description.format ? (context: CellContext<TData, unknown>) => renderCell(context.row, description) : undefined,
	} as GridTableColumn<TData>)))

	function renderCell(row: Row<TData>, column: ColumnDescription) {
		const value = (row.original as Record<string, unknown>)[column.key]
		if (column.format === 'join') return Array.isArray(value) ? value.join(', ') || '—' : '—'
		if (column.format === 'map') return column.labels?.[String(typeof value === 'boolean' ? Number(value) : value)] ?? String(value ?? '—')
		if (column.format === 'badges') {
			if (!Array.isArray(value) || value.length === 0) return 'Нет прав'
			const label = (item: unknown) => column.labels?.[String(item)] ?? String(item)
			const badges = value.slice(0, 2).map((item: unknown) => h(resolveComponent('UBadge'), {
				key: String(item), color: 'neutral', variant: 'subtle', label: label(item), class: 'max-w-44 truncate',
			}))
			if (value.length > 2) badges.push(h(resolveComponent('UPopover'), {
				key: 'more',
				content: { align: 'end', side: 'bottom' },
				ui: { content: 'grid-table-badge-popover' },
			}, {
				default: () => h(resolveComponent('UButton'), {
					label: `ещё ${value.length - 2}`,
					color: 'neutral',
					variant: 'outline',
					size: 'xs',
					'aria-label': `Показать все права доступа: ${value.length}`,
				}),
				content: () => h('div', { class: 'grid-table-badge-popover__body' }, [
					h('strong', `Права доступа · ${value.length}`),
					h('ul', value.map((item: unknown) => h('li', { key: String(item) }, label(item)))),
				]),
			}))
			return h('div', { class: 'flex min-w-0 items-center gap-1 overflow-hidden whitespace-nowrap' }, badges)
		}
		return String(value ?? '')
	}

	function requestParams(): Record<string, string> {
		const params: Record<string, string> = { ...(props.fixedParams ?? {}) }
		const directQueryKeys = new Set([
			...(props.queryParams ?? []),
			...(response.value?.table.filters.flatMap(field => field.queryKey ? [field.queryKey] : []) ?? []),
		])
		for (const [key, value] of Object.entries(route.query)) {
			if ((key === 'page' || key === 'perPage' || /^filter\[[^\]]+\]$/.test(key) || /^sort\[[^\]]+\]$/.test(key) || directQueryKeys.has(key)) && typeof value === 'string') {
				params[key] = value
			}
		}
		return params
	}

	async function refresh(): Promise<void> {
		controller?.abort()
		const current = new AbortController()
		controller = current
		const request = ++sequence
		loading.value = true
		error.value = ''
		try {
			const payload = await client.get<unknown>(props.uri, { params: requestParams(), signal: current.signal })
			if (!isGridResponse(payload)) throw new TypeError('Сервер вернул некорректный формат таблицы.')
			if (request === sequence) response.value = payload as GridResponse<TData>
		} catch (cause) {
			if (current.signal.aborted || request !== sequence) return
			error.value = isAppApiError(cause) && cause.type === 'forbidden'
				? 'У вашей учётной записи нет доступа к этому списку.'
				: cause instanceof Error ? cause.message : 'Не удалось загрузить таблицу.'
		} finally {
			if (request === sequence) {
				loading.value = false
				controller = null
			}
		}
	}

	function isGridResponse(value: unknown): value is GridResponse<unknown> {
		if (typeof value !== 'object' || value === null) return false
		const data = value as Partial<GridResponse<unknown>>
		return Array.isArray(data.collection) && typeof data.table?.code === 'string'
			&& Array.isArray(data.table.columns) && Array.isArray(data.table.filters)
			&& typeof data.meta?.total === 'number' && typeof data.meta.perPage === 'number'
	}

	const optionsLoader: FormOptionsLoader = async ({ datasource, query: search, signal }): Promise<FormOptionItem[]> => {
		const payload = await client.get<unknown>(datasource.url, { params: { [datasource.queryParam ?? 'query']: search }, signal })
		let items: unknown = payload
		if (typeof payload === 'object' && payload !== null) {
			const collection = payload as { collection?: unknown; member?: unknown; 'hydra:member'?: unknown }
			items = collection.collection ?? collection.member ?? collection['hydra:member'] ?? payload
		}
		if (!Array.isArray(items)) throw new TypeError('Сервер вернул некорректный список вариантов фильтра.')
		return items.flatMap((item: unknown): FormOptionItem[] => {
			if (typeof item !== 'object' || item === null) return []
			const source = item as Record<string, unknown>
			const id = source[datasource.idKey ?? 'id']
			const label = source[datasource.labelKey ?? 'title']
			return typeof id === 'string' || typeof id === 'number'
				? [{ ...source, id, title: typeof label === 'string' ? label : String(id) }]
				: []
		})
	}

	watch(() => [props.uri, route.query] as const, () => void refresh(), { deep: true, immediate: true })
	onBeforeUnmount(() => controller?.abort())
	defineExpose({ refresh })
</script>

<template>
	<div v-if="loading && !response" class="grid-resource-state" aria-label="Загрузка списка">
		<USkeleton class="h-12 w-full" />
		<USkeleton class="h-64 w-full" />
	</div>
	<div v-else-if="error" class="grid-resource-error" role="alert">
		<span>{{ error }}</span>
		<UButton color="neutral" variant="outline" @click="refresh">Повторить</UButton>
	</div>
	<GridTable v-else-if="response" :name="response.table.code" :data="response.collection" :columns="columns"
		:row-actions="rowActions" :with-selection="withSelection" :loading="loading" :empty="empty"
		:with-row-actions="withRowActions"
		:filters="response.table.filters" :filter-value="query.filterValue.value" :search-title="response.table.searchTitle"
		:options-loader="optionsLoader" :sorting-value="query.sorting.value"
		:pagination="{ total: response.meta.total, pageSize: response.meta.perPage }"
		@filter="query.applyFilter" @sort="query.applySort">
		<template v-for="(_, slotName) in $slots" :key="slotName" #[slotName]="scope">
			<slot :name="slotName" v-bind="scope" />
		</template>
	</GridTable>
</template>

<style scoped>
	.grid-resource-state {
		display: grid;
		gap: 10px;
	}

	.grid-resource-error {
		display: flex;
		align-items: center;
		justify-content: space-between;
		gap: 12px;
		padding: 16px;
		border: 1px solid var(--cx-border);
		border-radius: var(--cx-radius-lg);
	}

	:global(.grid-table-badge-popover) {
		width: min(360px, calc(100vw - 32px));
		max-height: min(60vh, 420px);
		overflow: auto;
		padding: 0;
		border-color: var(--cx-border);
		background: var(--cx-surface-raised);
	}

	:global(.grid-table-badge-popover__body) {
		padding: 14px 16px;
		font-size: 13px;
	}

	:global(.grid-table-badge-popover__body ul) {
		display: grid;
		gap: 7px;
		margin: 10px 0 0;
		padding-left: 18px;
	}
</style>
