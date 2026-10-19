<script setup lang="ts">
	import { computed, onMounted, ref, watch } from 'vue'
	import UBadge from '@nuxt/ui/components/Badge.vue'
	import { isAppApiError, useApiClient } from '@/shared/api'
	import { GridTable, type GridTableColumn } from '@/shared/lib/grid/table'
	import DynamicForm from '@/shared/ui/DynamicForm.vue'
	import type { DynamicFormDefinition, FormState } from '@/shared/lib/dynamic-form/core'
	import type { IdentityPermission, IdentityRole, IdentityUser } from '../api'
	import { deleteRole, loadPermissions, loadRoles, loadUsers, PAGE_SIZE, updateRole } from '../api'

	type IdentitySection = 'users' | 'roles' | 'permissions'
	type LoadState = 'idle' | 'loading' | 'ready' | 'error'
	type UserRow = IdentityUser & { roleLabels: string; statusLabel: string }
	type RolePermissionBadge = { code: string; name: string }
	type RoleRow = IdentityRole & { permissionLabels: RolePermissionBadge[]; typeLabel: string }

	const client = useApiClient()
	const props = defineProps<{ section: IdentitySection }>()
	const states = ref<Record<IdentitySection, LoadState>>({ users: 'idle', roles: 'idle', permissions: 'idle' })
	const errors = ref<Record<IdentitySection, string>>({ users: '', roles: '', permissions: '' })
	const users = ref<IdentityUser[]>([])
	const roles = ref<IdentityRole[]>([])
	const permissions = ref<IdentityPermission[]>([])
	const selectedRole = ref<IdentityRole | null>(null)
	const drawerOpen = ref(false)
	const formState = ref<FormState>({})
	const savingRole = ref(false)
	const saveError = ref('')
	const roleToDelete = ref<IdentityRole | null>(null)
	const deleteModalOpen = ref(false)
	const deletingRole = ref(false)
	const deleteError = ref('')
	const queryInput = ref('')
	const query = ref('')
	const page = ref(1)

	const userRows = computed<UserRow[]>(() => users.value.map(user => ({
		...user,
		roleLabels: user.roles.join(', ') || '—',
		statusLabel: user.status === 'active' ? 'Активен' : 'Заблокирован',
	})))

	const roleRows = computed<RoleRow[]>(() => roles.value.map(role => ({
		...role,
		permissionLabels: role.permissions.map((code) => ({
			code,
			name: permissions.value.find(permission => permission.code === code)?.name ?? code,
		})),
		typeLabel: role.system ? 'Системная' : 'Пользовательская',
	})))

	const userColumns: GridTableColumn<UserRow>[] = [
		{ accessorKey: 'fio', label: 'Пользователь', isSortable: true },
		{ accessorKey: 'email', label: 'Email', isSortable: true },
		{ accessorKey: 'phone', label: 'Телефон', isSortable: true },
		{ accessorKey: 'workPosition', label: 'Должность', isSortable: true },
		{ accessorKey: 'roleLabels', label: 'Роли', isSortable: true },
		{ accessorKey: 'statusLabel', label: 'Статус', isSortable: true },
	]

	const roleColumns: GridTableColumn<RoleRow>[] = [
		{ accessorKey: 'name', label: 'Роль', isSortable: true },
		{ accessorKey: 'code', label: 'Код', isSortable: true },
		{ accessorKey: 'typeLabel', label: 'Тип', isSortable: true },
		{
			accessorKey: 'permissionLabels',
			label: 'Права',
			isSortable: false,
			meta: {
				style: {
					th: { width: '420px', maxWidth: '420px' },
					td: { width: '420px', maxWidth: '420px', whiteSpace: 'normal', overflowWrap: 'anywhere' },
				},
			},
		},
	]

	const permissionColumns: GridTableColumn<IdentityPermission>[] = [
		{ accessorKey: 'module', label: 'Модуль', isSortable: true },
		{ accessorKey: 'name', label: 'Право', isSortable: true },
		{ accessorKey: 'code', label: 'Код', isSortable: true },
	]
	const roleFormDefinition = computed<DynamicFormDefinition>(() => ({
		version: 1,
		schema: {
			type: 'object',
			required: ['name'],
			properties: {
				name: { type: 'string', minLength: 1, maxLength: 150 },
				permissions: { type: 'array', items: { type: 'string' } },
			},
		},
		ui: {
			fields: [
				{ name: 'name', widget: 'text', label: 'Название роли', placeholder: 'Введите название' },
				{
					name: 'permissions',
					widget: 'multiselect',
					label: 'Права доступа',
					placeholder: 'Не выбрано',
					help: 'Можно выбрать несколько прав.',
					items: permissions.value.map(permission => ({ id: permission.code, name: permission.name })),
					rendererOptions: { optionLabelKey: 'name', maxVisibleItems: 2 },
				},
			],
		},
	}))

	const activeState = computed(() => states.value[props.section])
	const activeError = computed(() => errors.value[props.section])
	const section = computed(() => props.section)
	const sectionTitle = computed(() => ({ users: 'Пользователи', roles: 'Роли', permissions: 'Права доступа' })[props.section])
	const sectionDescription = computed(() => ({
		users: 'Учётные записи пользователей и назначенные роли.',
		roles: 'Роли системы и связанные с ними права доступа.',
		permissions: 'Зарегистрированные права и их принадлежность к модулям.',
	})[props.section])

	onMounted(() => void loadActiveTab())
	watch(() => props.section, () => void loadActiveTab())

	async function loadActiveTab(force = false): Promise<void> {
		const section = props.section
		if (!force && states.value[section] !== 'idle') return

		states.value[section] = 'loading'
		errors.value[section] = ''
		try {
			if (section === 'users') users.value = await loadUsers(client, page.value, query.value)
			if (section === 'roles') {
				const [roleCollection, permissionCollection] = await Promise.all([
					loadRoles(client),
					loadPermissions(client),
				])
				roles.value = roleCollection
				permissions.value = permissionCollection
			}
			if (section === 'permissions') permissions.value = await loadPermissions(client)
			states.value[section] = 'ready'
		} catch (cause) {
			states.value[section] = 'error'
			errors.value[section] = apiErrorMessage(cause, section)
		}
	}

	function apiErrorMessage(cause: unknown, section: IdentitySection): string {
		if (isAppApiError(cause) && cause.type === 'forbidden') return 'У вашей учётной записи нет доступа к этому списку.'
		if (isAppApiError(cause) && cause.type === 'unauthorized') return 'Сеанс завершён. Войдите в систему и повторите попытку.'
		if (cause instanceof Error) return cause.message
		return `Не удалось загрузить ${section === 'users' ? 'пользователей' : section === 'roles' ? 'роли' : 'права'}.`
	}

	function applySearch(): void {
		query.value = queryInput.value.trim()
		page.value = 1
		states.value.users = 'idle'
		if (props.section === 'users') void loadActiveTab()
	}

	function changePage(nextPage: number): void {
		page.value = nextPage
		states.value.users = 'idle'
		void loadActiveTab()
	}

	function refresh(): void {
		states.value[props.section] = 'idle'
		void loadActiveTab(true)
	}

	function userRowActions(row: { original: UserRow }): Record<string, unknown>[] {
		return [{
			label: 'Копировать email',
			icon: 'i-lucide-copy',
			onSelect: () => void navigator.clipboard.writeText(row.original.email),
		}]
	}

	function roleRowActions(row: { original: RoleRow }): Record<string, unknown>[] {
		const actions: Record<string, unknown>[] = []
		actions.unshift({
			label: 'Редактировать',
			icon: 'i-lucide-pencil',
			onSelect: () => editRole(row.original),
		})
		actions.splice(1, 0, {
			label: 'Удалить',
			icon: 'i-lucide-trash-2',
			color: 'error',
			onSelect: () => confirmDeleteRole(row.original),
		})
		return actions
	}

	function editRole(role: IdentityRole): void {
		selectedRole.value = role
		formState.value = { name: role.name, permissions: [...role.permissions] }
		saveError.value = ''
		drawerOpen.value = true
	}

	async function saveRole(state: FormState): Promise<void> {
		if (!selectedRole.value || savingRole.value) return
		savingRole.value = true
		saveError.value = ''
		try {
			const updated = await updateRole(client, selectedRole.value.id, {
				name: typeof state.name === 'string' ? state.name : '',
				permissions: Array.isArray(state.permissions)
					? state.permissions.filter((permission): permission is string => typeof permission === 'string')
					: [],
			})
			roles.value = roles.value.map(role => role.id === updated.id ? updated : role)
			drawerOpen.value = false
		} catch (cause) {
			saveError.value = cause instanceof Error ? cause.message : 'Не удалось сохранить роль.'
		} finally {
			savingRole.value = false
		}
	}

	function confirmDeleteRole(role: IdentityRole): void {
		roleToDelete.value = role
		deleteError.value = ''
		deleteModalOpen.value = true
	}

	async function removeRole(): Promise<void> {
		if (!roleToDelete.value || deletingRole.value) return
		deletingRole.value = true
		deleteError.value = ''
		try {
			await deleteRole(client, roleToDelete.value.id)
			roles.value = roles.value.filter(role => role.id !== roleToDelete.value?.id)
			deleteModalOpen.value = false
			roleToDelete.value = null
		} catch (cause) {
			deleteError.value = cause instanceof Error ? cause.message : 'Не удалось удалить роль.'
		} finally {
			deletingRole.value = false
		}
	}

	function permissionRowActions(row: { original: IdentityPermission }): Record<string, unknown>[] {
		return [{
			label: 'Копировать код права',
			icon: 'i-lucide-copy',
			onSelect: () => void navigator.clipboard.writeText(row.original.code),
		}]
	}
