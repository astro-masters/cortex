import type {
	DynamicFormDefinition,
	FormFieldUi,
	FormJsonSchema,
	FormState,
	FormWidget,
	JsonSchemaProperty,
} from './types'

export function getPropertySchema(
	schema: FormJsonSchema,
	fieldName: string,
): JsonSchemaProperty | undefined {
	return schema.properties?.[fieldName]
}

export function getFieldLabel(
	definition: DynamicFormDefinition,
	field: FormFieldUi,
): string {
	return field.label
		?? getPropertySchema(definition.schema, field.name)?.title
		?? field.name
}

export function isRequiredField(
	schema: FormJsonSchema,
	fieldName: string,
): boolean {
	return schema.required?.includes(fieldName) ?? false
}

export function resolveFieldWidget(
	field: FormFieldUi,
	property: JsonSchemaProperty | undefined,
): FormWidget {
	if (field.widget) {
		return field.widget
	}

	if (!property) {
		return 'text'
	}

	const propertyTypes = Array.isArray(property.type)
		? property.type
		: [property.type]

	if (propertyTypes.includes('boolean')) {
		return 'checkbox'
	}

	if (propertyTypes.includes('integer') || propertyTypes.includes('number')) {
		return 'number'
	}

	if (propertyTypes.includes('array')) {
		return 'multiselect'
	}

	if (property.enum) {
		return 'select'
	}

	return property.format === 'textarea' ? 'textarea' : 'text'
}

export function createInitialFormState(
	definition: DynamicFormDefinition,
	modelValue: FormState = {},
): FormState {
	const state: FormState = {}

	for (const field of definition.ui.fields) {
		if (Object.hasOwn(modelValue, field.name)) {
			state[field.name] = cloneFormValue(modelValue[field.name])
			continue
		}

		const defaultValue = getPropertySchema(definition.schema, field.name)?.default

		if (isFormStateValue(defaultValue)) {
			state[field.name] = cloneFormValue(defaultValue)
		}
	}

	return state
}

function isFormStateValue(value: unknown): value is FormState[string] {
	if (
		value === undefined
		|| value === null
		|| typeof value === 'string'
		|| typeof value === 'number'
		|| typeof value === 'boolean'
	) {
		return true
	}

	return Array.isArray(value) && value.every(item => (
		item === null
		|| typeof item === 'string'
		|| typeof item === 'number'
		|| typeof item === 'boolean'
	))
}

function cloneFormValue(value: FormState[string]): FormState[string] {
	return Array.isArray(value) ? [...value] : value
}
