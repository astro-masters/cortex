<script setup lang="ts">
	import { computed, ref, useTemplateRef } from 'vue'
	import { useRouter } from 'vue-router'
	import { createAddressSuggestionLoader, useApiClient } from '@/shared/api'
	import { ResourceGrid } from '@/shared/lib/grid/table'
	import type { DynamicFormDefinition, FormOptionsLoader, FormState } from '@/shared/lib/dynamic-form/core'
	import DynamicForm from '@/shared/ui/DynamicForm.vue'
	import { useStyledToast } from '@/app/composable/useStyledToast'
	import { loadContracts, type ContractResource } from '@/modules/projects/api'
	import { loadUsers, type IdentityUser } from '@/modules/identity/api'
	import { createWarehouse, deleteWarehouse, updateWarehouse, type Warehouse } from '../api'

	type DrawerMode = 'create' | 'edit'

	const client = useApiClient()
	const router = useRouter()
	const addressOptionsLoader: FormOptionsLoader = createAddressSuggestionLoader(client)
	const { apiSuccess } = useStyledToast()
	const grid = useTemplateRef<{ refresh(): Promise<void> }>('grid')
	const drawerOpen = ref(false)
	const drawerMode = ref<DrawerMode>('create')
	const selectedWarehouse = ref<Warehouse | null>(null)
	const formState = ref<FormState>({})
	const selectedCoordinates = ref<{ latitude: string | null; longitude: string | null }>({ latitude: null, longitude: null })
	const saving = ref(false)
	const saveError = ref('')
	const warehouseToDelete = ref<Warehouse | null>(null)
	const deleteModalOpen = ref(false)
	const deleting = ref(false)
	const deleteError = ref('')
	const contracts = ref<ContractResource[]>([])
	const users = ref<IdentityUser[]>([])
	const contractsLoading = ref(false)
	const contractsError = ref('')
	const selectedContractId = ref<string | undefined>()
	const selectedResponsibleUserId = ref<string | undefined>()
	const contractError = ref('')
	const contractOptions = computed(() => contracts.value.map(contract => ({ label: `${contract.number} — ${contract.customerTitle}`, value: contract.id })))
	const userOptions = computed(() => users.value.map(user => ({ label: `${user.fio} · ${user.email}`, value: user.id })))

	async function fetchContracts(): Promise<void> {
		contractsLoading.value = true
		contractsError.value = ''
		try {
			const result: ContractResource[] = []
			let page = 1
			let batch: ContractResource[]
			do {
				batch = await loadContracts(client, page++)
				result.push(...batch)
			} while (batch.length === 30)
			contracts.value = result
		} catch (cause) {
			contractsError.value = cause instanceof Error ? cause.message : 'Не удалось загрузить договоры.'
		} finally {
			contractsLoading.value = false
		}
	}

	async function fetchUsers(): Promise<void> {
		try {
			users.value = (await loadUsers(client, 1, { status: 'active' })).items
		} catch {
			users.value = []
	}
	}

	const formDefinition = computed<DynamicFormDefinition>(() => ({
		version: 1,
		schema: {
			type: 'object',
			required: ['title', 'address'],
			properties: {
				title: { type: 'string', minLength: 1, maxLength: 255 },
				address: { type: 'string', minLength: 1, maxLength: 1000 },
			},
		},
		ui: {
			fields: [
				{ name: 'title', widget: 'text', label: 'Название склада', placeholder: 'Например, Центральный склад' },
				{
					name: 'address',
					widget: 'autosuggest',
					label: 'Адрес',
					placeholder: 'Город, улица, дом',
					initialItems: selectedWarehouse.value ? [{ id: selectedWarehouse.value.address, title: selectedWarehouse.value.address }] : [],
					datasource: {
						url: '/address-suggestions',
						queryParam: 'query',
						idKey: 'value',
						labelKey: 'value',
						minChars: 3,
						debounceMs: 400,
					},
				},
			],
		},
	}))
	const drawerTitle = computed(() => drawerMode.value === 'create' ? 'Создание склада' : 'Редактирование склада')

	function openCreate(): void {
		selectedWarehouse.value = null
		selectedContractId.value = undefined
		selectedResponsibleUserId.value = undefined
		contractError.value = ''
		drawerMode.value = 'create'
		formState.value = { title: '', address: '' }
		selectedCoordinates.value = { latitude: null, longitude: null }
		saveError.value = ''
		drawerOpen.value = true
		void fetchContracts()
		void fetchUsers()
	}

	function editWarehouse(warehouse: Warehouse): void {
		selectedWarehouse.value = warehouse
		selectedContractId.value = warehouse.contractId ?? undefined
		selectedResponsibleUserId.value = warehouse.responsibleUserId
		contractError.value = ''
		drawerMode.value = 'edit'
		formState.value = {
			title: warehouse.title,
			address: warehouse.address,
		}
		selectedCoordinates.value = { latitude: warehouse.latitude, longitude: warehouse.longitude }
		saveError.value = ''
		drawerOpen.value = true
		void fetchContracts()
		void fetchUsers()
	}

	async function saveWarehouse(form: FormState): Promise<void> {
		if (saving.value || contractsLoading.value || contractsError.value) return
		if (!selectedContractId.value) {
			contractError.value = 'Выберите договор склада.'
			return
		}
		contractError.value = ''
		saving.value = true
		saveError.value = ''
		try {
			const data = {
				title: typeof form.title === 'string' ? form.title.trim() : '',
				description: selectedWarehouse.value?.description ?? null,
				contractId: selectedContractId.value,
				address: typeof form.address === 'string' ? form.address.trim() : '',
				latitude: selectedCoordinates.value.latitude,
				longitude: selectedCoordinates.value.longitude,
				responsibleUserId: selectedResponsibleUserId.value ?? '',
			}
			if (drawerMode.value === 'create') {
				await createWarehouse(client, data)
			} else if (selectedWarehouse.value) {
				await updateWarehouse(client, selectedWarehouse.value.id, data)
			}
			drawerOpen.value = false
			selectedWarehouse.value = null
			await grid.value?.refresh()
			apiSuccess('Мы сохранили склад')
		} catch (cause) {
			saveError.value = cause instanceof Error ? cause.message : 'Не удалось сохранить склад.'
		} finally {
			saving.value = false
		}
	}

	function onFieldSelect(name: string, item: { latitude?: unknown; longitude?: unknown } | undefined): void {
		if (name !== 'address') return
		selectedCoordinates.value = {
			latitude: coordinate(item?.latitude),
			longitude: coordinate(item?.longitude),
		}
	}

	function coordinate(value: unknown): string | null {
		if (typeof value !== 'string') return null
		const normalized = value.trim()
		return normalized === '' ? null : normalized
	}

	function confirmDelete(warehouse: Warehouse): void {
		warehouseToDelete.value = warehouse
		deleteError.value = ''
		deleteModalOpen.value = true
	}

	async function removeWarehouse(): Promise<void> {
		if (!warehouseToDelete.value || deleting.value) return
		deleting.value = true
		deleteError.value = ''
		try {
			await deleteWarehouse(client, warehouseToDelete.value.id)
			deleteModalOpen.value = false
			warehouseToDelete.value = null
			await grid.value?.refresh()
		} catch (cause) {
			deleteError.value = cause instanceof Error ? cause.message : 'Не удалось удалить склад.'
		} finally {
			deleting.value = false
		}
	}

	function rowActions(row: { original: Warehouse }): Record<string, unknown>[] {
		return [
			{ label: 'Редактировать', icon: 'i-lucide-pencil', onSelect: () => editWarehouse(row.original) },
			{ label: 'Удалить', icon: 'i-lucide-trash-2', color: 'error', onSelect: () => confirmDelete(row.original) },
		]
	}
