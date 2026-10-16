import { ref, watch } from 'vue'
import type { SortingState } from '@tanstack/vue-table'
import localforage from 'localforage'

export function useGridTableStorage(name: string) {
	const columnOrder = ref<string[]>([])
	const sorting = ref<SortingState>([])
	const columnVisibility = ref<Record<string, boolean>>({})
	const ready = ref(false)
	const key = (state: 'column-order' | 'sorting' | 'column-visibility') => `grid-table:${name}:${state}`

	async function restore(defaultOrder: string[]): Promise<void> {
		try {
			const [savedOrder, savedSorting, savedVisibility] = await Promise.all([
				localforage.getItem<string[]>(key('column-order')),
				localforage.getItem<SortingState>(key('sorting')),
				localforage.getItem<Record<string, boolean>>(key('column-visibility')),
			])
			const validIds = new Set(defaultOrder)
			const restoredOrder = (savedOrder ?? []).filter((id, index, ids) => validIds.has(id) && ids.indexOf(id) === index)

			columnOrder.value = [...restoredOrder, ...defaultOrder.filter(id => !restoredOrder.includes(id))]
			sorting.value = (savedSorting ?? []).filter(item => validIds.has(item.id))
			columnVisibility.value = Object.fromEntries(Object.entries(savedVisibility ?? {}).filter(([id]) => validIds.has(id)))
		} catch {
			columnOrder.value = defaultOrder
			sorting.value = []
			columnVisibility.value = {}
		}

		ready.value = true
	}

	watch([columnOrder, sorting, columnVisibility], ([order, sort, visibility]) => {
		if (!ready.value) return

		void Promise.all([
			localforage.setItem(key('column-order'), [...order]),
			localforage.setItem(key('sorting'), [...sort]),
			localforage.setItem(key('column-visibility'), { ...visibility }),
		]).catch(() => undefined)
	}, { deep: true })

	return { columnOrder, sorting, columnVisibility, restore }
}
