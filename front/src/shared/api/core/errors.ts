export interface ValidationErrorData {
	fieldErrors: Record<string, string[]>
	formErrors: string[]
}

export type AppApiErrorType = 'validation' | 'unauthorized' | 'forbidden' | 'not_found' | 'network' | 'timeout' | 'cancelled' | 'unknown'

export interface AppApiErrorOptions {
	type: AppApiErrorType
	message: string
	status?: number
	validation?: ValidationErrorData
	raw?: unknown
}

export class AppApiError extends Error {
	public readonly type: AppApiErrorType
	public readonly status?: number
	public readonly validation?: ValidationErrorData
	public readonly raw?: unknown

	public constructor(options: AppApiErrorOptions) {
		super(options.message)
		this.name = 'AppApiError'
		this.type = options.type
		this.status = options.status
		this.validation = options.validation
		this.raw = options.raw
	}
}

export interface ApiErrorHandler {
	onError?(error: AppApiError): void | Promise<void>
	onValidation?(error: AppApiError): void | Promise<void>
	onUnauthorized?(error: AppApiError): void | Promise<void>
	onForbidden?(error: AppApiError): void | Promise<void>
	onNotFound?(error: AppApiError): void | Promise<void>
	onNetwork?(error: AppApiError): void | Promise<void>
	onTimeout?(error: AppApiError): void | Promise<void>
	onUnknown?(error: AppApiError): void | Promise<void>
}

export function isAppApiError(error: unknown): error is AppApiError {
	return error instanceof AppApiError
}

export function isValidationApiError(error: unknown): error is AppApiError {
	return isAppApiError(error) && error.type === 'validation'
}

export async function dispatchApiError(error: AppApiError, handler?: ApiErrorHandler): Promise<void> {
	if (!handler) {
		return
	}

	switch (error.type) {
		case 'cancelled':
			return
		case 'validation':
			await handler.onValidation?.(error)
			return
		case 'unauthorized':
			await (handler.onUnauthorized ?? handler.onError)?.(error)
			return
		case 'forbidden':
			await (handler.onForbidden ?? handler.onError)?.(error)
			return
		case 'not_found':
			await (handler.onNotFound ?? handler.onError)?.(error)
			return
		case 'network':
			await (handler.onNetwork ?? handler.onError)?.(error)
			return
		case 'timeout':
			await (handler.onTimeout ?? handler.onError)?.(error)
			return
		case 'unknown':
			await (handler.onUnknown ?? handler.onError)?.(error)
			return
	}
}

export function createEmptyValidationErrorData(): ValidationErrorData {
	return {
		fieldErrors: {},
		formErrors: [],
	}
}

export function createUnknownApiError(error: unknown, message = 'Произошла неизвестная ошибка при выполнении запроса'): AppApiError {
	if (isAppApiError(error)) {
		return error
	}

	return new AppApiError({
		type: 'unknown',
		message,
		raw: error,
	})
}
