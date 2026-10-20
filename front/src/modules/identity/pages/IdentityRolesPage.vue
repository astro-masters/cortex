<script setup lang="ts">
	import { computed, ref, useTemplateRef } from 'vue'
	import { useApiClient } from '@/shared/api'
	import { ResourceGrid } from '@/shared/lib/grid/table'
	import DynamicForm from '@/shared/ui/DynamicForm.vue'
	import type { DynamicFormDefinition, FormState } from '@/shared/lib/dynamic-form/core'
	import type { IdentityPermission, IdentityRole } from '../api'
	import { createRole, deleteRole, loadPermissions, updateRole } from '../api'
	import IdentityPageShell from './IdentityPageShell.vue'
	import { useStyledToast } from "@/app/composable/useStyledToast";
	const { apiError, apiSuccess } = useStyledToast();

	type DrawerMode = 'create' | 'edit'

	const client = useApiClient()
	const grid = useTemplateRef<{ refresh(): Promise<void> }>('grid')
	const permissions = ref<IdentityPermission[]>([])
	const permissionsLoading = ref(false)
	const permissionsError = ref(false)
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


	async function ensurePermissions(): Promise<void> {
		if (permissions.value.length) return
		permissionsLoading.value = true
		try {
			permissions.value = await loadPermissions(client)
		} catch (cause) {
			permissionsError.value = true
			saveError.value = cause instanceof Error ? cause.message : 'Не удалось загрузить права доступа.'
		} finally {
			permissionsLoading.value = false
		}
	}

	async function openCreate(): Promise<void> {
		selectedRole.value = null
		drawerMode.value = 'create'
		formState.value = {}
		saveError.value = ''
		permissionsError.value = false
		drawerOpen.value = true
		await ensurePermissions()
	}

	async function editRole(role: IdentityRole): Promise<void> {
		selectedRole.value = role
		drawerMode.value = 'edit'
		formState.value = { name: role.name, permissions: [...role.permissions] }
		saveError.value = ''
		permissionsError.value = false
		drawerOpen.value = true
		await ensurePermissions()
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
				await createRole(client, {
					code: typeof form.code === 'string' ? form.code : '',
					name: typeof form.name === 'string' ? form.name : '',
					permissions: stringArray(form.permissions),
				})
			} else if (selectedRole.value) {
				await updateRole(client, selectedRole.value.id, {
					name: typeof form.name === 'string' ? form.name : '',
					permissions: stringArray(form.permissions),
				})
			}
			await grid.value?.refresh()
			drawerOpen.value = false
			selectedRole.value = null
			apiSuccess('Мы сохранили роль')
		} catch (cause) {
			saveError.value = cause instanceof Error ? cause.message : 'Не удалось сохранить роль.'
			apiError(cause)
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
			await grid.value?.refresh()
			deleteModalOpen.value = false
			roleToDelete.value = null
		} catch (cause) {
			deleteError.value = cause instanceof Error ? cause.message : 'Не удалось удалить роль.'
		} finally {
			deleting.value = false
		}
	}

	function rowActions(row: { original: IdentityRole }): Record<string, unknown>[] {
		return [
			{ label: 'Редактировать', icon: 'i-lucide-pencil', onSelect: () => void editRole(row.original) },
			{ label: 'Удалить', icon: 'i-lucide-trash-2', color: 'error', onSelect: () => confirmDelete(row.original) },
		]
	}
</script>

<template>
	<IdentityPageShell title="Роли" description="Роли системы и связанные с ними права доступа.">
		<ResourceGrid ref="grid" uri="/roles" :row-actions="rowActions" empty="Роли не найдены.">
			<template #actions>
				<UButton trailing-icon="i-lucide-plus" color="secondary" @click="void openCreate()">Создать</UButton>
			</template>
		</ResourceGrid>
		<UDrawer v-model:open="drawerOpen" direction="right" :title="drawerTitle" :description="drawerDescription" :ui="{ overlay: 'z-[100]', content: 'identity-role-drawer z-[101]' }">
			<template #body>
				<DynamicForm v-if="drawerOpen" :definition="roleFormDefinition" :state="formState" :busy="saving || permissionsLoading || permissionsError" @submit="saveRole">
					<template #actions="{ submit }">
						<div class="identity-roles__form-actions">
							<UButton color="neutral" variant="outline" :disabled="saving" @click="drawerOpen = false">Отмена</UButton>
							<UButton color="primary" :loading="saving || permissionsLoading" :disabled="permissionsError" @click="submit">Сохранить</UButton>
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
