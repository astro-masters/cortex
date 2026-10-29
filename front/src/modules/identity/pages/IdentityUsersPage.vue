<script setup lang="ts">
	import { computed, ref, shallowRef, useTemplateRef } from 'vue'
	import { useApiClient } from '@/shared/api'
	import { ResourceGrid } from '@/shared/lib/grid/table'
	import DynamicForm from '@/shared/ui/DynamicForm.vue'
	import type { DynamicFormDefinition, FormState } from '@/shared/lib/dynamic-form/core'
	import type { IdentityRole, IdentityUser } from '../api'
	import { createUser, deleteUser, impersonateUser, loadRoles, restoreUser, updateUser } from '../api'
	import { useSessionStore } from '@/app/model/useSessionStore'
	import IdentityPageShell from './IdentityPageShell.vue'
	import { useStyledToast } from "@/app/composable/useStyledToast";
	import AlertModal from '@/shared/ui/AlertModal.vue'

	const { apiSuccess, apiError } = useStyledToast();

	const client = useApiClient()
	const session = useSessionStore()
	const userToDelete = shallowRef<IdentityUser | null>(null)
	const deleteOpen = ref(false)
	const deleting = ref(false)
	const deleteError = ref('')
	const grid = useTemplateRef<{ refresh(): Promise<void> }>('grid')
	const roles = shallowRef<IdentityRole[]>([])
	const rolesLoaded = ref(false)
	const rolesLoading = ref(false)
	const drawerOpen = ref(false)
	const selectedUser = shallowRef<IdentityUser | null>(null)
	const saving = ref(false)
	const saveError = ref('')
	const formState = shallowRef<FormState>({})

	const formDefinition = computed<DynamicFormDefinition>(() => ({
		version: 1,
		schema: {
			type: 'object',
			required: selectedUser.value ? ['fio', 'email', 'phone', 'workPosition', 'roles'] : ['fio', 'email', 'phone', 'workPosition', 'roles', 'password'],
			properties: {
				fio: { type: 'string', minLength: 1, maxLength: 255 },
				email: { type: 'string', minLength: 1, maxLength: 254, format: 'email' },
				phone: { type: 'string', minLength: 18, maxLength: 18, pattern: '^\\+7 \\(\\d{3}\\) \\d{3}-\\d{2}-\\d{2}$' },
				workPosition: { type: 'string', minLength: 1, maxLength: 255 },
				roles: { type: 'array', minItems: 1, items: { type: 'string' } },
				password: { type: 'string', minLength: 12 },
			},
		},
		ui: {
			fields: [
				{
					name: 'fio',
					widget: 'text',
					label: 'ФИО',
					placeholder: 'Введите ФИО'
				}, {
					name: 'email',
					widget: 'text',
					label: 'Email',
					placeholder: 'name@example.com',
					rendererOptions: { type: 'email' }
				}, {
					name: 'phone',
					widget: 'text',
					label: 'Телефон',
					placeholder: '+7 (900) 000-00-00',
					rendererOptions: { type: 'tel', mask: '+7 (###) ###-##-##' }
				}, {
					name: 'workPosition',
					widget: 'text',
					label: 'Должность',
					placeholder: 'Введите должность'
				},{
					name: 'roles',
					widget: 'multiselect',
					label: 'Роли',
					placeholder: 'Выберите роли',
					help: 'Можно выбрать несколько ролей.',
					items: roles.value.map(role => ({ id: role.code, name: role.name })),
					rendererOptions: { optionLabelKey: 'name', maxVisibleItems: 2 },
				},
				...(!selectedUser.value ? [{
					name: 'password',
					widget: 'text',
					label: 'Пароль',
					placeholder: 'Не менее 12 символов',
					help: 'Пароль потребуется пользователю для входа.',
					rendererOptions: {
						type: 'password',
						showPasswordToggle: true,
						passwordStrength: { show: true, minLength: 12 },
					},
				}] : []),
			],
		},
	}))

	async function openCreate(): Promise<void> {
		selectedUser.value = null
		formState.value = {}
		saveError.value = ''
		drawerOpen.value = true
		await ensureRolesLoaded()
	}

	async function openEdit(user: IdentityUser): Promise<void> {
		selectedUser.value = user
		formState.value = {}
		saveError.value = ''
		drawerOpen.value = true
		await ensureRolesLoaded()
		formState.value = {
			fio: user.fio,
			email: user.email,
			phone: user.phone.replace(/^\+7(\d{3})(\d{3})(\d{2})(\d{2})$/, '+7 ($1) $2-$3-$4'),
			workPosition: user.workPosition,
			roles: user.roles,
		}
	}

	async function ensureRolesLoaded(): Promise<void> {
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

	function normalizePhone(value: FormState[string]): string {
		const digits = typeof value === 'string' ? value.replace(/\D/g, '') : ''
		return `+${digits}`
	}

	async function saveUser(form: FormState): Promise<void> {
		if (saving.value) return
		saving.value = true
		saveError.value = ''
		try {
			const data = {
				fio: typeof form.fio === 'string' ? form.fio : '',
				email: typeof form.email === 'string' ? form.email : '',
				phone: normalizePhone(form.phone),
				workPosition: typeof form.workPosition === 'string' ? form.workPosition : '',
				roles: stringArray(form.roles),
			}
			if (selectedUser.value) await updateUser(client, selectedUser.value.id, data)
			else await createUser(client, { ...data, password: typeof form.password === 'string' ? form.password : '' })
			await grid.value?.refresh()
			drawerOpen.value = false
			apiSuccess('Мы сохранили пользователя');
		} catch (cause) {
			saveError.value = cause instanceof Error ? cause.message : 'Не удалось создать пользователя.'
		} finally {
			saving.value = false
		}
	}

	function rowActions(row: { original: IdentityUser }): Record<string, unknown>[] {
		if (row.original.deletedAt) {
			return [{ label: 'Вернуть', icon: 'i-lucide-rotate-ccw', onSelect: () => void restoreDeletedUser(row.original) }]
		}
		const admin = session.user?.permissions.includes('*') ?? false
		return [
			{ label: 'Редактировать', icon: 'i-lucide-pencil', onSelect: () => void openEdit(row.original) },
			{
				label: 'Удалить', icon: 'i-lucide-trash-2', color: 'error', onSelect: () => {
					userToDelete.value = row.original;
					deleteError.value = '';
					deleteOpen.value = true
				}
			},
			...(admin ? [{ label: 'Авторизоваться', icon: 'i-lucide-user-round-check', onSelect: () => void loginAs(row.original) }] : []),
			{ label: 'Отправить приглашение', icon: 'i-lucide-mail', disabled: true },
			// { label: 'Копировать email', icon: 'i-lucide-copy', onSelect: () => void navigator.clipboard.writeText(row.original.email) },
		]
	}

	async function restoreDeletedUser(user: IdentityUser): Promise<void> {
		try {
			await restoreUser(client, user.id)
			await grid.value?.refresh()
			apiSuccess('Пользователь восстановлен')
		} catch (cause) {
			apiError(cause)
		}
	}

	async function loginAs(user: IdentityUser): Promise<void> {
		await impersonateUser(client, user.id);
		window.location.reload()
	}

	async function removeUser(): Promise<void> {
		if (!userToDelete.value || deleting.value) return
		deleting.value = true
		try {
			await deleteUser(client, userToDelete.value.id);
			await grid.value?.refresh();
			deleteOpen.value = false
		} catch (cause) { deleteError.value = cause instanceof Error ? cause.message : 'Не удалось удалить пользователя.' } finally { deleting.value = false }
	}
</script>

<template>
	<IdentityPageShell title="Пользователи" description="Учётные записи пользователей и назначенные роли.">
		<ResourceGrid ref="grid" uri="/users" :query-params="['deletable']" :row-actions="rowActions" empty="Пользователи не найдены.">
			<template #actions>
				<UButton trailing-icon="i-lucide-plus" color="secondary" @click="void openCreate()">Создать</UButton>
			</template>
		</ResourceGrid>
		<UDrawer v-model:open="drawerOpen" direction="right" :title="selectedUser ? 'Редактирование пользователя' : 'Создание пользователя'" :ui="{ overlay: 'z-[100]', content: 'cortex-grid-drawer z-[101]' }">
			<template #body>
				<DynamicForm v-if="drawerOpen" class="dynamic-form--drawer" :definition="formDefinition" :state="formState" :busy="saving || rolesLoading" @submit="saveUser">
					<template #actions="{ submit }">
						<div class="identity-users__form-actions">
							<UButton color="neutral" variant="outline" :disabled="saving" @click="drawerOpen = false">Отмена</UButton>
							<UButton color="primary" :loading="saving || rolesLoading" @click="submit">Сохранить</UButton>
						</div>
					</template>
				</DynamicForm>
				<p v-if="saveError" class="identity-users__save-error" role="alert">{{ saveError }}</p>
			</template>
		</UDrawer>
		<AlertModal
			v-model="deleteOpen"
			title="Внимание!"
			:message="`Учётная запись «${userToDelete?.fio ?? ''}» будет удалена.`"
			icon="i-lucide-lightbulb"
			accept-label="Удалить"
			accept-color="error"
			:error="deleteError"
			:busy="deleting"
			@accept="removeUser"
		/>
	</IdentityPageShell>
</template>

<style scoped lang="scss">
	.identity-users__form-actions {
		display: flex;
		justify-content: center;
		gap: 8px;
	}

	.identity-users__save-error {
		margin: 12px 0 0;
		color: var(--cx-danger-ink, #b42318);
	}

</style>
