import type { ValidationErrorData } from '../core'

export type FormFieldErrors = Record<string, string>
export type FormErrorsSetter = (errors: FormFieldErrors) => void

export interface FormApiHelpers {
	applyValidationErrors: (validation: ValidationErrorData | null | undefined) => FormFieldErrors
	clearValidationErrors: () => void
	getFormErrorMessage: (validation: ValidationErrorData | null | undefined) => string
}

export function useFormApi(setErrors: FormErrorsSetter): FormApiHelpers {
	function applyValidationErrors(validation: ValidationErrorData | null | undefined): FormFieldErrors {
		const fieldErrors = mapValidationErrorsToFormErrors(validation)
		setErrors(fieldErrors)
		return fieldErrors
	}

	function clearValidationErrors(): void {
		setErrors({})
	}

	function getFormErrorMessage(validation: ValidationErrorData | null | undefined): string {
		return validation?.formErrors[0] ?? ''
	}

	return {
		applyValidationErrors,
		clearValidationErrors,
		getFormErrorMessage,
	}
}

export function mapValidationErrorsToFormErrors(validation: ValidationErrorData | null | undefined): FormFieldErrors {
	if (!validation) {
		return {}
	}

	return Object.entries(validation.fieldErrors).reduce<FormFieldErrors>((accumulator, [fieldName, messages]) => {
		const message = messages[0]
		if (message) {
			accumulator[fieldName] = message
		}
		return accumulator
	}, {})
}
