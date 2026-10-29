<script setup lang="ts">
	import { computed } from 'vue'
	import type { MeasurementUnit } from '@/modules/catalog/api'
	import type { UpdPreview, UpdPreviewLine, WarehouseZone } from '../api'
	const props = defineProps<{ preview: UpdPreview; fileName: string; units: MeasurementUnit[]; zones: WarehouseZone[]; busy: boolean }>()
	const emit = defineEmits<{ (e: 'cancel'): void; (e: 'confirm'): void; (e: 'add-unit', index: number): void; (e: 'add-zone', index: number): void }>()
	const warnings = computed(() => props.preview.warnings.filter(warning => warning !== 'УПД с этим номером или идентификатором уже импортирован в рамках договора.'))
	const unitOptions = computed(() => props.units.map(unit => ({ label: unit.title, value: unit.id })))
	const zoneOptions = computed(() => [{ label: 'Не выбрана', value: '__none__' }, ...props.zones.map(zone => ({ label: `${zone.code} — ${zone.title}`, value: zone.id }))])
	function selectUnit(line: UpdPreviewLine, index: number, value: unknown): void {
		if (value === '__add__') emit('add-unit', index)
		else line.metricId = value ? String(value) : null
	}
	function selectZone(line: UpdPreviewLine, index: number, value: unknown): void {
		if (value === '__add__') emit('add-zone', index)
		else line.zoneId = value && value !== '__none__' ? String(value) : null
	}
	function party(value: Record<string, unknown>): string {
		const entity = Object.values(value).find(item => typeof item === 'object' && item !== null) as Record<string, unknown> | undefined
		return typeof entity?.['@НаимОрг'] === 'string' ? entity['@НаимОрг'] : 'Определён из XML'
	}
</script>
<template>
	<section class="import-preview">
		<div class="import-preview__top"><div><h2>Проверка УПД</h2><p>{{ fileName }} · № {{ preview.number }} от {{ preview.date }} · {{ preview.lines.length }} позиций</p><p>Продавец: {{ party(preview.seller) }} · Покупатель: {{ party(preview.buyer) }}</p></div><UButton color="neutral" variant="outline" :disabled="busy" @click="emit('cancel')">Назад</UButton></div>
		<p v-for="warning in warnings" :key="warning" class="import-preview__warning">{{ warning }}</p>
		<p v-if="preview.importedDocumentNumber != null" class="import-preview__warning">УПД с этим номером или идентификатором уже импортирован в рамках договора. <RouterLink :to="{ name: 'warehouse-documents', query: { number: preview.importedDocumentNumber } }" class="import-preview__document-link">Посмотреть документ</RouterLink></p>
		<div class="import-preview__scroll"><table><thead><tr><th>№</th><th>Наименование из УПД</th><th>Количество</th><th>Единица</th><th>Зона склада</th><th>Цена</th><th>Проверка</th></tr></thead><tbody>
			<tr v-for="(line, index) in preview.lines" :key="index"><td>{{ line.sourceLineNumber || index + 1 }}</td><td>{{ line.title }}</td><td>{{ line.quantity }}</td>
				<td><USelectMenu :model-value="line.metricId ?? ''" :items="unitOptions" value-key="value" :search-input="{ placeholder: 'Поиск единицы...' }" placeholder="Выберите единицу" class="w-full" :disabled="busy || preview.importedDocumentNumber != null" @update:model-value="value => selectUnit(line, index, value)"><template #content-bottom><button type="button" class="reference-add" @click="emit('add-unit', index)">Добавить +</button></template></USelectMenu><small>{{ line.sourceUnit }} <template v-if="line.unitCode">({{ line.unitCode }})</template></small></td>
				<td><USelectMenu :model-value="line.zoneId ?? '__none__'" :items="zoneOptions" value-key="value" :search-input="{ placeholder: 'Поиск зоны...' }" placeholder="Не выбрана" class="w-full" :disabled="busy || preview.importedDocumentNumber != null" @update:model-value="value => selectZone(line, index, value)"><template #content-bottom><button type="button" class="reference-add" @click="emit('add-zone', index)">Добавить +</button></template></USelectMenu></td><td>{{ line.price ?? '—' }}</td>
				<td><span v-for="problem in line.validationErrors" :key="problem" class="import-preview__error">{{ problem }}<br /></span><span v-if="!line.metricId" class="import-preview__error">Выберите единицу</span><span v-if="!line.validationErrors.length && line.metricId">Готово</span></td></tr>
		</tbody></table></div>
		<div class="import-preview__footer"><span v-if="preview.importedDocumentNumber == null">Будет создан черновик; остатки не изменятся.</span><span v-else>Повторный импорт недоступен.</span><UButton :loading="busy" :disabled="busy || preview.importedDocumentNumber != null" @click="emit('confirm')">Создать черновик</UButton></div>
	</section>
</template>
<style scoped lang="scss">
.import-preview { padding: 22px; border: 1px solid #dce3df; border-radius: 8px; background: white;
	&__top, &__footer { display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; }
	h2 { margin: 0; font-size: 20px; font-weight: 600; } p { margin: 8px 0; color: #66726c; font-size: 13px; }
	&__document-link { color: #286b55; text-decoration: underline; font-weight: 600; }
	&__warning { padding: 8px; background: #fff7e5; color: #805b13 !important; }
	&__scroll { overflow-x: auto; margin: 20px 0; } table { width: 100%; min-width: 1100px; border-collapse: collapse; }
	th, td { padding: 10px; border-bottom: 1px solid #e5eae7; text-align: left; font-size: 13px; vertical-align: top; }
	th { background: #eaf0ec; } td:nth-child(2) { min-width: 260px; } td:nth-child(4), td:nth-child(5) { min-width: 175px; } small { display: block; color: #77827d; }
	&__error { color: #a83327; } &__footer { align-items: center; color: #66726c; font-size: 12px; }
}
.reference-add { display: block; width: 100%; padding: 10px 12px; border: 0; border-top: 1px solid #dce3df; background: white; color: #286b55; text-align: left; cursor: pointer; }
</style>
