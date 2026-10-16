import { computed, ref, shallowRef } from 'vue'
import type { ComputedRef, Ref, ShallowRef } from 'vue'
import { createUnknownApiError, isAppApiError, type AppApiError, type ValidationErrorData } from '../core'
import { useApiClient } from './injection'

export interface UseApiRequestOptions<TData> {
	resetOnExecute?: boolean
	onSuccess?: (data: TData) => void | Promise<void>
	onError?: (error: AppApiError) => void | Promise<void>
}

export interface UseApiRequestState<TData, TArgs extends unknown[]> {
	isLoading: ComputedRef<boolean>
	data: ShallowRef<TData | null>
	error: Ref<AppApiError | null>
	validation: Ref<ValidationErrorData | null>
	fieldErrors: ComputedRef<Record<string, string[]>>
	formErrors: ComputedRef<string[]>
	execute: (...args: TArgs) => Promise<TData>
	reset: () => void
}

export function useApiRequest<TData, TArgs extends unknown[] = []>(
	executor: (client: ReturnType<typeof useApiClient>, ...args: TArgs) => Promise<TData>,
	options: UseApiRequestOptions<TData> = {},
): UseApiRequestState<TData, TArgs> {
	const client = useApiClient()
	const data = shallowRef<TData | null>(null)
	const error = ref<AppApiError | null>(null)
	const validation = ref<ValidationErrorData | null>(null)
	const isLoading = ref(false)

	async function execute(...args: TArgs): Promise<TData> {
		if (options.resetOnExecute ?? true) {
			reset()
		}

		isLoading.value = true

		try {
			const result = await executor(client, ...args)
			data.value = result
			await options.onSuccess?.(result)
			return result
		} catch (caughtError) {
			const apiError = isAppApiError(caughtError)
				? caughtError
				: createUnknownApiError(caughtError)

			error.value = apiError
			validation.value = apiError.validation ?? null
			await options.onError?.(apiError)

			throw apiError
		} finally {
			isLoading.value = false
		}
	}

	function reset(): void {
		data.value = null
		error.value = null
		validation.value = null
	}

	return {
		isLoading: computed(() => isLoading.value),
		data,
		error,
		validation,
		fieldErrors: computed(() => validation.value?.fieldErrors ?? {}),
		formErrors: computed(() => validation.value?.formErrors ?? []),
		execute,
		reset,
	}
}
