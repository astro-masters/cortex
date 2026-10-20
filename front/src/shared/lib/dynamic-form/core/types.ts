export type FormScalar = string | number | boolean | null

export type FormValue = FormScalar | FormScalar[]

export type FormState = Record<string, FormValue | undefined>

export type BuiltInFormWidget =
	| 'text'
	| 'textarea'
	| 'number'
	| 'checkbox'
	| 'select'
	| 'multiselect'
	| 'autosuggest'
	| 'datetime'

export type FormWidget = BuiltInFormWidget | (string & {})

export interface FormOptionItem {
	id?: string | number | null
	title?: string | null
	code?: string | null
	[key: string]: unknown
}

export interface NormalizedFormOption extends FormOptionItem {
	id: string | number
	label: string
}

export interface FormDatasource {
	url: string
	queryParam?: string
	idKey?: string
	labelKey?: string
	minChars?: number
	debounceMs?: number
	responsePath?: string
}

export interface FormValidationMessages {
	required?: string
	minLength?: string
	maxLength?: string
	minimum?: string
	maximum?: string
	pattern?: string
	format?: string
	type?: string
}

export interface FormFieldUi {
	name: string
	widget?: FormWidget
	label?: string
	placeholder?: string
	help?: string
	disabled?: boolean
	items?: FormOptionItem[]
	initialItems?: FormOptionItem[]
	datasource?: FormDatasource
	validationMessages?: FormValidationMessages
	rendererOptions?: Record<string, unknown>
}

export interface JsonSchemaProperty {
	type?: string | string[]
	title?: string
	description?: string
	default?: unknown
	enum?: unknown[]
	format?: string
	items?: JsonSchemaProperty
	[key: string]: unknown
}

export interface FormJsonSchema {
	$schema?: string
	type?: string | string[]
	title?: string
	required?: string[]
	properties?: Record<string, JsonSchemaProperty>
	additionalProperties?: boolean | JsonSchemaProperty
	[key: string]: unknown
}

export interface DynamicFormDefinition {
	version: 1
	schema: FormJsonSchema
	ui: {
		fields: FormFieldUi[]
	}
}

export type DynamicFormMode = 'create' | 'edit'

export interface DynamicFormSubmit {
	method: 'POST' | 'PUT' | 'PATCH'
	url: string
}

export interface DynamicFormResponse {
	code: string
	mode: DynamicFormMode
	definition: DynamicFormDefinition
	submit: DynamicFormSubmit
	data: FormState
}

export interface DynamicFormError {
	name: string
	message: string
	keyword?: string
}

export interface DynamicFormSubmitPayload {
	data: FormState
	dirtyFields: string[]
}

export interface FormOptionsRequest {
	field: FormFieldUi
	datasource: FormDatasource
	query: string
	signal: AbortSignal
}

export type FormOptionsLoader = (request: FormOptionsRequest) => Promise<FormOptionItem[]>
