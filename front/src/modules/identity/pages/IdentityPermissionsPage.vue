<script setup lang="ts">
	import { computed, onBeforeUnmount, onMounted, ref, shallowRef, watch } from 'vue'
	import { useRoute, useRouter } from 'vue-router'
	import { isAppApiError, useApiClient } from '@/shared/api'
	import { GridTable, type GridTableColumn, type GridTableFilterField, type GridTableFilterValue } from '@/shared/lib/grid/table'
	import type { FormOptionsLoader } from '@/shared/lib/dynamic-form/core'
	import type { IdentityPermission } from '../api'
	import { loadPermissions } from '../api'
	import IdentityPageShell from './IdentityPageShell.vue'

	type LoadState = 'idle' | 'loading' | 'ready' | 'error'

	const client = useApiClient()
	const route = useRoute()
	const router = useRouter()
	const state = ref<LoadState>('idle')
	const error = ref('')
	const permissions = ref<IdentityPermission[]>([])
	const availablePermissions = ref<IdentityPermission[]>([])
	const appliedFilter = shallowRef<GridTableFilterValue>({ search: '', values: {} })
	let currentRequest: AbortController | null = null
	let requestSequence = 0
	const columns: GridTableColumn<IdentityPermission>[] = [
		{ accessorKey: 'module', label: 'Модуль', isSortable: true },
		{ accessorKey: 'name', label: 'Право', isSortable: true },
		{ accessorKey: 'code', label: 'Код', isSortable: true },
	]
	const filterFields = computed<GridTableFilterField[]>(() => {
		const modules = [...new Set(availablePermissions.value.map(permission => permission.module))].sort()
		return [
			{
				name: 'module',
				widget: 'select',
				label: 'Модуль',
				placeholder: 'Все модули',
				items: modules.map(module => ({ id: module, title: module })),
			},
			{
				name: 'code',
				widget: 'autosuggest',
				label: 'Код',
				placeholder: 'Начните вводить код',
				datasource: { url: '/permissions', queryParam: 'codeQuery', minChars: 1 },
				initialItems: availablePermissions.value.map(permission => ({ id: permission.code, title: permission.code })),
			},
		]
	})
	const optionsLoader: FormOptionsLoader = async ({ query, signal }) => (
		await loadPermissions(client, { codeQuery: query }, signal)
	).map(permission => ({ id: permission.code, title: permission.code }))

	onMounted(() => {
		appliedFilter.value = filterFromQuery(route.query)
		void loadPage(true)
	})
	onBeforeUnmount(() => currentRequest?.abort())
	watch(() => route.query, (query) => {
		appliedFilter.value = filterFromQuery(query)
		state.value = 'idle'
		void loadPage(true)
	}, { deep: true })

	async function loadPage(force = false): Promise<void> {
		if (!force && state.value !== 'idle') return
		currentRequest?.abort()
		const controller = new AbortController()
		currentRequest = controller
		const sequence = ++requestSequence
		state.value = 'loading'
		error.value = ''
		try {
			const values = appliedFilter.value.values
			const module = typeof values.module === 'string' ? values.module : undefined
			const code = typeof values.code === 'string' ? values.code : undefined
			const query = appliedFilter.value.search
			const requestFilters = {
				...(module ? { module } : {}),
				...(code ? { code } : {}),
				...(query ? { query } : {}),
			}
			const needsAllPermissions = (module || code || query) && !availablePermissions.value.length
			const [result, allPermissions] = await Promise.all([
				loadPermissions(client, requestFilters, controller.signal),
				needsAllPermissions ? loadPermissions(client, {}, controller.signal) : Promise.resolve(null),
			])
			if (sequence !== requestSequence) return
			permissions.value = result
			if (allPermissions) availablePermissions.value = allPermissions
			else if (!module && !code && !query) availablePermissions.value = result
			state.value = 'ready'
		} catch (cause) {
			if (controller.signal.aborted || sequence !== requestSequence) return
			state.value = 'error'
			error.value = apiErrorMessage(cause)
		} finally {
			if (sequence === requestSequence) currentRequest = null
		}
	}

	function applyFilter(value: GridTableFilterValue): void {
		const query = { ...route.query }
		delete query.module
		delete query.code
		delete query.search
		const module = value.values.module
		const code = value.values.code
		if (typeof module === 'string' && module) query.module = module
		if (typeof code === 'string' && code) query.code = code
		if (value.search) query.search = value.search
		void router.replace({ query })
	}

	function filterFromQuery(query: Record<string, unknown>): GridTableFilterValue {
		const values: GridTableFilterValue['values'] = {}
		if (typeof query.module === 'string' && query.module) values.module = query.module
		if (typeof query.code === 'string' && query.code) values.code = query.code
		return {
			search: typeof query.search === 'string' ? query.search : '',
			values,
		}
	}

	function apiErrorMessage(cause: unknown): string {
		if (isAppApiError(cause) && cause.type === 'forbidden') return 'У вашей учётной записи нет доступа к этому списку.'
		if (isAppApiError(cause) && cause.type === 'unauthorized') return 'Сеанс завершён. Войдите в систему и повторите попытку.'
		if (cause instanceof Error) return cause.message
		return 'Не удалось загрузить права.'
	}

	function rowActions(row: { original: IdentityPermission }): Record<string, unknown>[] {
		return [{ label: 'Копировать код права', icon: 'i-lucide-copy', onSelect: () => void navigator.clipboard.writeText(row.original.code) }]
	}
</script>

<template>
	<IdentityPageShell title="Права доступа" description="Зарегистрированные права и их принадлежность к модулям." :state="state" :error="error" @refresh="void loadPage(true)">
		<GridTable
			name="identity-permissions"
			:data="permissions"
			:columns="columns"
			:row-actions="rowActions"
			:filters="filterFields"
			:filter-value="appliedFilter"
			search-title="правам доступа"
			:options-loader="optionsLoader"
			empty="Права не найдены."
			@filter="applyFilter"
		/>
	</IdentityPageShell>
</template>
