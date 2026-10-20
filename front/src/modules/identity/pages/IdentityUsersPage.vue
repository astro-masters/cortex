<script setup lang="ts">
	import { computed, onMounted, ref, shallowRef, watch } from 'vue'
	import { useRoute, useRouter } from 'vue-router'
	import { isAppApiError, useApiClient } from '@/shared/api'
	import { GridTable, type GridTableColumn, type GridTableFilterField, type GridTableFilterValue } from '@/shared/lib/grid/table'
	import DynamicForm from '@/shared/ui/DynamicForm.vue'
	import type { DynamicFormDefinition, FormState } from '@/shared/lib/dynamic-form/core'
	import type { IdentityRole, IdentityUser } from '../api'
	import { createUser, loadRoles, loadUsers, PAGE_SIZE } from '../api'
	import IdentityPageShell from './IdentityPageShell.vue'

	type LoadState = 'idle' | 'loading' | 'ready' | 'error'
	type UserRow = IdentityUser & { roleLabels: string; statusLabel: string }

	const client = useApiClient()
	const route = useRoute()
	const router = useRouter()
	const state = ref<LoadState>('idle')
	const error = ref('')
	const users = ref<IdentityUser[]>([])
	const total = ref(0)
	const roles = shallowRef<IdentityRole[]>([])
	const rolesLoaded = ref(false)
	const rolesLoading = ref(false)
	const filterValue = shallowRef<GridTableFilterValue>({ search: '', values: {} })
	const page = ref(1)
	let requestSequence = 0
	const drawerOpen = ref(false)
	const saving = ref(false)
	const saveError = ref('')
	const formState = shallowRef<FormState>({})

	const rows = computed<UserRow[]>(() => users.value.map(user => ({
		...user,
		roleLabels: user.roles.join(', ') || '—',
		statusLabel: user.status === 'active' ? 'Активен' : 'Заблокирован',
	})))
	const filterFields = computed<GridTableFilterField[]>(() => [
		{
			name: 'role', widget: 'select', label: 'Роль', placeholder: 'Все роли',
			items: roles.value.map(role => ({ id: role.code, title: role.name })),
		},
		{
			name: 'status', widget: 'select', label: 'Статус', placeholder: 'Любой статус',
			items: [
				{ id: 'active', title: 'Активен' },
				{ id: 'blocked', title: 'Заблокирован' },
			],
		},
	])
	const columns: GridTableColumn<UserRow>[] = [
		{ accessorKey: 'fio', label: 'Пользователь', isSortable: true },
		{ accessorKey: 'email', label: 'Email', isSortable: true },
		{ accessorKey: 'phone', label: 'Телефон', isSortable: true },
		{ accessorKey: 'workPosition', label: 'Должность', isSortable: true },
		{ accessorKey: 'roleLabels', label: 'Роли', isSortable: true },
		{ accessorKey: 'statusLabel', label: 'Статус', isSortable: true },
	]
	const formDefinition = computed<DynamicFormDefinition>(() => ({
		version: 1,
		schema: {
			type: 'object',
			required: ['fio', 'email', 'phone', 'workPosition', 'roles', 'password'],
			properties: {
				fio: { type: 'string', minLength: 1, maxLength: 255 },
				email: { type: 'string', minLength: 1, maxLength: 254, format: 'email' },
				phone: { type: 'string', minLength: 1, maxLength: 32 },
				workPosition: { type: 'string', minLength: 1, maxLength: 255 },
				roles: { type: 'array', minItems: 1, items: { type: 'string' } },
				password: { type: 'string', minLength: 12 },
			},
		},
		ui: {
			fields: [
				{ name: 'fio', widget: 'text', label: 'ФИО', placeholder: 'Введите ФИО' },
				{ name: 'email', widget: 'text', label: 'Email', placeholder: 'name@example.com', rendererOptions: { type: 'email' } },
				{ name: 'phone', widget: 'text', label: 'Телефон', placeholder: '+7 900 000-00-00', rendererOptions: { type: 'tel' } },
				{ name: 'workPosition', widget: 'text', label: 'Должность', placeholder: 'Введите должность' },
				{
					name: 'roles', widget: 'multiselect', label: 'Роли', placeholder: 'Выберите роли',
					help: 'Можно выбрать несколько ролей.',
					items: roles.value.map(role => ({ id: role.code, name: role.name })),
					rendererOptions: { optionLabelKey: 'name', maxVisibleItems: 2 },
				},
				{
					name: 'password', widget: 'text', label: 'Пароль', placeholder: 'Не менее 12 символов',
					help: 'Пароль потребуется пользователю для входа.', rendererOptions: { type: 'password' },
				},
			],
		},
	}))

	onMounted(() => {
		filterValue.value = filterFromQuery(route.query)
		page.value = pageFromQuery(route.query)
		void loadPage()
	})
	watch(() => route.query, (query) => {
		filterValue.value = filterFromQuery(query)
		page.value = pageFromQuery(query)
		state.value = 'idle'
		void loadPage(true)
	}, { deep: true })

	async function loadPage(force = false): Promise<void> {
		if (!force && state.value !== 'idle') return
		const sequence = ++requestSequence
		state.value = 'loading'
		error.value = ''
		try {
			const values = filterValue.value.values
			const userRequest = loadUsers(client, page.value, {
				query: filterValue.value.search.trim() || undefined,
				role: typeof values.role === 'string' ? values.role : undefined,
				status: values.status === 'active' || values.status === 'blocked' ? values.status : undefined,
			})
			const roleRequest: Promise<IdentityRole[]> = rolesLoaded.value ? Promise.resolve(roles.value) : loadRoles(client)
			const [userCollection, roleCollection] = await Promise.all([userRequest, roleRequest] as const)
			if (sequence !== requestSequence) return
			users.value = userCollection.items
			total.value = userCollection.total
			roles.value = roleCollection
			rolesLoaded.value = true
			state.value = 'ready'
		} catch (cause) {
			if (sequence !== requestSequence) return
			state.value = 'error'
			error.value = apiErrorMessage(cause)
		}
	}

	function apiErrorMessage(cause: unknown): string {
		if (isAppApiError(cause) && cause.type === 'forbidden') return 'У вашей учётной записи нет доступа к этому списку.'
		if (isAppApiError(cause) && cause.type === 'unauthorized') return 'Сеанс завершён. Войдите в систему и повторите попытку.'
		if (cause instanceof Error) return cause.message
		return 'Не удалось загрузить пользователей.'
	}

	function applyFilter(value: GridTableFilterValue): void {
		const query = { ...route.query }
		delete query.search
		delete query.role
		delete query.status
		delete query.page
		const role = value.values.role
		const status = value.values.status
		if (typeof role === 'string' && role) query.role = role
		if (status === 'active' || status === 'blocked') query.status = status
		if (value.search.trim()) query.search = value.search.trim()
		void router.replace({ query })
	}

	function filterFromQuery(query: Record<string, unknown>): GridTableFilterValue {
		const values: GridTableFilterValue['values'] = {}
		if (typeof query.role === 'string' && query.role) values.role = query.role
		if (query.status === 'active' || query.status === 'blocked') values.status = query.status
		return { search: typeof query.search === 'string' ? query.search : '', values }
	}

	function pageFromQuery(query: Record<string, unknown>): number {
		const value = typeof query.page === 'string' && /^[1-9]\d*$/.test(query.page) ? Number(query.page) : 1
		return Number.isSafeInteger(value) ? value : 1
	}

	async function openCreate(): Promise<void> {
		formState.value = {}
		saveError.value = ''
		drawerOpen.value = true
		if (rolesLoaded.value) return
		rolesLoading.value = true
		try {
			roles.value = await loadRoles(client)
			rolesLoaded.value = true
		} catch (cause) {
			saveError.value = cause instanceof Error ? cause.message : 'Не удалось загрузить список ролей.'
		} finally {
			rolesLoading.value = false
		}
	}

	function stringArray(value: FormState[string]): string[] {
		return Array.isArray(value) ? value.filter((item): item is string => typeof item === 'string') : []
	}

	async function saveUser(form: FormState): Promise<void> {
		if (saving.value) return
		saving.value = true
		saveError.value = ''
		try {
			const created = await createUser(client, {
				fio: typeof form.fio === 'string' ? form.fio : '',
				email: typeof form.email === 'string' ? form.email : '',
				phone: typeof form.phone === 'string' ? form.phone : '',
				workPosition: typeof form.workPosition === 'string' ? form.workPosition : '',
				roles: stringArray(form.roles),
				password: typeof form.password === 'string' ? form.password : '',
			})
			const query = { ...route.query }
			delete query.search
			delete query.role
			delete query.status
			delete query.page
			users.value = [created, ...users.value.filter(user => user.id !== created.id)].slice(0, PAGE_SIZE)
			total.value += 1
			void router.replace({ query })
			drawerOpen.value = false
		} catch (cause) {
			saveError.value = cause instanceof Error ? cause.message : 'Не удалось создать пользователя.'
		} finally {
			saving.value = false
		}
	}

	function rowActions(row: { original: UserRow }): Record<string, unknown>[] {
		return [{ label: 'Копировать email', icon: 'i-lucide-copy', onSelect: () => void navigator.clipboard.writeText(row.original.email) }]
	}
