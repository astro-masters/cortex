import axios, { AxiosError, AxiosHeaders, type AxiosInstance, type AxiosResponseHeaders, type RawAxiosResponseHeaders } from 'axios'
import { AppApiError, createEmptyValidationErrorData, type ValidationErrorData } from '../core'
import type { HttpHeaders, HttpProvider, HttpRequestConfig, HttpResponse } from '../core'

export class AxiosHttpProvider implements HttpProvider {
	private readonly client: AxiosInstance

	public constructor(client: AxiosInstance) {
		this.client = client
	}

	public async request<TResponse, TBody = unknown>(config: HttpRequestConfig<TBody>): Promise<HttpResponse<TResponse>> {
		const response = await this.client.request<TResponse>({
			baseURL: config.baseURL,
			url: config.url,
			method: config.method,
			data: config.data,
			params: config.params,
			headers: config.headers,
			signal: config.signal,
			timeout: config.timeoutMs,
			withCredentials: config.withCredentials,
		})

		return {
			data: response.data,
			status: response.status,
			headers: normalizeAxiosHeaders(response.headers),
			raw: response,
		}
	}
}

export function normalizeAxiosError(error: unknown): AppApiError {
	if (axios.isCancel(error)) {
		return new AppApiError({ type: 'cancelled', message: 'Запрос отменён', raw: error })
	}

	if (!axios.isAxiosError(error)) {
		return new AppApiError({
			type: 'unknown',
			message: 'Произошла неизвестная ошибка при выполнении запроса',
			raw: error,
		})
	}

	if (error.code === AxiosError.ECONNABORTED) {
		return new AppApiError({
			type: 'timeout',
			message: 'Превышено время ожидания ответа от сервера',
			raw: error,
		})
	}

	if (!error.response) {
		return new AppApiError({
			type: 'network',
			message: 'Не удалось выполнить запрос. Проверьте подключение к сети',
			raw: error,
		})
	}

	const status = error.response.status
	const payload = error.response.data
	const message = resolveErrorMessage(error, payload)

	if (status === 422) {
		return new AppApiError({
			type: 'validation',
			message,
			status,
			validation: extractValidationErrorData(payload),
			raw: error,
		})
	}

	if (status === 401) {
		return new AppApiError({
			type: 'unauthorized',
			message,
			status,
			raw: error,
		})
	}

	if (status === 403) {
		return new AppApiError({
			type: 'forbidden',
			message,
			status,
			raw: error,
		})
	}

	if (status === 404) {
		return new AppApiError({
			type: 'not_found',
			message,
			status,
			raw: error,
		})
	}

	return new AppApiError({
		type: 'unknown',
		message,
		status,
		raw: error,
	})
}

function resolveErrorMessage(error: AxiosError, payload: unknown): string {
	if (typeof payload === 'string' && payload.trim().length > 0) {
		return payload
	}

	if (isRecord(payload)) {
		const detail = payload.detail
		if (typeof detail === 'string' && detail.trim().length > 0) {
			return detail
		}

		const message = payload.message
		if (typeof message === 'string' && message.trim().length > 0) {
			return message
		}
	}

	if (typeof error.message === 'string' && error.message.trim().length > 0) {
		return error.message
	}

	return 'Не удалось выполнить запрос к API'
}

function extractValidationErrorData(payload: unknown): ValidationErrorData {
	const validation = createEmptyValidationErrorData()

	if (!isRecord(payload)) {
		return validation
	}

	if (Array.isArray(payload.violations)) {
		for (const violation of payload.violations) {
			if (!isRecord(violation)) {
				continue
			}

			const propertyPath = typeof violation.propertyPath === 'string' ? violation.propertyPath.trim() : ''
			const message = typeof violation.message === 'string' ? violation.message.trim() : ''

			if (!message) {
				continue
			}

			if (!propertyPath) {
				validation.formErrors.push(message)
				continue
			}

			appendFieldError(validation.fieldErrors, propertyPath, message)
		}
	}

	if (isRecord(payload.errors)) {
		for (const [fieldName, value] of Object.entries(payload.errors)) {
			if (Array.isArray(value)) {
				for (const item of value) {
					if (typeof item === 'string' && item.trim().length > 0) {
						appendFieldError(validation.fieldErrors, fieldName, item)
					}
				}
				continue
			}

			if (typeof value === 'string' && value.trim().length > 0) {
				appendFieldError(validation.fieldErrors, fieldName, value)
			}
		}
	}

	if (validation.formErrors.length === 0) {
		const detail = typeof payload.detail === 'string' ? payload.detail.trim() : ''
		if (detail.length > 0) {
			validation.formErrors.push(detail)
		}
	}

	return validation
}

function appendFieldError(fieldErrors: Record<string, string[]>, fieldName: string, message: string): void {
	if (!fieldErrors[fieldName]) {
		fieldErrors[fieldName] = []
	}

	fieldErrors[fieldName].push(message)
}

function normalizeAxiosHeaders(headers: AxiosResponseHeaders | Partial<RawAxiosResponseHeaders> | AxiosHeaders | undefined): HttpHeaders {
	if (!headers) {
		return {}
	}

	if (headers instanceof AxiosHeaders) {
		return normalizeRecord(headers.toJSON())
	}

	return normalizeRecord(headers)
}

function normalizeRecord(headers: Record<string, unknown>): HttpHeaders {
	return Object.entries(headers).reduce<HttpHeaders>((accumulator, [key, value]) => {
		if (Array.isArray(value)) {
			accumulator[key] = value.join(', ')
			return accumulator
		}

		if (typeof value === 'string') {
			accumulator[key] = value
			return accumulator
		}

		if (typeof value === 'number' || typeof value === 'boolean') {
			accumulator[key] = String(value)
		}

		return accumulator
	}, {})
}

function isRecord(value: unknown): value is Record<string, unknown> {
	return typeof value === 'object' && value !== null
}