</script>

<template>
	<section class="identity-page">
		<header class="identity-page__heading">
			<div>
				<span class="identity-page__eyebrow">Identity</span>
				<h1>{{ sectionTitle }}</h1>
				<p>{{ sectionDescription }}</p>
			</div>
			<UButton icon="i-lucide-refresh-cw" color="neutral" variant="outline" @click="refresh">Обновить</UButton>
		</header>

		<form v-if="section === 'users'" class="identity-page__search" @submit.prevent="applySearch">
			<UInput v-model="queryInput" class="identity-page__search-input" placeholder="Поиск по ФИО, email или телефону" icon="i-lucide-search" />
			<UButton type="submit">Найти</UButton>
		</form>

		<div v-if="activeState === 'loading'" class="identity-page__loading" aria-label="Загрузка списка">
			<USkeleton class="h-12 w-full" />
			<USkeleton class="h-64 w-full" />
		</div>
		<div v-else-if="activeState === 'error'" class="identity-page__error" role="alert">
			<UIcon name="i-lucide-circle-alert" aria-hidden="true" />
			<div><strong>Список недоступен</strong><p>{{ activeError }}</p></div>
			<UButton color="neutral" variant="outline" @click="refresh">Повторить</UButton>
		</div>
		<template v-else-if="activeState === 'ready'">
			<GridTable v-if="section === 'users'" name="identity-users" :data="userRows" :columns="userColumns" :row-actions="userRowActions" empty="Пользователи не найдены." />
			<GridTable v-else-if="section === 'roles'" name="identity-roles" :data="roleRows" :columns="roleColumns" :row-actions="roleRowActions" empty="Роли не найдены.">
				<template #permissionLabels-cell="{ row }">
					<div v-if="row.original.permissionLabels.length" class="flex flex-wrap gap-1">
						<UBadge
							v-for="permission in row.original.permissionLabels.slice(0, 10)"
							:key="permission.code"
							color="neutral"
							variant="subtle"
						>
							{{ permission.name }}
						</UBadge>
						<UBadge v-if="row.original.permissionLabels.length > 10" color="neutral" variant="outline">
							ещё {{ row.original.permissionLabels.length - 10 }}
						</UBadge>
					</div>
					<span v-else>Нет прав</span>
				</template>
			</GridTable>
			<GridTable v-else name="identity-permissions" :data="permissions" :columns="permissionColumns" :row-actions="permissionRowActions" empty="Права не найдены." />

			<footer v-if="section === 'users'" class="identity-page__pagination">
				<span>Страница {{ page }} · {{ users.length }} записей</span>
				<div>
					<UButton color="neutral" variant="outline" :disabled="page <= 1" @click="changePage(page - 1)">Назад</UButton>
					<UButton color="neutral" variant="outline" :disabled="users.length < PAGE_SIZE" @click="changePage(page + 1)">Далее</UButton>
				</div>
			</footer>
		</template>

		<UDrawer v-model:open="drawerOpen" direction="right" title="Редактирование роли" :description="selectedRole?.code" :ui="{ overlay: 'z-[100]', content: 'identity-role-drawer z-[101]' }">
			<template #body>
				<DynamicForm
					v-if="selectedRole"
					:definition="roleFormDefinition"
					:state="formState"
					:busy="savingRole"
					@submit="saveRole"
				>
					<template #actions="{ submit }">
						<div class="identity-page__form-actions">
							<UButton color="neutral" variant="outline" :disabled="savingRole" @click="drawerOpen = false">Отмена</UButton>
							<UButton :loading="savingRole" @click="submit">Сохранить</UButton>
						</div>
					</template>
				</DynamicForm>
				<p v-if="saveError" class="identity-page__save-error" role="alert">{{ saveError }}</p>
			</template>
		</UDrawer>

		<UModal v-model:open="deleteModalOpen" title="Удаление роли" :description="`Роль «${roleToDelete?.name ?? ''}» будет удалена.`">
			<template #body>
				<p>Пользователи, которым назначена эта роль, потеряют связанные с ней права доступа.</p>
				<p v-if="deleteError" class="identity-page__save-error" role="alert">{{ deleteError }}</p>
			</template>
			<template #footer>
				<div class="identity-page__form-actions">
					<UButton color="neutral" variant="outline" :disabled="deletingRole" @click="deleteModalOpen = false">Отмена</UButton>
					<UButton color="error" :loading="deletingRole" @click="removeRole">Удалить роль</UButton>
				</div>
			</template>
		</UModal>
	</section>
