import { AppApiError, type ApiErrorHandler, createUnknownApiError, dispatchApiError, isAppApiError } from './errors'
import type { HttpMethod, HttpProvider, HttpQueryParams, HttpRequestConfig } from './types'

export interface ApiRequestConfig<TBody = unknown> extends HttpRequestConfig<TBody> {
	skipErrorHandler?: boolean
	handleValidationError?: boolean
}

export interface ApiClientOptions {
	provider: HttpProvider
	errorHandler?: ApiErrorHandler
	normalizeError?: (error: unknown) => AppApiError
}

export class ApiClient {
	private readonly provider: HttpProvider
	private errorHandler?: ApiErrorHandler
	private readonly normalizeError: (error: unknown) => AppApiError

	public constructor(options: ApiClientOptions) {
		this.provider = options.provider
		this.errorHandler = options.errorHandler
		this.normalizeError = options.normalizeError ?? createUnknownApiError
	}

	public setErrorHandler(errorHandler?: ApiErrorHandler): void {
		this.errorHandler = errorHandler
	}

	public async request<TResponse, TBody = unknown>(config: ApiRequestConfig<TBody>): Promise<TResponse> {
		try {
			const response = await this.provider.request<TResponse, TBody>(config)

			return response.data
		} catch (error) {
			const normalizedError = this.normalize(error)
			const shouldHandleValidationError = config.handleValidationError ?? false
			const shouldDispatchError = !config.skipErrorHandler && (normalizedError.type !== 'validation' || shouldHandleValidationError)

			if (shouldDispatchError) {
				await dispatchApiError(normalizedError, this.errorHandler)
			}

			throw normalizedError
		}
	}

	public get<TResponse>(url: string, config?: Omit<ApiRequestConfig<never>, 'url' | 'method' | 'data'>): Promise<TResponse> {
		return this.request<TResponse>({
			...config,
			url,
			method: 'GET',
		})
	}

	public delete<TResponse>(url: string, config?: Omit<ApiRequestConfig<never>, 'url' | 'method' | 'data'>): Promise<TResponse> {
		return this.request<TResponse>({
			...config,
			url,
			method: 'DELETE',
		})
	}

	public post<TResponse, TBody = unknown>(url: string, data?: TBody, config?: Omit<ApiRequestConfig<TBody>, 'url' | 'method' | 'data'>): Promise<TResponse> {
		return this.sendWithBody<TResponse, TBody>('POST', url, data, config)
	}

	public put<TResponse, TBody = unknown>(url: string, data?: TBody, config?: Omit<ApiRequestConfig<TBody>, 'url' | 'method' | 'data'>): Promise<TResponse> {
		return this.sendWithBody<TResponse, TBody>('PUT', url, data, config)
	}

	public patch<TResponse, TBody = unknown>(url: string, data?: TBody, config?: Omit<ApiRequestConfig<TBody>, 'url' | 'method' | 'data'>): Promise<TResponse> {
		return this.sendWithBody<TResponse, TBody>('PATCH', url, data, config)
	}

	private async sendWithBody<TResponse, TBody = unknown>(
		method: HttpMethod,
		url: string,
		data?: TBody,
		config?: Omit<ApiRequestConfig<TBody>, 'url' | 'method' | 'data'>,
	): Promise<TResponse> {
		return this.request<TResponse, TBody>({
			...config,
			url,
			method,
			data,
		})
	}

	private normalize(error: unknown): AppApiError {
		if (isAppApiError(error)) {
			return error
		}

		const normalizedError = this.normalizeError(error)

		return normalizedError instanceof AppApiError ? normalizedError : createUnknownApiError(normalizedError)
	}
}

export function createApiClient(options: ApiClientOptions): ApiClient {
	return new ApiClient(options)
}

export type { HttpQueryParams }
