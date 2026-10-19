<script lang="ts" setup>
	import { computed, ref, watch } from 'vue'
	import { useRoute } from 'vue-router'
	import { isAppApiError, useApiClient } from '@/shared/api'
	import { GridTable, type GridTableColumn } from '@/shared/lib/grid/table'
	import DynamicForm from '@/shared/ui/DynamicForm.vue'
	import type { DynamicFormDefinition, FormState } from '@/shared/lib/dynamic-form/core'
	import { type ContractEstimateResource, type EstimatePosition, getContractEstimate, getEstimatePositions, updateEstimatePosition } from '../api'

	type PositionRow = EstimatePosition & { typeLabel: string }
	type LoadState = 'loading' | 'ready' | 'error'

	const route = useRoute()
	const client = useApiClient()
	const state = ref<LoadState>('loading')
	const error = ref('')
	const estimate = ref<ContractEstimateResource | null>(null)
	const positions = ref<EstimatePosition[]>([])
	const selected = ref<EstimatePosition | null>(null)
	const drawerOpen = ref(false)
	const formState = ref<FormState>({})
	const saveError = ref('')
	const saving = ref(false)

	const contractId = computed(() => String(route.params.contractId ?? ''))
	const contractNumber = computed(() => String(route.params.contractNumber ?? ''))
	const rows = computed<PositionRow[]>(() => positions.value.map(position => ({
		...position,
		typeLabel: ({ group: 'Группа', material: 'Товар', work: 'Работа' } as Record<string, string>)[position.type] ?? position.type,
	})))
	const columns: GridTableColumn<PositionRow>[] = [
		{ accessorKey: 'externalCode', label: 'Код', isSortable: false },
		{
			accessorKey: 'name',
			label: 'Позиция',
			isSortable: false,
			meta: {
				style: {
					th: { width: '220px', maxWidth: '220px' },
					td: { width: '220px', maxWidth: '220px', whiteSpace: 'normal', overflowWrap: 'anywhere' },
				},
			},
		},
		{ accessorKey: 'typeLabel', label: 'Тип', isSortable: false },
		{ accessorKey: 'unit', label: 'Ед.', isSortable: false },
		{ accessorKey: 'quantity', label: 'Количество', isSortable: false },
		{ accessorKey: 'materialTotal', label: 'Материалы', isSortable: false },
		{ accessorKey: 'workUnitPrice', label: 'СМР', isSortable: false },
		{ accessorKey: 'workTotal', label: 'Работы', isSortable: false },
		{ accessorKey: 'total', label: 'Итого', isSortable: false },
	]
	const formDefinition = computed<DynamicFormDefinition>(() => {
		const fields = [
			{ name: 'name', widget: 'text', label: 'Наименование', placeholder: 'Введите наименование' }
		]
		if (selected.value?.type === 'material') {
			fields.push({ name: 'unit', widget: 'text', label: 'Единица измерения', placeholder: 'Например, шт.' })
			fields.push({ name: 'materialUnitPrice', widget: 'number', label: 'Цена товара', placeholder: '' })
			fields.push({ name: 'quantity', widget: 'number', label: 'Количество', placeholder: '' })
		}
		if (selected.value?.type === 'work') {
			fields.push({ name: 'unit', widget: 'text', label: 'Единица измерения', placeholder: 'Например, шт.' })
			fields.push({ name: 'materialUnitPrice', widget: 'number', label: 'Цена работ', placeholder: '' })
			fields.push({ name: 'workUnitPrice', widget: 'number', label: 'СМР', placeholder: '' })
		}
		fields.push({ name: 'note', widget: 'textarea', label: 'Примечание', placeholder: '' })
		return {
			version: 1,
			schema: {
				type: 'object',
				required: ['name'],
				properties: {
					name: { type: 'string', minLength: 1, maxLength: 2000 },
					unit: { type: ['string', 'null'], maxLength: 100 },
					quantity: { type: ['number', 'null'], minimum: 0 },
					materialUnitPrice: { type: ['number', 'null'], minimum: 0 },
					workUnitPrice: { type: ['number', 'null'], minimum: 0 },
					note: { type: ['string', 'null'] },
				},
			},
			ui: { fields },
		}
	})

	watch(() => contractId.value, () => void loadEstimate(), { immediate: true })

	async function loadEstimate(): Promise<void> {
		state.value = 'loading'
		error.value = ''
		try {
			estimate.value = await getContractEstimate(client, contractId.value)
			positions.value = await getEstimatePositions(client, estimate.value.currentVersionId)
			state.value = 'ready'
		} catch (cause) {
			state.value = 'error'
			error.value = cause instanceof Error ? cause.message : 'Не удалось загрузить строки сметы.'
		}
	}

	function rowActions(row: { original: PositionRow }): Record<string, unknown>[] {
		return [{ label: 'Редактировать', icon: 'i-lucide-pencil', onSelect: () => editPosition(row.original) }]
	}

	function rowStyle(row: { original: PositionRow }): Record<string, string> {
		if (row.original.type === 'group') {
			return { backgroundColor: 'color-mix(in srgb, var(--cx-green-ink) 12%, var(--cx-surface-raised))' }
		}
		if (row.original.type === 'work') {
			return { backgroundColor: 'color-mix(in srgb, var(--cx-green-ink) 4%, var(--cx-surface-raised))' }
		}
		return {}
	}

	function editPosition(position: EstimatePosition): void {
		selected.value = position
		formState.value = {
			name: position.name,
			unit: position.unit ?? '',
			quantity: position.quantity === null ? null : Number(position.quantity),
			materialUnitPrice: position.materialUnitPrice === null ? null : Number(position.materialUnitPrice),
			workUnitPrice: position.workUnitPrice === null ? null : Number(position.workUnitPrice),
			note: position.note ?? '',
		}
		saveError.value = ''
		drawerOpen.value = true
	}

	async function savePosition(data: FormState): Promise<void> {
		if (!selected.value) return
		saving.value = true
		saveError.value = ''
		try {
			const updated = await updateEstimatePosition(client, selected.value, {
				name: String(data.name ?? '').trim(),
				unit: nullableString(data.unit),
				quantity: nullableDecimal(data.quantity, 4),
				materialUnitPrice: nullableDecimal(data.materialUnitPrice, 2),
				workUnitPrice: nullableDecimal(data.workUnitPrice, 2),
				note: nullableString(data.note),
			})
			positions.value = await getEstimatePositions(client, updated.versionId)
			drawerOpen.value = false
		} catch (cause) {
			saveError.value = isAppApiError(cause) && cause.type === 'forbidden'
				? 'У вашей учётной записи нет права редактировать сметы.'
				: cause instanceof Error ? cause.message : 'Не удалось сохранить изменения.'
		} finally {
			saving.value = false
		}
	}

	function nullableString(value: FormState[string]): string | null {
		const normalized = typeof value === 'string' ? value.trim() : ''
		return normalized || null
	}

	function nullableDecimal(value: FormState[string], scale: number): string | null {
		if (typeof value !== 'number' || !Number.isFinite(value)) return null
		return value.toFixed(scale)
	}
