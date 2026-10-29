<script setup lang="ts" generic="TData extends object">
	import { computed, h, nextTick, onBeforeUnmount, onMounted, resolveComponent, useTemplateRef, watch } from 'vue'
	import type { HeaderContext, Row, SortingState, Table } from '@tanstack/vue-table'
	import type { TableColumn } from '@nuxt/ui'
	import { useRoute, useRouter } from 'vue-router'
	import type { FormOptionsLoader } from '@/shared/lib/dynamic-form/core'
	import { useColumnReorder } from './composable/useColumnReorder'
	import { useGridTableStorage } from './composable/useGridTableStorage'
	import GridTableFilter from './GridTableFilter.vue'
	import type { GridTableColumn, GridTableFilterField, GridTableFilterValue, GridTablePagination } from './types'

	const props = withDefaults(defineProps<{
		name: string
		data: TData[]
		columns: GridTableColumn<TData>[]
		filters?: GridTableFilterField[]
		filterValue?: GridTableFilterValue
		sortingValue?: SortingState
		pagination?: GridTablePagination
		searchTitle?: string
		optionsLoader?: FormOptionsLoader
		loading?: boolean
		empty?: string
		isDraggableColumn?: boolean
		cellClass?: string
		rowStyle?: (row: Row<TData>) => Record<string, string>
		rowActions?: (row: Row<TData>) => Record<string, unknown>[]
		withSelection?: boolean
		withRowActions?: boolean
	}>(), {
		loading: false,
		empty: 'Данные не найдены.',
		isDraggableColumn: true,
		withSelection: true,
		withRowActions: true,
		filterValue: () => ({ search: '', values: {} }),
		searchTitle: '',
	})

	const emit = defineEmits<{
		(e: 'filter', value: GridTableFilterValue)
		(e: 'sort', value: SortingState)
	}>()

	defineSlots<Record<string, (scope: any) => any>>()

	type TableInstance = { tableApi?: Table<TData>; tableRef?: HTMLTableElement }
	const table = useTemplateRef<TableInstance>('table')
	const route = useRoute()
	const router = useRouter()
	const currentPage = computed(() => {
		const key = props.pagination?.queryKey ?? 'page'
		const value = route.query[key]
		const page = typeof value === 'string' && /^[1-9]\d*$/.test(value) ? Number(value) : 1
		return Number.isSafeInteger(page) ? page : 1
	})
	const pageCount = computed(() => props.pagination ? Math.max(1, Math.ceil(props.pagination.total / props.pagination.pageSize)) : 1)

	function changePage(page: number): void {
		if (!props.pagination || !Number.isInteger(page) || page < 1 || page > pageCount.value || page === currentPage.value) return
		const key = props.pagination.queryKey ?? 'page'
		const query = { ...route.query }
		if (page === 1) delete query[key]
		else query[key] = String(page)
		void router.push({ query })
	}
	const storage = useGridTableStorage(props.name)
	const columnOrder = storage.columnOrder
	const sorting = computed<SortingState>({
		get: () => props.sortingValue ?? storage.sorting.value,
		set: value => {
			if (props.sortingValue !== undefined) emit('sort', value)
			else storage.sorting.value = value
		},
	})
	const columnVisibility = storage.columnVisibility
	const columnReorder = useColumnReorder()
	const tableApi = computed(() => table.value?.tableApi)
	let isRestored = false

	const resolvedColumns = computed(() => {
		const dataColumns = props.columns.map((column) => {
			const { isSortable, isDraggable, label, ...definition } = column
			const canSort = isSortable !== false
			const canDrag = props.isDraggableColumn && isDraggable !== false

			if (typeof column.header === 'function') return { ...definition, enableSorting: canSort } as TableColumn<TData>
			if (!canSort && !canDrag) return { ...definition, header: label, enableSorting: false } as TableColumn<TData>

			const title = label
			return {
				...definition,
				enableSorting: canSort,
				header: ({ column: tableColumn }: HeaderContext<TData, unknown>) => h(resolveComponent('UButton'), {
					label: title,
					color: 'neutral',
					variant: 'ghost',
					class: '-mx-2.5',
					icon: canSort
						? tableColumn.getIsSorted() === 'asc'
							? 'i-lucide-arrow-up-narrow-wide'
							: tableColumn.getIsSorted() === 'desc'
								? 'i-lucide-arrow-down-wide-narrow'
								: 'i-lucide-arrow-up-down'
						: undefined,
					trailingIcon: canDrag ? 'i-lucide-grip-vertical' : undefined,
					'onClick': canSort ? () => tableColumn.toggleSorting(tableColumn.getIsSorted() === 'asc') : undefined,
					'aria-label': canSort ? `Сортировать по столбцу ${title}` : undefined,
				}),
			} as TableColumn<TData>
		})

		const selectionColumn: TableColumn<TData> = {
			id: 'select',
			enableHiding: false,
			enableSorting: false,
			header: ({ table: currentTable }) => h(resolveComponent('UCheckbox'), {
				modelValue: currentTable.getIsSomePageRowsSelected() ? 'indeterminate' : currentTable.getIsAllPageRowsSelected(),
				'onUpdate:modelValue': (value: boolean | 'indeterminate') => currentTable.toggleAllPageRowsSelected(!!value),
				'aria-label': 'Выбрать все строки',
			}),
			cell: ({ row }) => h(resolveComponent('UCheckbox'), {
				modelValue: row.getIsSelected(),
				'onUpdate:modelValue': (value: boolean | 'indeterminate') => row.toggleSelected(!!value),
				'aria-label': 'Выбрать строку',
			}),
		}

		const actionsColumn: TableColumn<TData> = {
			id: 'actions',
			enableHiding: false,
			enableSorting: false,
			header: ({ table: currentTable }) => h(resolveComponent('UDropdownMenu'), {
				content: { align: 'start' },
				arrow: true,
				items: props.columns.flatMap((column) => {
					const id = columnId(column)
					const tableColumn = id ? currentTable.getColumn(id) : undefined
					if (!id || !tableColumn?.getCanHide()) return []
					return [{
						label: column.label,
						value: id,
						type: 'checkbox',
						checked: tableColumn.getIsVisible(),
						onSelect: (event: Event) => event.preventDefault(),
						onUpdateChecked: (visible: boolean) => tableColumn.toggleVisibility(visible),
					}]
				}),
				ui: { item: 'cursor-pointer' },
				'aria-label': 'Настроить видимость столбцов',
			}, () => h(resolveComponent('UButton'), {
				icon: 'i-lucide-settings',
				color: 'neutral',
				variant: 'ghost',
				'aria-label': 'Настроить столбцы',
			})),
			cell: ({ row }) => h(resolveComponent('UDropdownMenu'), {
				content: { align: 'start' },
				arrow: true,
				items: (props.rowActions?.(row) ?? []).map((item) => {
					const onSelect = item.onSelect
					if (typeof onSelect !== 'function') return item
					return {
						...item,
						onSelect: () => {
							// Дайте Reka закрыть dropdown и восстановить фокус до открытия drawer/modal.
							setTimeout(() => (onSelect as () => void)(), 0)
						},
					}
				}),
				ui: { item: 'cursor-pointer' },
				'aria-label': 'Действия со строкой',
			}, () => h(resolveComponent('UButton'), {
				icon: 'i-lucide-ellipsis-vertical',
				color: 'neutral',
				variant: 'ghost',
				'aria-label': 'Открыть действия со строкой',
			})),
		}

		return [...(props.withSelection ? [selectionColumn] : []), ...(props.withRowActions ? [actionsColumn] : []), ...dataColumns]
	})

	async function initSortableHeaders(): Promise<void> {
		columnReorder.destroy()
		await nextTick()

		const api = tableApi.value
		const headerRow = table.value?.tableRef?.querySelector('thead tr')
		if (!api || !(headerRow instanceof HTMLTableRowElement)) return

		columnReorder.init(headerRow, {
			columnOrder,
			visibleColumnIds: api.getVisibleLeafColumns().map(column => column.id),
			isDraggable: id => id !== 'select'
				&& id !== 'actions'
				&& props.isDraggableColumn
				&& props.columns.find((item: GridTableColumn<TData>) => columnId(item) === id)?.isDraggable !== false,
			onReorder: order => { columnOrder.value = order },
		})
	}

	function columnId(column: GridTableColumn<TData>): string | undefined {
		if (typeof column.id === 'string') return column.id
		return 'accessorKey' in column && typeof column.accessorKey === 'string' ? column.accessorKey : undefined
	}

	onMounted(async () => {
		await nextTick()
		const ids = tableApi.value?.getAllLeafColumns().map(column => column.id) ?? []
		await storage.restore(ids)
		isRestored = true
		await initSortableHeaders()
	})

	onBeforeUnmount(() => columnReorder.destroy())

	watch(storage.columnOrder, () => {
		if (isRestored) void initSortableHeaders()
	}, { deep: true })

	watch(() => props.columns, async () => {
		if (!isRestored) return
		const ids = tableApi.value?.getAllLeafColumns().map(column => column.id) ?? []
		await storage.restore(ids)
		await initSortableHeaders()
	}, { deep: true })