</template>

<style scoped lang="scss">
	.identity-page {
		display: grid;
		gap: 18px;
	}

	.identity-page__heading {
		display: flex;
		align-items: flex-start;
		justify-content: space-between;
		gap: 16px;
	}

	.identity-page__heading h1 {
		margin: 5px 0;
		font-size: 26px;
	}

	.identity-page__heading p {
		margin: 0;
		color: var(--cx-text-2);
		font-size: 13px;
	}

	.identity-page__eyebrow {
		color: var(--cx-green-ink);
		font: 11px var(--cx-font-mono);
		letter-spacing: .1em;
		text-transform: uppercase;
	}

	.identity-page__search {
		display: flex;
		gap: 8px;
	}

	.identity-page__search-input {
		max-width: 440px;
		flex: 1;
	}

	.identity-page__loading {
		display: grid;
		gap: 10px;
	}

	.identity-page__error {
		display: flex;
		align-items: center;
		gap: 12px;
		padding: 16px;
		border: 1px solid var(--cx-border);
		border-radius: var(--cx-radius-lg);
		background: var(--cx-surface-raised);
	}

	.identity-page__error > :deep(svg) {
		flex: 0 0 auto;
		color: var(--cx-green-ink);
	}

	.identity-page__error div {
		flex: 1;
	}

	.identity-page__error p {
		margin: 4px 0 0;
		color: var(--cx-text-2);
		font-size: 12px;
	}

	.identity-page__pagination {
		display: flex;
		align-items: center;
		justify-content: space-between;
		gap: 12px;
		color: var(--cx-text-2);
		font-size: 12px;
	}

	.identity-page__pagination > div {
		display: flex;
		gap: 8px;
	}

	.identity-page__form-actions {
		display: flex;
		justify-content: flex-end;
		gap: 8px;
		margin-top: 18px;
	}

	.identity-page__save-error {
		margin: 12px 0 0;
		color: var(--cx-danger-ink, #b42318);
	}

	:global(.identity-role-drawer) {
		width: min(520px, 100vw);
		max-width: none;
	}

	@media (max-width: 700px) {
		.identity-page__heading {
			align-items: stretch;
			flex-direction: column;
		}

		.identity-page__error,
		.identity-page__pagination {
			align-items: flex-start;
			flex-direction: column;
		}
	}
</style>
