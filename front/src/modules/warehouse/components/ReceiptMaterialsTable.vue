<script setup lang="ts">
	import { computed, ref } from 'vue'
	import type { MeasurementUnit } from '@/modules/catalog/api'
	import type { EstimatePosition } from '@/modules/estimates/api'
	import type { WarehouseZone } from '../api'
	import type { ReceiptRow } from '../composables/useReceiptDraft'

	const props = defineProps<{ rows: ReceiptRow[]; units: MeasurementUnit[]; zones: WarehouseZone[]; positions: EstimatePosition[]; versionId: string; bulkPositionId: string; disabled?: boolean }>()
	const emit = defineEmits<{
		(e: 'add-row'): void
		(e: 'remove-row', key: number): void
		(e: 'add-unit', key: number): void
		(e: 'add-zone', key: number): void
		(e: 'bulk-position', value: string): void
		(e: 'apply-bulk'): void
	}>()
	const catalogRow = ref<number | null>(null)
	const catalogOpen = ref(false)
	function openCatalog(key: number): void {
		catalogRow.value = key
		catalogOpen.value = true
	}
	const unitOptions = computed(() => props.units.map(unit => ({ label: unit.title, value: unit.id })))
	const zoneOptions = computed(() => [{ label: 'Не выбрана', value: '__none__' }, ...props.zones.map(zone => ({ label: `${zone.code} — ${zone.title}`, value: zone.id }))])
	const positionOptions = computed(() => [{ label: 'Не привязана', value: '__none__' }, ...props.positions.map(position => ({ label: `${position.externalCode} — ${position.name}`, value: String(position.id) }))])
	const selectedCount = computed(() => props.rows.filter(row => row.selected).length)
	const allSelected = computed<boolean | 'indeterminate'>(() => {
		if (!selectedCount.value) return false
		return selectedCount.value === props.rows.length ? true : 'indeterminate'
	})
	function selectAll(value: boolean | 'indeterminate'): void {
		for (const row of props.rows) row.selected = value === true
	}
	function changeUnit(row: ReceiptRow, value: unknown): void {
		if (value === '__add__') { emit('add-unit', row.key); return }
		row.metricId = String(value ?? '')
		row.productId = null
	}
	function changeZone(row: ReceiptRow, value: unknown): void {
		if (value === '__add__') { emit('add-zone', row.key); return }
		row.zoneId = value && value !== '__none__' ? String(value) : null
	}
</script>

<template>
	<section class="receipt-lines" aria-labelledby="receipt-lines-title">
		<header class="receipt-lines__heading"><h2 id="receipt-lines-title">Материалы</h2><span>{{ rows.filter(row => row.title.trim()).length }} позиций</span></header>
		<div class="receipt-lines__bulk">
			<span>Выбрано {{ selectedCount }} из {{ rows.length }}</span>
			<USelectMenu :model-value="bulkPositionId || '__none__'" :items="positionOptions" value-key="value" :search-input="{ placeholder: 'Код или название' }" placeholder="Строка сметы" :disabled="disabled || !versionId" class="receipt-lines__bulk-select" @update:model-value="value => emit('bulk-position', value === '__none__' ? '' : String(value ?? ''))" />
			<UButton color="neutral" variant="outline" :disabled="disabled || !versionId || !selectedCount" @click="emit('apply-bulk')">Применить к выбранным</UButton>
		</div>
		<div class="receipt-lines__scroll"><table>
			<thead><tr><th><UCheckbox :model-value="allSelected" :disabled="disabled || !rows.length" aria-label="Выбрать все строки" @update:model-value="selectAll" /></th><th>№</th><th>Название материала</th><th>Ед.</th><th>Количество</th><th>Зона склада</th><th>Строка сметы</th><th><span class="sr-only">Удалить</span></th></tr></thead>
			<tbody><template v-for="(row, index) in rows" :key="row.key"><tr>
				<td><UCheckbox :model-value="row.selected" :disabled="disabled" :aria-label="`Выбрать строку ${index + 1}`" @update:model-value="value => row.selected = value === true" /></td><td>{{ index + 1 }}</td>
				<td><UInput v-model="row.title" class="receipt-lines__material" :disabled="disabled" :maxlength="1000" placeholder="Название материала" :aria-label="`Название материала, строка ${index + 1}`" @update:model-value="row.productId = null"><template #trailing><UButton type="button" color="neutral" variant="ghost" icon="i-lucide-search" :disabled="disabled" :aria-label="`Выбрать товар из каталога, строка ${index + 1}`" @click="openCatalog(row.key)" /></template></UInput></td>
				<td><USelectMenu :model-value="row.metricId" :items="unitOptions" value-key="value" :search-input="{ placeholder: 'Поиск единицы...' }" placeholder="Ед." :disabled="disabled" class="w-full" :aria-label="`Единица, строка ${index + 1}`" @update:model-value="value => changeUnit(row, value)"><template #content-bottom><button type="button" class="reference-add" @click="emit('add-unit', row.key)">Добавить +</button></template></USelectMenu></td>
				<td><input v-model="row.quantity" :disabled="disabled" type="number" min="0" step="0.0001" inputmode="decimal" :aria-label="`Количество, строка ${index + 1}`" /></td>
				<td><USelectMenu :model-value="row.zoneId ?? '__none__'" :items="zoneOptions" value-key="value" :search-input="{ placeholder: 'Поиск зоны...' }" placeholder="Не выбрана" :disabled="disabled" class="w-full" :aria-label="`Зона склада, строка ${index + 1}`" @update:model-value="value => changeZone(row, value)"><template #content-bottom><button type="button" class="reference-add" @click="emit('add-zone', row.key)">Добавить +</button></template></USelectMenu></td>
				<td><USelectMenu :model-value="row.estimatePositionId ?? '__none__'" :items="positionOptions" value-key="value" :search-input="{ placeholder: 'Код или название' }" placeholder="Не привязана" :disabled="disabled || !versionId" class="w-full" :aria-label="`Строка сметы, строка ${index + 1}`" @update:model-value="value => row.estimatePositionId = value && value !== '__none__' ? String(value) : null" /></td>
				<td><button type="button" :disabled="disabled" :aria-label="`Удалить строку ${index + 1}`" @click="emit('remove-row', row.key)"><UIcon name="i-lucide-trash-2" /></button></td>
			</tr><tr v-if="row.error"><td colspan="8" class="receipt-lines__error" role="alert">Строка {{ index + 1 }}: {{ row.error }}</td></tr></template></tbody>
		</table></div>
		<button class="receipt-lines__add" type="button" :disabled="disabled" @click="emit('add-row')">+ Добавить строку</button>
		<UDrawer v-model:open="catalogOpen" direction="right" title="Каталог товаров" :description="`Выбор товара для строки ${rows.findIndex(row => row.key === catalogRow) + 1}`" :ui="{ content: 'receipt-catalog-drawer' }">
			<template #body><p class="receipt-lines__catalog-placeholder">Таблица каталога появится здесь позже.</p></template>
		</UDrawer>
	</section>