</script>

<template>
	<div class="grid-table">
		<GridTableFilter
			v-if="filters?.length || searchTitle || $slots.actions"
			:fields="filters ?? []"
			:model-value="filterValue"
			:search-title="searchTitle"
			:options-loader="optionsLoader"
			@apply="(value) => emit('filter', value)"
		>
			<template #actions>
				<slot name="actions" />
			</template>
		</GridTableFilter>
		<div class="grid-table__container">
			<UTable
				ref="table"
				:data="data"
				:columns="resolvedColumns"
				v-model:column-order="columnOrder"
				v-model:column-visibility="columnVisibility"
				v-model:sorting="sorting"
				:sorting-options="sortingValue !== undefined ? { manualSorting: true } : undefined"
				:loading="loading"
				:empty="empty"
				:ui="{ th: 'px-3.5 py-3', td: cellClass ?? 'px-3.5 py-3' }"
				:meta="rowStyle ? { style: { tr: rowStyle } } : undefined"
				class="grid-table__table"
			>
				<template v-for="(_, slotName) in $slots" :key="slotName" #[slotName]="scope">
					<slot :name="slotName" v-bind="scope" />
				</template>
			</UTable>
		</div>
		<footer v-if="pagination" class="grid-table__pagination">
			<span>Всего: {{ pagination.total }}</span>
			<UPagination :page="currentPage" :total="pagination.total" :items-per-page="pagination.pageSize"
				:show-edges="true" :sibling-count="1" size="sm" @update:page="changePage" />
		</footer>
	</div>
