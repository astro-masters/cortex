<script setup lang="ts">
	import { computed, ref, shallowRef, useTemplateRef } from 'vue'
	import { useApiClient } from '@/shared/api'
	import { ResourceGrid } from '@/shared/lib/grid/table'
	import DynamicForm from '@/shared/ui/DynamicForm.vue'
	import type { DynamicFormDefinition, FormState } from '@/shared/lib/dynamic-form/core'
	import type { IdentityRole, IdentityUser } from '../api'
	import { createUser, loadRoles } from '../api'
	import IdentityPageShell from './IdentityPageShell.vue'
	import { useStyledToast } from "@/app/composable/useStyledToast";
	const { apiError, apiSuccess } = useStyledToast();

	const client = useApiClient()
	const grid = useTemplateRef<{ refresh(): Promise<void> }>('grid')
	const roles = shallowRef<IdentityRole[]>([])
	const rolesLoaded = ref(false)
	const rolesLoading = ref(false)
	const drawerOpen = ref(false)
	const saving = ref(false)
	const saveError = ref('')
	const formState = shallowRef<FormState>({})

	const formDefinition = computed<DynamicFormDefinition>(() => ({
		version: 1,
		schema: {
			type: 'object',
			required: ['fio', 'email', 'phone', 'workPosition', 'roles', 'password'],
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
				{ name: 'fio', widget: 'text', label: 'ФИО', placeholder: 'Введите ФИО' },
				{ name: 'email', widget: 'text', label: 'Email', placeholder: 'name@example.com', rendererOptions: { type: 'email' } },
				{ name: 'phone', widget: 'text', label: 'Телефон', placeholder: '+7 (900) 000-00-00', rendererOptions: { type: 'tel', mask: '+7 (###) ###-##-##' } },
				{ name: 'workPosition', widget: 'text', label: 'Должность', placeholder: 'Введите должность' },
				{
					name: 'roles', widget: 'multiselect', label: 'Роли', placeholder: 'Выберите роли',
					help: 'Можно выбрать несколько ролей.',
					items: roles.value.map(role => ({ id: role.code, name: role.name })),
					rendererOptions: { optionLabelKey: 'name', maxVisibleItems: 2 },
				},
				{
					name: 'password', widget: 'text', label: 'Пароль', placeholder: 'Не менее 12 символов',
					help: 'Пароль потребуется пользователю для входа.',
					rendererOptions: {
						type: 'password',
						showPasswordToggle: true,
						passwordStrength: { show: true, minLength: 12 },
					},
				},
			],
		},
	}))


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

	function normalizePhone(value: FormState[string]): string {
		const digits = typeof value === 'string' ? value.replace(/\D/g, '') : ''
		return `+${digits}`
	}

	async function saveUser(form: FormState): Promise<void> {
		if (saving.value) return
		saving.value = true
		saveError.value = ''
		try {
			await createUser(client, {
				fio: typeof form.fio === 'string' ? form.fio : '',
				email: typeof form.email === 'string' ? form.email : '',
				phone: normalizePhone(form.phone),
				workPosition: typeof form.workPosition === 'string' ? form.workPosition : '',
				roles: stringArray(form.roles),
				password: typeof form.password === 'string' ? form.password : '',
			})
			await grid.value?.refresh()
			drawerOpen.value = false
			apiSuccess('Мы сохранили пользователя');
		} catch (cause) {
			saveError.value = cause instanceof Error ? cause.message : 'Не удалось создать пользователя.'
			apiError(cause)
		} finally {
			saving.value = false
		}
	}

	function rowActions(row: { original: IdentityUser }): Record<string, unknown>[] {
		return [{ label: 'Копировать email', icon: 'i-lucide-copy', onSelect: () => void navigator.clipboard.writeText(row.original.email) }]
	}
</script>

<template>
	<IdentityPageShell title="Пользователи" description="Учётные записи пользователей и назначенные роли.">
		<ResourceGrid ref="grid" uri="/users" :row-actions="rowActions" empty="Пользователи не найдены.">
			<template #actions>
				<UButton trailing-icon="i-lucide-plus" color="secondary" @click="void openCreate()">Создать</UButton>
			</template>
		</ResourceGrid>
		<UDrawer v-model:open="drawerOpen" direction="right" title="Создание пользователя" :ui="{ overlay: 'z-[100]', content: 'identity-role-drawer z-[101]' }">
			<template #body>
				<DynamicForm v-if="drawerOpen" :definition="formDefinition" :state="formState" :busy="saving || rolesLoading" @submit="saveUser">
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