</script>

<template>
	<IdentityPageShell title="Пользователи" description="Учётные записи пользователей и назначенные роли." :state="state" :error="error" @refresh="void loadPage(true)">
		<GridTable name="identity-users" :data="rows" :columns="columns" :row-actions="rowActions"
			:pagination="{ total, pageSize: PAGE_SIZE }"
			:filters="filterFields"
			:filter-value="filterValue"
			search-title="ФИО, email или телефону"
			empty="Пользователи не найдены."
			@filter="applyFilter"
		>
			<template #actions>
				<UButton trailing-icon="i-lucide-plus" color="info" @click="void openCreate()">Создать</UButton>
			</template>
		</GridTable>
		<UDrawer v-model:open="drawerOpen" direction="right" title="Создание пользователя" :ui="{ overlay: 'z-[100]', content: 'identity-role-drawer z-[101]' }">
			<template #body>
				<DynamicForm v-if="drawerOpen" :definition="formDefinition" :state="formState" :busy="saving || rolesLoading" @submit="saveUser">
					<template #actions="{ submit }">
						<div class="identity-users__form-actions">
							<UButton color="neutral" variant="outline" :disabled="saving" @click="drawerOpen = false">Отмена</UButton>
							<UButton :loading="saving || rolesLoading" @click="submit">Сохранить</UButton>
						</div>
					</template>
				</DynamicForm>
				<p v-if="saveError" class="identity-users__save-error" role="alert">{{ saveError }}</p>
			</template>
		</UDrawer>
	</IdentityPageShell>
</template>

<style scoped lang="scss">
	.identity-users__form-actions {
		display: flex;
		justify-content: flex-end;
		gap: 8px;
		margin-top: 18px;
	}

	.identity-users__save-error {
		margin: 12px 0 0;
		color: var(--cx-danger-ink, #b42318);
	}

	:global(.identity-role-drawer) {
		width: min(520px, 100vw);
		max-width: none;
	}

</style>
