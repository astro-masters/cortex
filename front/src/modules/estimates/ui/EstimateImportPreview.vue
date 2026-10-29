<script lang="ts" setup>
	import { computed, ref, watch } from 'vue'
	import DynamicForm from '@/shared/ui/DynamicForm.vue'
	import type { DynamicFormDefinition, FormState } from '@/shared/lib/dynamic-form/core'
	import type { EstimateImportIssue, EstimateImportResource, EstimateImportRow } from '../api'

	const props = defineProps<{
		importResource: EstimateImportResource
		rows: EstimateImportRow[]
		issues: EstimateImportIssue[]
		busy?: boolean
		saveRow: (row: EstimateImportRow, data: Record<string, unknown>) => Promise<void>
	}>()
	const selected = ref<EstimateImportRow | null>(null)
	const drawerOpen = ref(false)
	const saving = ref(false)
	const saveError = ref('')
	const formState = ref<FormState>({})
	const formDefinition = computed<DynamicFormDefinition>(() => {
		const fields: DynamicFormDefinition['ui']['fields'] = [
			{ name: 'externalCode', widget: 'text', label: 'Код' },
			{ name: 'name', widget: 'text', label: 'Наименование' },
		]
		if (selected.value?.type !== 'group') fields.push(
			{ name: 'parentId', widget: 'select', label: selected.value?.type === 'work' ? 'Группа' : 'Работа', items: props.rows.filter(row => row.type === (selected.value?.type === 'work' ? 'group' : 'work') && row.sortOrder < (selected.value?.sortOrder ?? 0)).map(row => ({ id: String(row.id), title: `${row.externalCode} · ${row.name}` })) },
			{ name: 'unit', widget: 'text', label: 'Единица измерения' },
			{ name: 'quantity', widget: 'number', label: 'Количество' },
			{ name: 'materialUnitPrice', widget: 'number', label: selected.value?.type === 'work' ? 'Цена работ' : 'Цена материала' },
		)
		if (selected.value?.type === 'work') fields.push({ name: 'workUnitPrice', widget: 'number', label: 'Цена СМР' })
		if (selected.value?.type === 'material') fields.push(
			{ name: 'accountMethod', widget: 'text', label: 'Способ учёта' },
			{ name: 'metricRate', widget: 'number', label: 'Норма расхода' },
			{ name: 'isNominalMaterial', widget: 'checkbox', label: 'Ном. мат.' },
		)
		fields.push({ name: 'note', widget: 'textarea', label: 'Примечание' })
		return { version: 1, schema: { type: 'object', required: ['externalCode', 'name'], properties: {
			externalCode: { type: 'string', minLength: 1, maxLength: 100 }, name: { type: 'string', minLength: 1, maxLength: 2000 },
			parentId: { type: ['string', 'null'] }, unit: { type: ['string', 'null'], maxLength: 100 }, quantity: { type: ['number', 'null'], minimum: 0 },
			materialUnitPrice: { type: ['number', 'null'], minimum: 0 }, workUnitPrice: { type: ['number', 'null'], minimum: 0 },
			accountMethod: { type: ['string', 'null'], maxLength: 100 }, isNominalMaterial: { type: 'boolean' }, metricRate: { type: ['number', 'null'], minimum: 0 }, note: { type: ['string', 'null'] },
		} }, ui: { fields } }
	})
	function editRow(row: EstimateImportRow): void {
		if (props.importResource.state !== 'preview_ready') return
		selected.value = row
		formState.value = { externalCode: row.externalCode, name: row.name, parentId: row.parentId === null ? null : String(row.parentId), unit: row.unit ?? '', quantity: row.quantity === null ? null : Number(row.quantity), materialUnitPrice: row.materialUnitPrice === null ? null : Number(row.materialUnitPrice), workUnitPrice: row.workUnitPrice === null ? null : Number(row.workUnitPrice), accountMethod: row.accountMethod ?? '', isNominalMaterial: row.isNominalMaterial, metricRate: row.metricRate === null ? null : Number(row.metricRate), note: row.note ?? '' }
		saveError.value = ''
		drawerOpen.value = true
	}
	async function save(data: FormState): Promise<void> {
		if (!selected.value) return
		saving.value = true
		saveError.value = ''
		try {
			const decimal = (value: unknown) => value === null || value === undefined || value === '' ? null : String(value)
			await props.saveRow(selected.value, { externalCode: String(data.externalCode ?? '').trim(), name: String(data.name ?? '').trim(), parentId: data.parentId == null ? null : String(data.parentId), unit: String(data.unit ?? '').trim() || null, quantity: decimal(data.quantity), materialUnitPrice: decimal(data.materialUnitPrice), workUnitPrice: decimal(data.workUnitPrice), accountMethod: String(data.accountMethod ?? '').trim() || null, metricRate: decimal(data.metricRate), note: String(data.note ?? '').trim() || null, isNominalMaterial: Boolean(data.isNominalMaterial) })
			drawerOpen.value = false
		} catch (cause) { saveError.value = cause instanceof Error ? cause.message : 'Не удалось сохранить строку.' }
		finally { saving.value = false }
	}
	const pageSize = 100
	const page = ref(1)
	const pages = computed(() => Math.max(1, Math.ceil(props.rows.length / pageSize)))
	const visibleRows = computed(() => props.rows.slice((page.value - 1) * pageSize, page.value * pageSize))
	const rowDepth = computed(() => {
		const depths = new Map<number, number>()
		for (const row of props.rows) {
			depths.set(row.id, row.parentId === null ? 0 : Math.min(6, (depths.get(row.parentId) ?? 0) + 1))
		}
		return depths
	})
	const issueMessages: Record<string, string> = {
		catalog_metric_rate_required: 'Для товара не задана норма расхода.',
		catalog_metric_rate_conflict: 'Норма расхода отличается от каталога.',
		catalog_product_unit_conflict: 'Единица измерения товара не совпадает с каталогом.',
		catalog_product_deleted: 'Товар каталога удалён.',
		catalog_unit_unknown: 'Единица измерения отсутствует в каталоге.',
		estimate_row_invalid: 'Строка не прошла проверку структуры.',
		estimate_import_required_value_missing: 'Укажите код и наименование.',
		estimate_import_external_code_duplicate: 'Код строки повторяется.',
		estimate_import_parent_not_found: 'Выберите родительскую группу или работу.',
		estimate_import_decimal_required: 'Укажите число.',
		estimate_import_decimal_negative: 'Значение не может быть отрицательным.',
		estimate_import_metric_rate_invalid: 'Проверьте норму расхода.',
		estimate_import_nominal_marker_invalid: 'Проверьте признак давальческого материала.',
		estimate_import_account_method_too_long: 'Способ учёта превышает 100 символов.',
		estimate_import_sheet_not_found: 'В файле отсутствует лист РСС.',
		estimate_import_header_invalid: 'Заголовок листа РСС не соответствует шаблону.',
	}

	watch(() => props.rows.length, () => { page.value = 1 })

	function rowType(type: string): string {
		return ({ group: 'Группа', work: 'Работа', material: 'Товар' } as Record<string, string>)[type] ?? 'Строка'
	}

	function issueMessage(issue: EstimateImportIssue): string {
		if (issue.code === 'estimate_import_total_recalculated') return `В файле: ${issue.parameters.source}; по количеству и цене: ${issue.parameters.calculated}. Сохранена сумма из файла.`
		return issueMessages[issue.code] ?? (issue.severity === 'error' ? 'Проверьте строку сметы.' : 'Проверьте предупреждение в строке сметы.')
	}

	function money(value: string | null): string {
		return value === null ? '—' : value
	}
