<script setup lang="ts">
	import { computed, ref, watch } from 'vue'
	import { useRoute } from 'vue-router'
	import { isAppApiError, useApiClient } from '@/shared/api'
	import type { DynamicFormDefinition, FormState } from '@/shared/lib/dynamic-form/core'
	import DynamicForm from '@/shared/ui/DynamicForm.vue'
	import type { ContractResource } from '../../projects/api'
	import { type ContractEstimateResource, type EstimatePosition, getContractEstimate, getEstimatePositions, updateEstimatePosition } from '../api'
	import EstimateImportDrawer from '../ui/EstimateImportDrawer.vue'

	type PositionKind = 'sections' | 'works' | 'all'
	type TreeRow = { position: EstimatePosition; depth: number; hasChildren: boolean }

	const route = useRoute()
	const client = useApiClient()
	const contractId = computed(() => String(route.params.contractId ?? ''))
	const contractNumber = computed(() => String(route.params.contractNumber ?? ''))
	const contract = ref<ContractResource | null>(null)
	const estimate = ref<ContractEstimateResource | null>(null)
	const positions = ref<EstimatePosition[]>([])
	const loading = ref(true)
	const error = ref('')
	const search = ref('')
	const kind = ref<PositionKind>('all')
	const sectionId = ref<number | null>(null)
	const selectedId = ref<number | null>(null)
	const collapsed = ref<number[]>([])
	const drawerOpen = ref(false)
	const importOpen = ref(false)
	const formState = ref<FormState>({})
	const saving = ref(false)
	const saveError = ref('')

	const sorted = computed(() => [...positions.value].sort((a, b) => a.sortOrder - b.sortOrder || a.id - b.id))
	const positionById = computed(() => new Map(sorted.value.map(position => [position.id, position])))
	const childrenByParent = computed(() => {
		const children = new Map<number | null, EstimatePosition[]>()
		for (const position of sorted.value) {
			const parentId = position.parentId !== null && positionById.value.has(position.parentId) ? position.parentId : null
			const siblings = children.get(parentId) ?? []
			siblings.push(position)
			children.set(parentId, siblings)
		}
		return children
	})
	const sections = computed(() => (childrenByParent.value.get(null) ?? []).filter(position => position.type === 'group'))
	const selected = computed(() => selectedId.value === null ? null : positionById.value.get(selectedId.value) ?? null)
	const counts = computed(() => ({
		groups: positions.value.filter(position => position.type === 'group').length,
		works: positions.value.filter(position => position.type === 'work').length,
		materials: positions.value.filter(position => position.type === 'material').length,
	}))
	const query = computed(() => search.value.trim().toLocaleLowerCase('ru-RU'))
	const visibleRows = computed<TreeRow[]>(() => {
		const rows: TreeRow[] = []
		const matches = (position: EstimatePosition): boolean => {
			if (!query.value) return true
			return `${position.externalCode} ${position.name}`.toLocaleLowerCase('ru-RU').includes(query.value)
		}
		const subtreeMatches = (position: EstimatePosition): boolean => matches(position)
			|| (childrenByParent.value.get(position.id) ?? []).some(subtreeMatches)
		const visit = (position: EstimatePosition, depth: number): void => {
			const children = childrenByParent.value.get(position.id) ?? []
			if (query.value && !subtreeMatches(position)) return
			if (kind.value === 'all' || kind.value === 'sections' && position.type === 'group'
				|| kind.value === 'works' && position.type === 'work') {
				rows.push({ position, depth, hasChildren: children.length > 0 })
			}
			if (!query.value && kind.value !== 'works' && collapsed.value.includes(position.id)) return
			for (const child of children) visit(child, depth + 1)
		}
		const roots = sectionId.value === null
			? childrenByParent.value.get(null) ?? []
			: positionById.value.get(sectionId.value)
				? [positionById.value.get(sectionId.value)!]
				: []
		for (const root of roots) visit(root, 0)
		return rows
	})
	const formDefinition = computed<DynamicFormDefinition>(() => {
		const fields: DynamicFormDefinition['ui']['fields'] = [
			{ name: 'name', widget: 'text', label: 'Наименование', placeholder: 'Введите наименование' },
			{ name: 'unit', widget: 'text', label: 'Единица измерения', placeholder: 'Например, шт.' },
			{ name: 'quantity', widget: 'number', label: 'Количество' },
			{ name: 'materialUnitPrice', widget: 'number', label: selected.value?.type === 'work' ? 'Цена работ' : 'Цена товара' },
		]
		if (selected.value?.type === 'work') fields.push({ name: 'workUnitPrice', widget: 'number', label: 'СМР' })
		fields.push({ name: 'note', widget: 'textarea', label: 'Примечание' })
		return {
			version: 1,
			schema: {
				type: 'object', required: ['name'], properties: {
					name: { type: 'string', minLength: 1, maxLength: 2000, pattern: '\\S' },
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

	watch(contractId, () => void loadEstimate(), { immediate: true })

	async function loadEstimate(): Promise<void> {
		loading.value = true
		error.value = ''
		try {
			const [loadedContract, loadedEstimate] = await Promise.all([
				client.get<ContractResource>(`/contracts/${contractId.value}`),
				getContractEstimate(client, contractId.value),
			])
			contract.value = loadedContract
			estimate.value = loadedEstimate
			positions.value = await getEstimatePositions(client, loadedEstimate.currentVersionId)
			sectionId.value = sections.value[0]?.id ?? null
			selectedId.value = visibleRows.value.find(row => row.position.type === 'work' || row.position.type === 'material')?.position.id ?? null
		} catch (cause) {
			error.value = cause instanceof Error ? cause.message : 'Не удалось загрузить смету.'
		} finally {
			loading.value = false
		}
	}

	function toggleGroup(id: number): void {
		collapsed.value = collapsed.value.includes(id) ? collapsed.value.filter(value => value !== id) : [...collapsed.value, id]
	}

	function formatNumber(value: string | null, maximumFractionDigits = 2): string {
		if (value === null) return '—'
		const number = Number(value)
		return Number.isFinite(number)
			? new Intl.NumberFormat('ru-RU', { maximumFractionDigits }).format(number) : value
	}

	function formatDate(value: string): string {
		return new Intl.DateTimeFormat('ru-RU', { dateStyle: 'medium' }).format(new Date(value))
	}

	function editPosition(): void {
		const position = selected.value
		if (!position || position.type === 'group') return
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

	function nullableString(value: FormState[string]): string | null {
		const normalized = typeof value === 'string' ? value.trim() : ''
		return normalized || null
	}

	function nullableDecimal(value: FormState[string], scale: number): string | null {
		return typeof value === 'number' && Number.isFinite(value) ? value.toFixed(scale) : null
	}

	async function savePosition(data: FormState): Promise<void> {
		const position = selected.value
		if (!position || saving.value) return
		saving.value = true
		saveError.value = ''
		try {
			const updated = await updateEstimatePosition(client, position, {
				name: String(data.name ?? '').trim(),
				unit: nullableString(data.unit),
				quantity: nullableDecimal(data.quantity, 4),
				materialUnitPrice: nullableDecimal(data.materialUnitPrice, 2),
				workUnitPrice: position.type === 'work' ? nullableDecimal(data.workUnitPrice, 2) : position.workUnitPrice,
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
</script>

<template>
	<section class="estimate-grouped">
		<header class="estimate-grouped__heading">
			<div>
				<span class="estimate-grouped__eyebrow">Смета договора</span>
				<h1>Договор № {{ contractNumber }}</h1>
				<p v-if="contract">{{ contract.customerTitle }}<span v-if="contract.description"> · {{ contract.description }}</span></p>
			</div>
			<div class="estimate-grouped__heading-actions">
				<UButton icon="i-lucide-refresh-cw" color="neutral" variant="outline" :loading="loading" @click="loadEstimate">Обновить</UButton>
				<UButton icon="i-lucide-upload" @click="importOpen = true">Импортировать смету</UButton>
			</div>
		</header>
		<div v-if="loading" class="estimate-grouped__loading" aria-label="Загрузка сметы">
			<USkeleton class="h-24 w-full" /><USkeleton class="h-96 w-full" />
		</div>
		<div v-else-if="error" class="estimate-grouped__state" role="alert">
			<UIcon name="i-lucide-circle-alert" /><span>{{ error }}</span>
			<UButton color="neutral" variant="outline" @click="loadEstimate">Повторить</UButton>
		</div>
		<div v-else class="estimate-grouped__card">
			<div class="estimate-grouped__summary">
				<div class="estimate-grouped__summary-title">
					<h2>{{ estimate?.name || 'Смета договора' }}</h2>
					<span class="estimate-grouped__version">Версия {{ estimate?.currentVersionNumber }}</span>
					<span class="estimate-grouped__date">Опубликована {{ estimate ? formatDate(estimate.currentVersionCreatedAt) : '—' }}</span>
				</div>
				<div class="estimate-grouped__stats">
					<div><span>Группы</span><strong>{{ counts.groups }}</strong></div>
					<div><span>Работы</span><strong>{{ counts.works }}</strong></div>
					<div><span>Товары</span><strong>{{ counts.materials }}</strong></div>
				</div>
			</div>
			<div class="estimate-grouped__workspace">
				<aside class="estimate-grouped__sections" aria-label="Разделы сметы">
					<h3>Разделы</h3>
					<button class="estimate-grouped__section" :class="{ 'estimate-grouped__section--active': sectionId === null }" type="button" @click="sectionId = null">
						Все разделы
					</button>
					<button v-for="section in sections" :key="section.id" class="estimate-grouped__section"
						:class="{ 'estimate-grouped__section--active': sectionId === section.id }" type="button" @click="sectionId = section.id">
						<span>{{ section.externalCode }}</span><span>{{ section.name }}</span>
					</button>
				</aside>
				<div class="estimate-grouped__center">
					<div class="estimate-grouped__tools">
						<label class="estimate-grouped__search"><UIcon name="i-lucide-search" aria-hidden="true" />
							<input v-model="search" type="search" placeholder="Поиск по позициям" aria-label="Поиск по позициям" />
						</label>
						<div class="estimate-grouped__tabs" aria-label="Типы позиций">
							<button v-for="tab in [{ id: 'sections', label: 'Разделы' }, { id: 'works', label: 'Работы' }, { id: 'all', label: 'Все позиции' }] as const"
								:key="tab.id" type="button" :class="{ 'estimate-grouped__tab--active': kind === tab.id }" :aria-pressed="kind === tab.id" @click="kind = tab.id">{{ tab.label }}</button>
						</div>
					</div>
					<div class="estimate-grouped__table-scroll">
						<table class="estimate-grouped__table">
							<thead><tr><th>№</th><th>Позиция</th><th>Ед.</th><th>Количество</th><th>Сумма, ₽</th></tr></thead>
							<tbody>
								<tr v-for="row in visibleRows" :key="row.position.id" :class="{
									'estimate-grouped__row--group': row.position.type === 'group',
									'estimate-grouped__row--work': row.position.type === 'work',
									'estimate-grouped__row--selected': selectedId === row.position.id,
								}">
									<td class="estimate-grouped__code">
										<button v-if="row.hasChildren" type="button" class="estimate-grouped__collapse" :aria-label="collapsed.includes(row.position.id) ? 'Развернуть группу' : 'Свернуть группу'" @click="toggleGroup(row.position.id)">
											<UIcon :name="collapsed.includes(row.position.id) ? 'i-lucide-chevron-right' : 'i-lucide-chevron-down'" />
										</button>
										<span>{{ row.position.externalCode }}</span>
									</td>
									<td><button type="button" class="estimate-grouped__position" :style="{ paddingLeft: `${row.depth * 18}px` }" @click="selectedId = row.position.id">{{ row.position.name }}</button></td>
									<td>{{ row.position.unit || '—' }}</td>
									<td>{{ formatNumber(row.position.quantity, 4) }}</td>
									<td class="estimate-grouped__money">{{ formatNumber(row.position.total) }}</td>
								</tr>
								<tr v-if="visibleRows.length === 0"><td colspan="5" class="estimate-grouped__empty">Позиции не найдены.</td></tr>
							</tbody>
						</table>
					</div>
				</div>
				<aside class="estimate-grouped__properties" aria-label="Свойства позиции">
					<h3>Свойства позиции</h3>
					<template v-if="selected">
						<p class="estimate-grouped__selected-code">{{ selected.externalCode }} · {{ selected.type === 'group' ? 'Группа' : selected.type === 'work' ? 'Работа' : 'Товар' }}</p>
						<dl>
							<div><dt>Наименование</dt><dd>{{ selected.name }}</dd></div>
							<div><dt>Единица измерения</dt><dd>{{ selected.unit || '—' }}</dd></div>
							<div><dt>Количество</dt><dd>{{ formatNumber(selected.quantity, 4) }}</dd></div>
							<div><dt>Сумма</dt><dd>{{ selected.total === null ? '—' : `${formatNumber(selected.total)} ₽` }}</dd></div>
							<div><dt>Примечание</dt><dd>{{ selected.note || '—' }}</dd></div>
						</dl>
						<UButton v-if="selected.type !== 'group'" icon="i-lucide-pencil" color="neutral" variant="outline" block @click="editPosition">Изменить позицию</UButton>
					</template>
					<p v-else class="estimate-grouped__selected-code">Выберите позицию в таблице.</p>
				</aside>
			</div>
		</div>
		<UDrawer v-model:open="drawerOpen" direction="right" title="Редактирование позиции" description="Изменения сохраняются в текущей опубликованной версии." :ui="{ content: 'estimate-grouped-drawer' }">
			<template #body>
				<div v-if="selected" class="estimate-grouped__form">
					<p class="estimate-grouped__selected-code">{{ selected.externalCode }} · {{ selected.type === 'work' ? 'Работа' : 'Товар' }}</p>
					<DynamicForm :definition="formDefinition" :state="formState" :busy="saving" @submit="savePosition">
						<template #actions="{ submit }">
							<div class="estimate-grouped__form-actions">
								<UButton color="neutral" variant="outline" :disabled="saving" @click="drawerOpen = false">Отмена</UButton>
								<UButton :loading="saving" @click="submit">Сохранить</UButton>
							</div>
						</template>
					</DynamicForm>
					<p v-if="saveError" class="estimate-grouped__save-error" role="alert">{{ saveError }}</p>
				</div>
			</template>
		</UDrawer>
		<EstimateImportDrawer v-model:open="importOpen" :contract-id="contractId" :contract-number="contractNumber" @published="loadEstimate" />
	</section>
</template>

<style scoped lang="scss">
	.estimate-grouped { display: grid; gap: 18px; min-width: 0; }
	.estimate-grouped__heading { display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; }
	.estimate-grouped__heading-actions { display: flex; align-items: center; gap: 8px; }
	.estimate-grouped__heading h1 { margin: 5px 0; font-size: 26px; }
	.estimate-grouped__heading p { margin: 0; color: var(--cx-text-2); font-size: 13px; }
	.estimate-grouped__eyebrow { color: var(--cx-green-ink); font: 11px var(--cx-font-mono); letter-spacing: .1em; text-transform: uppercase; }
	.estimate-grouped__loading { display: grid; gap: 10px; }
	.estimate-grouped__state { display: flex; align-items: center; gap: 12px; padding: 16px; border: 1px solid var(--cx-border); border-radius: var(--cx-radius-lg); background: var(--cx-surface-raised); }
	.estimate-grouped__state span { flex: 1; }
	.estimate-grouped__card { min-width: 0; overflow: hidden; border: 1px solid var(--cx-border); border-radius: var(--cx-radius-lg); background: var(--cx-surface-raised); }
	.estimate-grouped__summary { padding: 18px; }
	.estimate-grouped__summary-title { display: flex; align-items: center; flex-wrap: wrap; gap: 10px 16px; }
	.estimate-grouped__summary-title h2 { margin: 0; font-size: 20px; }
	.estimate-grouped__version { padding: 5px 9px; border-radius: 5px; background: color-mix(in srgb, var(--cx-green-ink) 12%, var(--cx-surface-raised)); color: var(--cx-green-ink); font-size: 12px; }
	.estimate-grouped__date { color: var(--cx-text-2); font-size: 12px; }
	.estimate-grouped__stats { display: grid; grid-template-columns: repeat(3, 1fr); margin-top: 16px; padding: 12px; border: 1px solid var(--cx-border); border-radius: var(--cx-radius-md); background: var(--cx-surface); }
	.estimate-grouped__stats div { display: grid; justify-items: center; gap: 2px; border-right: 1px solid var(--cx-border); }
	.estimate-grouped__stats div:last-child { border: 0; }
	.estimate-grouped__stats span { color: var(--cx-text-2); font-size: 12px; }
	.estimate-grouped__stats strong { font-size: 19px; }
	.estimate-grouped__workspace { display: grid; grid-template-columns: minmax(180px, 20%) minmax(0, 1fr) minmax(220px, 22%); border-top: 1px solid var(--cx-border); min-height: 500px; }
	.estimate-grouped__sections, .estimate-grouped__properties { min-width: 0; padding: 16px 10px; }
	.estimate-grouped__sections { border-right: 1px solid var(--cx-border); }
	.estimate-grouped__properties { display: flex; flex-direction: column; gap: 16px; border-left: 1px solid var(--cx-border); padding-inline: 18px; }
	.estimate-grouped__sections h3, .estimate-grouped__properties h3 { margin: 0 8px 16px; font-size: 15px; }
	.estimate-grouped__properties h3 { margin-inline: 0; margin-bottom: 0; }
	.estimate-grouped__section { display: flex; align-items: baseline; gap: 12px; width: 100%; padding: 12px; border: 0; border-left: 3px solid transparent; border-radius: 4px; background: transparent; color: var(--cx-text); text-align: left; font-size: 12px; cursor: pointer; }
	.estimate-grouped__section:hover { background: var(--cx-surface); }
	.estimate-grouped__section--active { border-left-color: var(--cx-green-ink); background: color-mix(in srgb, var(--cx-green-ink) 11%, var(--cx-surface-raised)); }
	.estimate-grouped__center { min-width: 0; padding: 12px 8px; }
	.estimate-grouped__tools { display: flex; gap: 10px; align-items: center; margin-bottom: 12px; }
	.estimate-grouped__search { display: flex; align-items: center; gap: 8px; flex: 1; min-width: 130px; padding: 9px 10px; border: 1px solid var(--cx-border); border-radius: var(--cx-radius-md); color: var(--cx-text-2); }
	.estimate-grouped__search input { width: 100%; border: 0; outline: 0; background: transparent; color: var(--cx-text); font: inherit; font-size: 12px; }
	.estimate-grouped__tabs { display: flex; flex: none; border: 1px solid var(--cx-border); border-radius: var(--cx-radius-md); overflow: hidden; }
	.estimate-grouped__tabs button { padding: 9px 11px; border: 0; border-right: 1px solid var(--cx-border); background: transparent; color: var(--cx-text-2); font-size: 12px; cursor: pointer; }
	.estimate-grouped__tabs button:last-child { border: 0; }
	.estimate-grouped__tabs .estimate-grouped__tab--active { background: var(--cx-green-ink); color: white; }
	.estimate-grouped__table-scroll { overflow-x: auto; }
	.estimate-grouped__table { width: 100%; border-collapse: collapse; font-size: 12px; }
	.estimate-grouped__table th, .estimate-grouped__table td { padding: 12px 10px; border: 1px solid var(--cx-border); text-align: left; vertical-align: top; }
	.estimate-grouped__table th { background: var(--cx-surface); color: var(--cx-text-2); font-weight: 500; white-space: nowrap; }
	.estimate-grouped__table th:last-child, .estimate-grouped__money { text-align: right; white-space: nowrap; }
	.estimate-grouped__row--group { background: color-mix(in srgb, var(--cx-green-ink) 8%, var(--cx-surface-raised)); font-weight: 600; }
	.estimate-grouped__row--work { background: color-mix(in srgb, var(--cx-green-ink) 3%, var(--cx-surface-raised)); }
	.estimate-grouped__row--selected { box-shadow: inset 3px 0 var(--cx-green-ink); background: color-mix(in srgb, var(--cx-green-ink) 13%, var(--cx-surface-raised)); }
	.estimate-grouped__code { white-space: nowrap; }
	.estimate-grouped__collapse { padding: 0; margin-right: 5px; border: 0; background: transparent; color: var(--cx-text); cursor: pointer; }
	.estimate-grouped__position { width: 100%; padding-block: 0; border: 0; background: transparent; color: inherit; text-align: left; cursor: pointer; font: inherit; }
	.estimate-grouped__position:hover { color: var(--cx-green-ink); }
	.estimate-grouped__empty { padding: 24px !important; color: var(--cx-text-2); text-align: center !important; }
	.estimate-grouped__selected-code { margin: -12px 0 0; color: var(--cx-text-2); font-size: 12px; }
	.estimate-grouped__properties dl { display: grid; gap: 18px; flex: 1; margin: 0; }
	.estimate-grouped__properties dl div { display: grid; gap: 5px; align-content: start; }
	.estimate-grouped__properties dt { color: var(--cx-text-2); font-size: 12px; }
	.estimate-grouped__properties dd { margin: 0; overflow-wrap: anywhere; font-size: 13px; }
	.estimate-grouped__form { display: grid; gap: 16px; }
	.estimate-grouped__form .estimate-grouped__selected-code { margin: 0; }
	.estimate-grouped__form-actions { display: flex; justify-content: flex-end; gap: 8px; margin-top: 18px; }
	.estimate-grouped__save-error { margin: 0; color: var(--cx-danger-ink, #b42318); font-size: 12px; }
	:global(.estimate-grouped-drawer) { width: min(520px, 100vw); max-width: none; }
	@media (max-width: 1180px) { .estimate-grouped__workspace { grid-template-columns: minmax(170px, 24%) minmax(0, 1fr); } .estimate-grouped__properties { grid-column: 1 / -1; border-left: 0; border-top: 1px solid var(--cx-border); } }
	@media (max-width: 700px) { .estimate-grouped__heading, .estimate-grouped__tools { flex-direction: column; align-items: stretch; } .estimate-grouped__heading-actions { flex-wrap: wrap; } .estimate-grouped__workspace { display: block; } .estimate-grouped__sections { border-right: 0; border-bottom: 1px solid var(--cx-border); max-height: 180px; overflow: auto; } .estimate-grouped__search { flex: none; } .estimate-grouped__tabs { width: 100%; } .estimate-grouped__tabs button { flex: 1; } }
</style>
