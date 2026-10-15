import type { TableColumn } from '@nuxt/ui'

export type GridTableColumn<TData extends object> = TableColumn<TData> & {
	label: string
	isSortable?: boolean
	isDraggable?: boolean
}
