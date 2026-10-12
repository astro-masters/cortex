import Ajv2020, { type ErrorObject, type ValidateFunction } from 'ajv/dist/2020'
import addFormats from 'ajv-formats'
import type {
	DynamicFormError,
	FormFieldUi,
	FormJsonSchema,
	FormState,
	FormValidationMessages,
} from './types'

export type DynamicFormValidator = (state: FormState) => DynamicFormError[]

export function createDynamicFormValidator(
	schema: FormJsonSchema,
	fields: FormFieldUi[] = [],
): DynamicFormValidator {
	const ajv = new Ajv2020({
		allErrors: true,
		strict: false,
	})

	addFormats(ajv)

	const validate = ajv.compile(schema)
	const messagesByField = new Map(
		fields.map(field => [field.name, field.validationMessages]),
	)

	return (state: FormState): DynamicFormError[] => {
		if (validate(state)) {
			return []
		}

		return (validate.errors ?? []).map(error => {
			const name = getErrorFieldName(error)

			return {
				name,
				message: getValidationMessage(error, messagesByField.get(name)),
				keyword: error.keyword,
			}
		})
	}
}

export function mapServerFormErrors(
	errors: Record<string, string | string[]>,
): DynamicFormError[] {
	return Object.entries(errors).flatMap(([name, messages]) => {
		if (!messages) {
			return []
		}

		const message = Array.isArray(messages) ? messages[0] : messages

		return message ? [{ name, message, keyword: 'server' }] : []
	})
}

function getErrorFieldName(error: ErrorObject): string {
	if (error.keyword === 'required') {
		return String(error.params.missingProperty)
	}

	return jsonPointerToFieldName(error.instancePath)
}

function jsonPointerToFieldName(pointer: string): string {
	return pointer
		.replace(/^\//, '')
		.split('/')
		.filter(Boolean)
		.map(part => part.replaceAll('~1', '/').replaceAll('~0', '~'))
		.join('.')
}

function getValidationMessage(
	error: ErrorObject,
	messages?: FormValidationMessages,
): string {
	const customMessage = messages?.[error.keyword as keyof FormValidationMessages]

	if (customMessage) {
		return customMessage
	}

	switch (error.keyword) {
		case 'required':
			return 'Поле обязательно для заполнения'
		case 'minLength':
			return `Минимальная длина: ${String(error.params.limit)}`
		case 'maxLength':
			return `Максимальная длина: ${String(error.params.limit)}`
		case 'minimum':
			return `Минимальное значение: ${String(error.params.limit)}`
		case 'maximum':
			return `Максимальное значение: ${String(error.params.limit)}`
		case 'pattern':
			return 'Значение имеет неверный формат'
		case 'format':
			return 'Значение имеет неверный формат'
		case 'type':
			return 'Значение имеет неверный тип'
		default:
			return 'Значение поля некорректно'
	}
}

export type { ValidateFunction }
