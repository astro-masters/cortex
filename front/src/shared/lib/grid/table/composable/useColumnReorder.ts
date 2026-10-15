import type { Ref } from 'vue'

const DRAGGING_CLASS = 'grid-table-dragging'
const DROP_BEFORE_CLASS = 'grid-table-drop-before'
const DROP_AFTER_CLASS = 'grid-table-drop-after'

interface ColumnReorderOptions {
	columnOrder: Ref<string[]>
	visibleColumnIds: string[]
	onReorder: (order: string[]) => void
	isDraggable?: (columnId: string) => boolean
}

export function useColumnReorder() {
	let cleanup: (() => void) | undefined

	function init(headerRow: HTMLTableRowElement, options: ColumnReorderOptions): void {
		destroy()
		const controller = new AbortController()
		const headers = Array.from(headerRow.querySelectorAll<HTMLTableCellElement>('th'))
		const draggableIds = new Set(options.columnOrder.value.filter(id => options.isDraggable?.(id) ?? true))
		let draggedId: string | undefined

		function clearIndicators(): void {
			for (const header of headers) header.classList.remove(DROP_BEFORE_CLASS, DROP_AFTER_CLASS)
		}

		for (const [index, header] of headers.entries()) {
			const id = options.visibleColumnIds[index]
			if (!id) continue

			header.dataset.columnId = id
			header.draggable = draggableIds.has(id)
			header.classList.toggle('grid-table-draggable', header.draggable)
			header.addEventListener('dragstart', event => {
				if (!header.draggable) {
					event.preventDefault()
					return
				}
				draggedId = id
				event.dataTransfer?.setData('text/plain', id)
				if (event.dataTransfer) event.dataTransfer.effectAllowed = 'move'
				header.classList.add(DRAGGING_CLASS)
			}, { signal: controller.signal })
			header.addEventListener('dragend', () => {
				draggedId = undefined
				header.classList.remove(DRAGGING_CLASS)
				clearIndicators()
			}, { signal: controller.signal })
		}

		headerRow.addEventListener('dragover', event => {
			const target = (event.target as HTMLElement | null)?.closest<HTMLTableCellElement>('th')
			const targetId = target?.dataset.columnId
			if (!target || !draggedId || !targetId || targetId === draggedId || !draggableIds.has(targetId)) {
				clearIndicators()
				return
			}

			event.preventDefault()
			if (event.dataTransfer) event.dataTransfer.dropEffect = 'move'
			clearIndicators()
			const side = event.clientX < target.getBoundingClientRect().left + target.offsetWidth / 2 ? 'before' : 'after'
			target.classList.add(side === 'before' ? DROP_BEFORE_CLASS : DROP_AFTER_CLASS)
		}, { signal: controller.signal })

		headerRow.addEventListener('drop', event => {
			event.preventDefault()
			clearIndicators()
			const target = (event.target as HTMLElement | null)?.closest<HTMLTableCellElement>('th')
			const targetId = target?.dataset.columnId
			if (!draggedId || !target || !targetId || draggedId === targetId) return

			const nextOrder = [...options.columnOrder.value]
			const from = nextOrder.indexOf(draggedId)
			const to = nextOrder.indexOf(targetId)
			if (from < 0 || to < 0) return

			nextOrder.splice(from, 1)
			const targetRect = target.getBoundingClientRect()
			const after = event.clientX >= targetRect.left + targetRect.width / 2
			const shiftedTargetIndex = nextOrder.indexOf(targetId)
			const insertion = Math.max(0, Math.min(nextOrder.length, shiftedTargetIndex + (after ? 1 : 0)))
			nextOrder.splice(insertion, 0, draggedId)
			options.onReorder(nextOrder)
		}, { signal: controller.signal })

		cleanup = () => {
			controller.abort()
			for (const header of headers) {
				header.draggable = false
				delete header.dataset.columnId
				header.classList.remove('grid-table-draggable', DRAGGING_CLASS, DROP_BEFORE_CLASS, DROP_AFTER_CLASS)
			}
		}
	}

	function destroy(): void {
		cleanup?.()
		cleanup = undefined
	}

	return { init, destroy }
}