</script>

<template>
	<section class="warehouses-page">
		<header class="warehouses-page__heading">
			<span class="warehouses-page__eyebrow">Склад</span>
			<h1>Склады</h1>
			<p>Места хранения материалов и их адреса.</p>
		</header>
		<ResourceGrid ref="grid" uri="/warehouses" :row-actions="rowActions" :with-selection="false" empty="Склады не найдены.">
			<template #title-cell="{ row }">
				<button type="button" class="warehouses-page__warehouse-link" @click="router.push({ name: 'warehouse-balances', params: { warehouseId: row.original.id } })">{{ row.original.title }}</button>
			</template>
			<template #actions>
				<UButton trailing-icon="i-lucide-plus" color="secondary" @click="openCreate">Создать склад</UButton>
			</template>
		</ResourceGrid>
		<div class="warehouses-page__note">
			<UIcon name="i-lucide-info" aria-hidden="true" />
			<span>Склады используются для хранения материалов и складских операций.</span>
		</div>

		<UDrawer v-model:open="drawerOpen" direction="right" :title="drawerTitle"
			:ui="{ overlay: 'z-[100]', content: 'cortex-grid-drawer z-[101]' }">
			<template #body>
				<DynamicForm v-if="drawerOpen" class="dynamic-form--drawer" :definition="formDefinition" :state="formState" :options-loader="addressOptionsLoader" :busy="saving" @submit="saveWarehouse" @field-select="onFieldSelect">
					<template #after-fields>
						<UFormField label="Договор" required :error="contractError || undefined">
							<USelect v-model="selectedContractId" :items="contractOptions" :ui="{ content: 'z-[110]' }" class="w-full"
								:disabled="saving || contractsLoading || !!contractsError" placeholder="Выберите договор"
								@update:model-value="contractError = ''" />
							<p v-if="contractsError" class="warehouses-page__message" role="alert">{{ contractsError }}</p>
							<UButton v-if="contractsError" variant="link" @click="fetchContracts">Повторить загрузку</UButton>
						</UFormField>
						<UFormField label="Ответственный" required>
							<USelect v-model="selectedResponsibleUserId" :items="userOptions" class="w-full" placeholder="Выберите пользователя" />
						</UFormField>
					</template>
					<template #actions="{ submit }">
						<div class="warehouses-page__actions">
							<UButton color="neutral" variant="outline" :disabled="saving" @click="drawerOpen = false">Отмена</UButton>
							<UButton :loading="saving" :disabled="contractsLoading || !!contractsError" @click="submit">{{ drawerMode === 'create' ? 'Создать склад' : 'Сохранить' }}</UButton>
						</div>
					</template>
				</DynamicForm>
				<p v-if="saveError" class="warehouses-page__message" role="alert">{{ saveError }}</p>
			</template>
		</UDrawer>

		<UModal v-model:open="deleteModalOpen" title="Удаление склада"
			:description="`Склад «${warehouseToDelete?.title ?? ''}» будет скрыт из списка.`">
			<template #body>
				<p v-if="deleteError" class="warehouses-page__message" role="alert">{{ deleteError }}</p>
			</template>
			<template #footer>
				<div class="warehouses-page__actions">
					<UButton color="neutral" variant="outline" :disabled="deleting" @click="deleteModalOpen = false">Отмена</UButton>
					<UButton color="error" :loading="deleting" @click="removeWarehouse">Удалить склад</UButton>
				</div>
			</template>
		</UModal>
	</section>