</template>

<style scoped lang="scss">
.receipt-lines { border: 1px solid #dce3df; border-radius: 8px; background: #fff;
	&__heading { display: flex; align-items: baseline; gap: 10px; padding: 17px 20px; }
	&__heading h2 { margin: 0; font-size: 18px; font-weight: 600; }
	&__heading span, &__bulk { color: #77827d; font-size: 12px; }
	&__bulk { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; padding: 0 20px 14px; }
	&__bulk-select { width: 280px; }
	&__scroll { overflow-x: auto; }
	table { width: 100%; min-width: 1130px; border-collapse: collapse; table-layout: fixed; }
	th { padding: 10px 8px; background: #eaf0ec; color: #53615a; font-size: 11px; text-align: left; }
	th:nth-child(1) { width: 38px; } th:nth-child(2) { width: 38px; } th:nth-child(3) { width: 25%; } th:nth-child(4) { width: 120px; } th:nth-child(5) { width: 130px; } th:nth-child(6) { width: 170px; } th:nth-child(8) { width: 40px; }
	td { padding: 6px; border-bottom: 1px solid #e5eae7; font-size: 13px; }
	input:not([type='checkbox']) { width: 100%; min-height: 36px; padding: 7px 9px; border: 1px solid #d8dfdb; border-radius: 5px; }
	td button { border: 0; background: transparent; cursor: pointer; }
	&__error { color: #a83327; background: #fff4f2; }
	&__add { margin: 14px 16px; border: 0; background: transparent; color: #286b55; cursor: pointer; font-weight: 600; }
	&__material { width: 100%; }
	&__material :deep(input) { min-height: 36px; padding: 7px 40px 7px 9px; border: 1px solid #d8dfdb; border-radius: 5px; font-size: 13px; }
	&__material :deep([data-slot='trailing']) { pointer-events: auto; }
	&__material :deep(button) { width: 30px; height: 30px; justify-content: center; }
	&__catalog-placeholder { color: #77827d; font-size: 14px; }
}
.sr-only { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0, 0, 0, 0); }
.reference-add { display: block; width: 100%; padding: 10px 12px; border: 0; border-top: 1px solid #dce3df; background: white; color: #286b55; text-align: left; cursor: pointer; }
</style>

<style lang="scss">
.receipt-catalog-drawer { width: 80vw !important; max-width: none !important; }
@media (max-width: 1024px) { .receipt-catalog-drawer { width: 100vw !important; } }
</style>