</script>

<template>
	<section class="estimate-detail">
		<header class="estimate-detail__heading">
			<div><span class="estimate-detail__eyebrow">Смета договора</span><h1>Договор {{ contractNumber }}</h1><p v-if="estimate">Версия
				{{ estimate.currentVersionNumber }} · {{ estimate.name }}</p></div>
			<UButton icon="i-lucide-refresh-cw" color="neutral" variant="outline" @click="loadEstimate">Обновить</UButton>
		</header>
		<div v-if="state === 'loading'" class="estimate-detail__loading">
			<USkeleton class="h-12 w-full" />
			<USkeleton class="h-96 w-full" />
		</div>
		<div v-else-if="state === 'error'" class="estimate-detail__state" role="alert">
			<UIcon name="i-lucide-circle-alert" />
			<span>{{ error }}</span>
			<UButton color="neutral" variant="outline" @click="loadEstimate">Повторить</UButton>
		</div>
		<GridTable v-else name="estimate-positions" :data="rows" :columns="columns" :row-actions="rowActions" :row-style="rowStyle" cell-class="p-2" empty="В опубликованной версии нет строк." />

		<UDrawer v-model:open="drawerOpen" direction="right" title="Редактирование позиции" description="Изменения сохраняются в текущей опубликованной версии." :ui="{ content: 'estimate-edit-drawer' }">
			<template #body>
				<div v-if="selected" class="estimate-detail__form">
					<p class="estimate-detail__code">
						{{ selected.externalCode }} ·
						{{ selected.type === 'material' ? 'Товар' : selected.type === 'work' ? 'Работа' : 'Группа' }}
					</p>
					<DynamicForm :definition="formDefinition" :state="formState" :busy="saving" submit-label="Сохранить изменения" @submit="savePosition">
						<template #actions="{ submit }">
							<div class="estimate-detail__actions">
								<UButton color="neutral" variant="outline" :disabled="saving" @click="drawerOpen = false">Отмена</UButton>
								<UButton :loading="saving" @click="submit">Сохранить</UButton>
							</div>
						</template>
					</DynamicForm>
					<p v-if="saveError" class="estimate-detail__error" role="alert">{{ saveError }}</p>
				</div>
			</template>
		</UDrawer>
	</section>
</template>

<style lang="scss" scoped>
	.estimate-detail {
		display: grid;
		gap: 18px;
	}

	.estimate-detail__heading {
		display: flex;
		justify-content: space-between;
		align-items: flex-start;
		gap: 16px;
	}

	.estimate-detail__heading h1 {
		margin: 5px 0;
		font-size: 26px;
	}

	.estimate-detail__heading p {
		margin: 0;
		color: var(--cx-text-2);
		font-size: 13px;
	}

	.estimate-detail__eyebrow {
		color: var(--cx-green-ink);
		font: 11px var(--cx-font-mono);
		letter-spacing: .1em;
		text-transform: uppercase;
	}

	.estimate-detail__loading {
		display: grid;
		gap: 10px;
	}

	.estimate-detail__state {
		display: flex;
		align-items: center;
		gap: 12px;
		padding: 16px;
		border: 1px solid var(--cx-border);
		border-radius: var(--cx-radius-lg);
		background: var(--cx-surface-raised);
	}

	.estimate-detail__state span {
		flex: 1;
		color: var(--cx-text-2);
	}

	.estimate-detail__form {
		display: grid;
		gap: 16px;
	}

	.estimate-detail__code {
		margin: 0;
		color: var(--cx-text-2);
		font: 12px var(--cx-font-mono);
	}

	.estimate-detail__actions {
		display: flex;
		justify-content: flex-end;
		gap: 8px;
	}

	.estimate-detail__error {
		margin: 0;
		color: var(--cx-danger, #d44);
		font-size: 12px;
	}

	:global(.estimate-edit-drawer) {
		width: min(520px, 100vw);
		max-width: none;
	}

	@media (max-width: 700px) {
		.estimate-detail__heading {
			flex-direction: column;
		}
	}
</style>