</template>

<style scoped lang="scss">
	.grid-table {
		display: grid;
		gap: 10px;
	}

	.grid-table__container {
		overflow: auto;
		border: 1px solid var(--cx-border);
		border-radius: var(--cx-radius-md);
		background: var(--cx-surface-raised);
	}

	.grid-table__table {
		min-width: 680px;
	}

	.grid-table__pagination {
		display: flex;
		align-items: center;
		justify-content: space-between;
		gap: 12px;
		color: var(--cx-text-2);
		font-size: 12px;
	}

	@media (max-width: 700px) {
		.grid-table__pagination { align-items: flex-start; flex-direction: column; }
	}

	:deep(thead th) {
		border-bottom: 1px solid var(--cx-border);
		background: var(--cx-surface);
		color: var(--cx-text-2);
		font-size: 12px;
		font-weight: 600;
		white-space: nowrap;
	}

	:deep(tbody td) {
		border-bottom: 1px solid var(--cx-border);
		font-size: 13px;
		line-height: 1.35;
		vertical-align: middle;
	}

	:deep(tbody tr:last-child td) {
		border-bottom: 0;
	}

	:deep(tbody tr:hover td) {
		background-color: color-mix(in srgb, var(--cx-green-ink) 3%, transparent);
	}

	:deep(thead tr[data-slot='separator']) {
		display: none;
	}

	:deep(thead th.grid-table-draggable) {
		padding-right: 1.75rem;
		cursor: grab;
	}

	:deep(thead th.grid-table-dragging) {
		opacity: .5;
		cursor: grabbing;
	}

	:deep(thead th.grid-table-drop-before) {
		border-left: 2px solid var(--cx-green-ink);
	}

	:deep(thead th.grid-table-drop-after) {
		border-right: 2px solid var(--cx-green-ink);
	}
</style>
