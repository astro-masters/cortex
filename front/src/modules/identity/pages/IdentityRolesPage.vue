<script setup lang="ts">
	import { computed, onMounted, ref, shallowRef, watch } from 'vue'
	import { useRoute, useRouter } from 'vue-router'
	import UBadge from '@nuxt/ui/components/Badge.vue'
	import { isAppApiError, useApiClient } from '@/shared/api'
	import { GridTable, type GridTableColumn, type GridTableFilterField, type GridTableFilterValue } from '@/shared/lib/grid/table'
	import DynamicForm from '@/shared/ui/DynamicForm.vue'
	import type { DynamicFormDefinition, FormState } from '@/shared/lib/dynamic-form/core'
	import type { IdentityPermission, IdentityRole } from '../api'
	import { createRole, deleteRole, loadPermissions, loadRoles, updateRole } from '../api'
	import IdentityPageShell from './IdentityPageShell.vue'

	type LoadState = 'idle' | 'loading' | 'ready' | 'error'
	type PermissionBadge = { code: string; name: string }
	type RoleRow = IdentityRole & { permissionLabels: PermissionBadge[]; typeLabel: string }
	type DrawerMode = 'create' | 'edit'

	const client = useApiClient()
	const route = useRoute()
	const router = useRouter()
	const state = ref<LoadState>('idle')
	const error = ref('')
	const roles = ref<IdentityRole[]>([])
	const permissions = ref<IdentityPermission[]>([])
	const selectedRole = ref<IdentityRole | null>(null)
	const drawerMode = ref<DrawerMode>('create')
	const drawerOpen = ref(false)
	const formState = ref<FormState>({})
	const saving = ref(false)
	const saveError = ref('')
	const roleToDelete = ref<IdentityRole | null>(null)
	const deleteModalOpen = ref(false)
	const deleting = ref(false)
	const deleteError = ref('')
	const filterValue = shallowRef<GridTableFilterValue>({ search: '', values: {} })
	const filterQueryKeys = ['search', 'name', 'code', 'type'] as const
	const filterFields: GridTableFilterField[] = [
		{ name: 'name', widget: 'text', label: 'Название', placeholder: 'Название роли' },
		{ name: 'code', widget: 'text', label: 'Код', placeholder: 'Код роли' },
		{
			name: 'type', widget: 'select', label: 'Тип', placeholder: 'Все типы',
			items: [
				{ id: 'system', title: 'Системная' },
				{ id: 'custom', title: 'Пользовательская' },
			],
		},
	]

	const allRows = computed<RoleRow[]>(() => roles.value.map(role => ({
		...role,
		permissionLabels: role.permissions.map(code => ({
			code,
			name: permissions.value.find(permission => permission.code === code)?.name ?? code,
		})),
		typeLabel: role.system ? 'Системная' : 'Пользовательская',
	})))
	const rows = computed<RoleRow[]>(() => {
		const search = filterValue.value.search.trim().toLocaleLowerCase()
		const values = filterValue.value.values
		return allRows.value.filter((role) => {
			if (search && ![role.name, role.code, role.typeLabel, ...role.permissionLabels.map(permission => permission.name)]
				.some(value => value.toLocaleLowerCase().includes(search))) return false
			if (typeof values.name === 'string' && !role.name.toLocaleLowerCase().includes(values.name.toLocaleLowerCase())) return false
			if (typeof values.code === 'string' && !role.code.toLocaleLowerCase().includes(values.code.toLocaleLowerCase())) return false
			if (values.type === 'system' && !role.system) return false
			if (values.type === 'custom' && role.system) return false
			return true
		})
	})
	const columns: GridTableColumn<RoleRow>[] = [
		{ accessorKey: 'name', label: 'Роль', isSortable: true },
		{ accessorKey: 'code', label: 'Код', isSortable: true },
		{ accessorKey: 'typeLabel', label: 'Тип', isSortable: true },
		{
			accessorKey: 'permissionLabels', label: 'Права', isSortable: false,
			meta: { style: { th: { width: '420px', maxWidth: '420px' }, td: { width: '420px', maxWidth: '420px', whiteSpace: 'normal', overflowWrap: 'anywhere' } } },
		},
	]
	const roleFormDefinition = computed<DynamicFormDefinition>(() => ({
		version: 1,
		schema: {
			type: 'object',
			required: drawerMode.value === 'create' ? ['code', 'name'] : ['name'],
			properties: {
				name: { type: 'string', minLength: 1, maxLength: 150 },
				permissions: { type: 'array', items: { type: 'string' } },
				...(drawerMode.value === 'create' ? { code: { type: 'string', minLength: 1, maxLength: 100 } } : {}),
			},
		},
		ui: {
			fields: [
				...(drawerMode.value === 'create' ? [{ name: 'code', widget: 'text', label: 'Код роли', placeholder: 'Например, OPERATOR' }] : []),
				{ name: 'name', widget: 'text', label: 'Название роли', placeholder: 'Введите название' },
				{
					name: 'permissions', widget: 'multiselect', label: 'Права доступа', placeholder: 'Не выбрано',
					help: 'Можно выбрать несколько прав.',
					items: permissions.value.map(permission => ({ id: permission.code, name: permission.name })),
					rendererOptions: { optionLabelKey: 'name', maxVisibleItems: 2 },
				},
			],
		},
	}))
	const drawerTitle = computed(() => drawerMode.value === 'create' ? 'Создание роли' : 'Редактирование роли')
	const drawerDescription = computed(() => drawerMode.value === 'edit' ? selectedRole.value?.code : undefined)

	onMounted(() => {
		filterValue.value = filterFromQuery(route.query)
		void loadPage()
	})
	watch(() => route.query, (query) => {
		filterValue.value = filterFromQuery(query)
	}, { deep: true })

	async function loadPage(force = false): Promise<void> {
		if (!force && state.value !== 'idle') return
		state.value = 'loading'
		error.value = ''
		try {
			const [roleCollection, permissionCollection] = await Promise.all([loadRoles(client), loadPermissions(client)])
			roles.value = roleCollection
			permissions.value = permissionCollection
			state.value = 'ready'
		} catch (cause) {
			state.value = 'error'
			error.value = apiErrorMessage(cause)
		}
	}

	function apiErrorMessage(cause: unknown): string {
		if (isAppApiError(cause) && cause.type === 'forbidden') return 'У вашей учётной записи нет доступа к этому списку.'
		if (isAppApiError(cause) && cause.type === 'unauthorized') return 'Сеанс завершён. Войдите в систему и повторите попытку.'
		if (cause instanceof Error) return cause.message
		return 'Не удалось загрузить роли.'
	}

	function applyFilter(value: GridTableFilterValue): void {
		const query = { ...route.query }
		for (const key of filterQueryKeys) delete query[key]
		for (const key of ['name', 'code', 'type'] as const) {
			const filter = value.values[key]
			if (typeof filter === 'string' && filter) query[key] = filter
		}
		if (value.search.trim()) query.search = value.search.trim()
		void router.replace({ query })
	}

	function filterFromQuery(query: Record<string, unknown>): GridTableFilterValue {
		const values: GridTableFilterValue['values'] = {}
		if (typeof query.name === 'string' && query.name) values.name = query.name
		if (typeof query.code === 'string' && query.code) values.code = query.code
		if (query.type === 'system' || query.type === 'custom') values.type = query.type
		return { search: typeof query.search === 'string' ? query.search : '', values }
	}

	function openCreate(): void {
		selectedRole.value = null
		drawerMode.value = 'create'
		formState.value = {}
		saveError.value = ''
		drawerOpen.value = true
	}

	function editRole(role: IdentityRole): void {
		selectedRole.value = role
		drawerMode.value = 'edit'
		formState.value = { name: role.name, permissions: [...role.permissions] }
		saveError.value = ''
		drawerOpen.value = true
	}

	function stringArray(value: FormState[string]): string[] {
		return Array.isArray(value) ? value.filter((item): item is string => typeof item === 'string') : []
	}

	async function saveRole(form: FormState): Promise<void> {
		if (saving.value) return
		saving.value = true
		saveError.value = ''
		try {
			if (drawerMode.value === 'create') {
				const created = await createRole(client, {
					code: typeof form.code === 'string' ? form.code : '',
					name: typeof form.name === 'string' ? form.name : '',
					permissions: stringArray(form.permissions),
				})
				roles.value = [created, ...roles.value]
			} else if (selectedRole.value) {
				const updated = await updateRole(client, selectedRole.value.id, {
					name: typeof form.name === 'string' ? form.name : '',
					permissions: stringArray(form.permissions),
				})
				roles.value = roles.value.map(role => role.id === updated.id ? updated : role)
			}
			drawerOpen.value = false
			selectedRole.value = null
		} catch (cause) {
			saveError.value = cause instanceof Error ? cause.message : 'Не удалось сохранить роль.'
		} finally {
			saving.value = false
		}
	}

	function confirmDelete(role: IdentityRole): void {
		roleToDelete.value = role
		deleteError.value = ''
		deleteModalOpen.value = true
	}

	async function removeRole(): Promise<void> {
		if (!roleToDelete.value || deleting.value) return
		deleting.value = true
		deleteError.value = ''
		try {
			await deleteRole(client, roleToDelete.value.id)
			roles.value = roles.value.filter(role => role.id !== roleToDelete.value?.id)
			deleteModalOpen.value = false
			roleToDelete.value = null
		} catch (cause) {
			deleteError.value = cause instanceof Error ? cause.message : 'Не удалось удалить роль.'
		} finally {
			deleting.value = false
		}
	}

	function rowActions(row: { original: RoleRow }): Record<string, unknown>[] {
		return [
			{ label: 'Редактировать', icon: 'i-lucide-pencil', onSelect: () => editRole(row.original) },
			{ label: 'Удалить', icon: 'i-lucide-trash-2', color: 'error', onSelect: () => confirmDelete(row.original) },
		]
	}