</script>

<template>
	<section class="estimate-preview">
		<div class="estimate-preview__summary">
			<div><strong>{{ importResource.rowsCount }}</strong><span>строк</span></div>
			<div :class="{ 'is-error': importResource.errorsCount > 0 }"><strong>{{ importResource.errorsCount }}</strong><span>ошибок</span></div>
			<div><strong>{{ importResource.warningsCount }}</strong><span>предупреждений</span></div>
		</div>
		<div v-if="issues.length" aria-label="Замечания импорта" class="estimate-preview__issues">
			<strong>Замечания</strong>
			<ul>
				<li v-for="issue in issues.slice(0, 50)" :key="issue.id" :class="`is-${issue.severity}`">
					<span>{{ issue.severity === 'error' ? 'Ошибка' : 'Предупреждение' }}</span>
					<template v-if="issue.excelRow"> · строка {{ issue.excelRow }}</template>
					<template v-if="issue.columnName"> · колонка {{ issue.columnName }}</template>
					— {{ issueMessage(issue) }}
					<span v-if="issue.excelRow && !rows.some(row => row.excelRow === issue.excelRow)"> · Для исправления загрузите файл повторно.</span>
					<UButton v-if="rows.some(row => row.excelRow === issue.excelRow) && importResource.state === 'preview_ready'" size="xs" variant="link" @click="editRow(rows.find(row => row.excelRow === issue.excelRow)!)">Исправить</UButton>
				</li>
			</ul>
			<p v-if="issues.length > 50">Показаны первые 50 замечаний из {{ issues.length }}.</p>
		</div>
		<div class="estimate-preview__table-wrap">
			<table>
				<thead>
					<tr>
						<th>Строка Excel</th>
						<th>Тип</th>
						<th>Код / наименование</th>
						<th>Ед.</th>
						<th>Количество</th>
						<th>Г / Р / Х</th>
						<th>Сумма</th>
					</tr>
				</thead>
				<tbody>
					<tr v-for="row in visibleRows" :key="row.id" :class="[`row-${row.type}`, { 'row-has-issue': issues.some(issue => issue.excelRow === row.excelRow) }]">
						<td>{{ row.excelRow }}</td>
						<td>{{ rowType(row.type) }}</td>
						<td>
							<div :style="{ paddingInlineStart: `${(rowDepth.get(row.id) ?? 0) * 14}px` }" class="estimate-preview__name">
								<code v-if="row.externalCode">{{ row.externalCode }}</code><button type="button" :disabled="importResource.state !== 'preview_ready'" class="text-left" @click="editRow(row)">{{ row.name || 'Без наименования' }}</button>
								<small v-if="row.note">{{ row.note }}</small>
							</div>
						</td>
						<td>{{ row.unit || '—' }}</td>
						<td>{{ row.quantity || '—' }}</td>
						<td>{{ money(row.workUnitPrice) }} / {{ money(row.materialUnitPrice) }} / {{ money(row.auxiliaryMaterialsUnitPrice) }}</td>
						<td><strong>{{ money(row.total) }}</strong></td>

					</tr>
					<tr v-if="visibleRows.length === 0">
						<td class="estimate-preview__empty" colspan="7">В предпросмотре пока нет строк.</td>
					</tr>
				</tbody>
			</table>
		</div>
		<div class="estimate-preview__pagination">
			<span>Страница {{ page }} из {{ pages }} · отображаем до {{ pageSize }} строк</span>
			<div>
				<UButton :disabled="page <= 1" size="sm" variant="outline" @click="page--">Назад</UButton>
				<UButton :disabled="page >= pages" size="sm" variant="outline" @click="page++">Далее</UButton>
			</div>
		</div>
		<UDrawer v-model:open="drawerOpen" direction="right" title="Редактирование строки сметы" description="Изменения сохраняются в предпросмотре." :ui="{ overlay: 'z-[100]', content: 'cortex-grid-drawer z-[101]' }">
			<template #body>
				<div v-if="selected">
					<p>Строка Excel {{ selected.excelRow }}</p>
					<DynamicForm class="dynamic-form--drawer" :definition="formDefinition" :state="formState" :busy="saving" submit-label="Сохранить" @submit="save" />
					<p v-if="saveError" role="alert">{{ saveError }}</p>
				</div>
			</template>
		</UDrawer>
	</section>
