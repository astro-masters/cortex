import type { Component } from 'vue'
import type {
	FormFieldUi,
	FormJsonSchema,
	FormOptionsLoader,
	FormValue,
	JsonSchemaProperty,
} from '../core'

export interface FormFieldRendererProps {
	field: FormFieldUi
	propertySchema?: JsonSchemaProperty
	modelValue?: FormValue
	disabled?: boolean
	optionsLoader?: FormOptionsLoader
	rootSchema: FormJsonSchema
}

export interface FormFieldRendererEmits {
	'update:modelValue': [value: FormValue | undefined]
}

export type FormRendererRegistry = Readonly<Record<string, Component>>
