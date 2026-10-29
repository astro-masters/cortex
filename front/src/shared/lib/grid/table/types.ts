import type { TableColumn } from '@nuxt/ui'
import type { FormFieldUi, FormState, JsonSchemaProperty } from '@/shared/lib/dynamic-form/core'

export type GridTableColumn<TData extends object> = TableColumn<TData> & {
	label: string
	isSortable?: boolean
	isDraggable?: boolean
}

export type GridTableFilterField = FormFieldUi & {
	schema?: JsonSchemaProperty
	dependsOn?: string
}

export type GridTableFilterValue = {
	search: string
	values: FormState
}

export type GridTablePagination = {
	total: number
	pageSize: number
	queryKey?: string
}