</script>

<template>
	<IdentityPageShell title="Роли" description="Роли системы и связанные с ними права доступа." :state="state" :error="error" @refresh="void loadPage(true)">
		<GridTable name="identity-roles" :data="rows" :columns="columns" :row-actions="rowActions" :filters="filterFields" :filter-value="filterValue" search-title="ролям" empty="Роли не найдены." @filter="applyFilter">
			<template #actions>
				<UButton trailing-icon="i-lucide-plus" color="info" @click="openCreate">Создать</UButton>
			</template>
			<template #permissionLabels-cell="{ row }">
				<div v-if="row.original.permissionLabels.length" class="flex flex-wrap gap-1">
					<UBadge v-for="permission in row.original.permissionLabels.slice(0, 10)" :key="permission.code" color="neutral" variant="subtle">
						{{ permission.name }}
					</UBadge>
					<UBadge v-if="row.original.permissionLabels.length > 10" color="neutral" variant="outline">
						ещё {{ row.original.permissionLabels.length - 10 }}
					</UBadge>
				</div>
				<span v-else>Нет прав</span>
			</template>
		</GridTable>

		<UDrawer v-model:open="drawerOpen" direction="right" :title="drawerTitle" :description="drawerDescription" :ui="{ overlay: 'z-[100]', content: 'identity-role-drawer z-[101]' }">
			<template #body>
				<DynamicForm v-if="drawerOpen" :definition="roleFormDefinition" :state="formState" :busy="saving" @submit="saveRole">
					<template #actions="{ submit }">
						<div class="identity-roles__form-actions">
							<UButton color="neutral" variant="outline" :disabled="saving" @click="drawerOpen = false">Отмена</UButton>
							<UButton :loading="saving" @click="submit">Сохранить</UButton>
						</div>
					</template>
				</DynamicForm>
				<p v-if="saveError" class="identity-roles__save-error" role="alert">{{ saveError }}</p>
			</template>
		</UDrawer>

		<UModal v-model:open="deleteModalOpen" title="Удаление роли" :description="`Роль «${roleToDelete?.name ?? ''}» будет удалена.`">
			<template #body>
				<p>Пользователи, которым назначена эта роль, потеряют связанные с ней права доступа.</p>
				<p v-if="deleteError" class="identity-roles__save-error" role="alert">{{ deleteError }}</p>
			</template>
			<template #footer>
				<div class="identity-roles__form-actions">
					<UButton color="neutral" variant="outline" :disabled="deleting" @click="deleteModalOpen = false">Отмена</UButton>
					<UButton color="error" :loading="deleting" @click="removeRole">Удалить роль</UButton>
				</div>
			</template>
		</UModal>
	</IdentityPageShell>
</template>

<style scoped lang="scss">
	.identity-roles__form-actions { display: flex; justify-content: flex-end; gap: 8px; margin-top: 18px; }
	.identity-roles__save-error { margin: 12px 0 0; color: var(--cx-danger-ink, #b42318); }
	:global(.identity-role-drawer) { width: min(520px, 100vw); max-width: none; }
</style>