</template>

<style lang="scss" scoped>
	.estimate-preview {
		display: grid;
		gap: 14px;
	}

	.estimate-preview__summary {
		display: grid;
		grid-template-columns: repeat(3, minmax(0, 1fr));
		gap: 8px;
	}

	.estimate-preview__summary > div {
		display: flex;
		align-items: baseline;
		gap: 6px;
		padding: 10px;
		border: 1px solid var(--cx-border);
		border-radius: var(--cx-radius-md);
		background: var(--cx-surface-raised);
	}

	.estimate-preview__summary strong {
		font-size: 18px;
	}

	.estimate-preview__summary span {
		color: var(--cx-text-2);
		font-size: 11px;
	}

	.estimate-preview__summary .is-error strong {
		color: var(--cx-danger, #a83327);
	}

	.estimate-preview__issues {
		display: grid;
		gap: 7px;
		padding: 12px;
		border: 1px solid var(--cx-border);
		border-radius: var(--cx-radius-md);
		background: var(--cx-surface-raised);
	}

	.estimate-preview__issues ul {
		display: grid;
		gap: 5px;
		max-height: 230px;
		overflow: auto;
		margin: 0;
		padding-inline-start: 20px;
		font-size: 12px;
	}

	.estimate-preview__issues li.is-error {
		color: var(--cx-danger, #a83327);
	}

	.estimate-preview__issues li.is-warning {
		color: var(--cx-text-2);
	}

	.estimate-preview__issues p {
		margin: 0;
		color: var(--cx-text-2);
		font-size: 11px;
	}

	.estimate-preview__table-wrap {
		overflow: auto;
		max-height: 52vh;
		border: 1px solid var(--cx-border);
		border-radius: var(--cx-radius-md);
		background: var(--cx-surface-raised);
	}

	table {
		width: 100%;
		border-collapse: collapse;
		font-size: .85rem;
	}

	th, td {
		padding: 9px 12px;
		border-bottom: 1px solid var(--cx-border);
		text-align: start;
		vertical-align: middle;
	}

	th {
		position: sticky;
		top: 0;
		z-index: 1;
		background: var(--cx-bg);
		color: var(--cx-text-2);
		font-size: 11px;
		font-weight: 600;
		letter-spacing: .04em;
		text-transform: uppercase;
		white-space: nowrap;
	}

	tbody tr:hover:not(.row-has-issue) {
		background: color-mix(in srgb, var(--cx-green-ink) 3%, var(--cx-surface-raised));
	}

	.row-group {
		background: color-mix(in srgb, var(--cx-green-ink) 5%, transparent);
		font-weight: 600;
	}

	.row-has-issue {
		background: color-mix(in srgb, var(--cx-danger, #a83327) 5%, transparent);
	}

	.estimate-preview__name {
		min-width: 180px;
		display: grid;
		gap: 3px;
	}

	.estimate-preview__name code {
		color: var(--cx-text-2);
		font-size: .75rem;
	}

	.estimate-preview__name small, td small {
		display: block;
		margin-top: 4px;
		color: var(--cx-text-2);
		font-size: .75rem;
		white-space: normal;
		overflow-wrap: anywhere;
	}

	.estimate-preview__decisions {
		display: grid;
		gap: 5px;
		margin-top: 6px;
	}

	.estimate-preview__pagination {
		display: flex;
		align-items: center;
		justify-content: space-between;
		gap: 10px;
		color: var(--cx-text-2);
		font-size: 12px;
	}

	.estimate-preview__pagination div {
		display: flex;
		gap: 6px;
	}

	.estimate-preview__empty {
		padding: 20px;
		color: var(--cx-text-2);
		text-align: center;
	}

	@media (max-width: 700px) {
		.estimate-preview__summary {
			grid-template-columns: 1fr;
		}
		.estimate-preview__pagination {
			align-items: flex-start;
			flex-direction: column;
		}
	}
</style>
