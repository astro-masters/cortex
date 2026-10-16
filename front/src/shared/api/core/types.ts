export type HttpMethod = 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE' | 'HEAD' | 'OPTIONS'

export type HttpHeaders = Record<string, string>

export type HttpQueryParamPrimitive = string | number | boolean | null | undefined

export type HttpQueryParamValue =
	| HttpQueryParamPrimitive
	| HttpQueryParamValue[]
	| { [key: string]: HttpQueryParamValue }

export type HttpQueryParams = Record<string, HttpQueryParamValue>

export interface HttpRequestConfig<TBody = unknown> {
	url: string
	method: HttpMethod
	baseURL?: string
	data?: TBody
	params?: HttpQueryParams
	headers?: HttpHeaders
	signal?: AbortSignal
	timeoutMs?: number
	withCredentials?: boolean
}

export interface HttpResponse<TData = unknown> {
	data: TData
	status: number
	headers: HttpHeaders
	raw?: unknown
}

export interface HttpProvider {
	request<TResponse, TBody = unknown>(config: HttpRequestConfig<TBody>): Promise<HttpResponse<TResponse>>
}
