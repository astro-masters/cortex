<script lang="ts" setup>
	import { computed, ref, watch } from 'vue'
	import type { EstimateImportIssue, EstimateImportResource, EstimateImportRow } from '../api'

	const props = defineProps<{
		importResource: EstimateImportResource
		rows: EstimateImportRow[]
		issues: EstimateImportIssue[]
		busy?: boolean
	}>()
	const emit = defineEmits<{
		resolveRate: [row: EstimateImportRow, decision: 'use_catalog_rate' | 'update_catalog_rate']
	}>()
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
	}

	watch(() => props.rows.length, () => { page.value = 1 })

	function rowType(type: string): string {
		return ({ group: 'Группа', work: 'Работа', material: 'Товар' } as Record<string, string>)[type] ?? 'Строка'
	}

	function catalogStatus(row: EstimateImportRow): string {
		if (row.catalogRateDecision) return row.catalogRateDecision === 'use_catalog_rate' ? 'Норма каталога принята' : 'Норма каталога обновлена'
		return ({
			matched: 'Сопоставлен',
			new: 'Новый товар',
			conflict: 'Есть расхождение',
			deleted: 'Товар удалён',
			unit_unknown: 'Неизвестная единица',
		} as Record<string, string>)[row.catalogProductStatus ?? ''] ?? '—'
	}

	function issueMessage(issue: EstimateImportIssue): string {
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
						<th>Сумма сервера</th>
						<th>Каталог</th>
					</tr>
				</thead>
				<tbody>
					<tr v-for="row in visibleRows" :key="row.id" :class="[`row-${row.type}`, { 'row-has-issue': row.catalogProductStatus === 'conflict' }]">
						<td>{{ row.excelRow }}</td>
						<td>{{ rowType(row.type) }}</td>
						<td>
							<div :style="{ paddingInlineStart: `${(rowDepth.get(row.id) ?? 0) * 14}px` }" class="estimate-preview__name">
								<code v-if="row.externalCode">{{ row.externalCode }}</code>{{ row.name }}
								<small v-if="row.note">{{ row.note }}</small>
							</div>
						</td>
						<td>{{ row.unit || '—' }}</td>
						<td>{{ row.quantity || '—' }}</td>
						<td>{{ money(row.workUnitPrice) }} / {{ money(row.materialUnitPrice) }} / {{ money(row.auxiliaryMaterialsUnitPrice) }}</td>
						<td><strong>{{ money(row.total) }}</strong></td>
						<td>
							<span>{{ row.type === 'material' ? catalogStatus(row) : '—' }}</span>
							<small v-if="row.catalogProductReason === 'metric_rate_conflict'">Смета: {{ row.metricRate || '—' }} · каталог:
								{{ row.catalogMetricRate || '—' }}</small>
							<div v-if="row.catalogProductReason === 'metric_rate_conflict' && row.catalogProductId && row.resolvedMetricId && row.catalogMetricRate" class="estimate-preview__decisions">
								<UButton :disabled="busy" size="xs" variant="outline" @click="emit('resolveRate', row, 'use_catalog_rate')">Оставить норму
									каталога
								</UButton>
								<UButton :disabled="busy" size="xs" variant="outline" @click="emit('resolveRate', row, 'update_catalog_rate')">Обновить
									каталог
								</UButton>
							</div>
						</td>
					</tr>
					<tr v-if="visibleRows.length === 0">
						<td class="estimate-preview__empty" colspan="8">В предпросмотре пока нет строк.</td>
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