</template>

<style scoped lang="scss">
	.warehouses-page {
		display: grid;
		gap: 18px;
	}

	.warehouses-page__heading h1 {
		margin: 5px 0;
		font-size: 26px;
	}

	.warehouses-page__heading p {
		margin: 0;
		color: var(--cx-text-2);
		font-size: 13px;
	}

	.warehouses-page__eyebrow {
		color: var(--cx-green-ink);
		font: 11px var(--cx-font-mono);
		letter-spacing: .1em;
		text-transform: uppercase;
	}

	.warehouses-page__note {
		display: flex;
		align-items: center;
		gap: 9px;
		padding: 12px 14px;
		border: 1px solid var(--cx-border);
		border-radius: var(--cx-radius-md);
		background: var(--cx-surface-raised);
		color: var(--cx-text-2);
		font-size: 12px;
	}

	.warehouses-page__note :deep(svg) {
		flex: 0 0 auto;
		color: var(--cx-green-ink);
	}

	.warehouses-page__actions {
		display: flex;
		justify-content: flex-end;
		gap: 8px;
	}

	.warehouses-page__warehouse-link {
		padding: 0;
		border: 0;
		background: transparent;
		color: var(--cx-green-ink);
		cursor: pointer;
		font: inherit;
		text-align: left;
		text-decoration: underline;
		text-underline-offset: 2px;
	}

	.warehouses-page__message {
		margin: 12px 0 0;
		color: var(--cx-danger-ink, #b42318);
	}
</style>
