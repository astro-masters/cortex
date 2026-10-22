<script setup lang="ts">
	import ProductSearchSelect from './ProductSearchSelect.vue'
	import type { Product } from '@/modules/catalog/api'
	import type { ReceiptRow } from '../composables/useReceiptDraft'

	defineProps<{
		rows: ReceiptRow[]
		products: Product[]
		productTotal: number
		search: (query: string) => Promise<{ items: Product[]; total: number }>
		disabled?: boolean
	}>()

	const emit = defineEmits<{
		(e: 'select-product', key: number, product: Product | null): void
		(e: 'quantity-change', key: number, quantity: string): void
		(e: 'add-row'): void
		(e: 'remove-row', key: number): void
	}>()
</script>

<template>
	<section class="receipt-lines" aria-labelledby="receipt-lines-title">
		<header class="receipt-lines__heading">
			<h2 id="receipt-lines-title">Материалы</h2>
			<span>{{ rows.filter(row => row.product).length }} позиций</span>
		</header>
		<div class="receipt-lines__scroll">
			<table>
				<thead>
					<tr>
						<th scope="col" class="receipt-lines__number">№</th>
						<th scope="col">Материал</th>
						<th scope="col" class="receipt-lines__unit">Ед.</th>
						<th scope="col" class="receipt-lines__quantity">Количество</th>
						<th scope="col" class="receipt-lines__remove"><span class="sr-only">Удалить</span></th>
					</tr>
				</thead>
				<tbody>
					<tr v-for="(row, index) in rows" :key="row.key">
						<td class="receipt-lines__number">{{ index + 1 }}</td>
						<td>
							<ProductSearchSelect
								:model-value="row.product"
								:initial-options="products"
								:initial-total="productTotal"
								:search="search"
								:disabled="disabled"
								@update:model-value="product => emit('select-product', row.key, product)"
							/>
						</td>
						<td class="receipt-lines__unit">{{ row.product?.metricTitle ?? '—' }}</td>
						<td>
							<input
								:value="row.quantity"
								:disabled="disabled || !row.product"
								type="number"
								min="0"
								step="0.0001"
								inputmode="decimal"
								aria-label="Количество"
								@input="emit('quantity-change', row.key, ($event.target as HTMLInputElement).value)"
								@keydown.enter.prevent="emit('add-row')"
							/>
						</td>
						<td class="receipt-lines__remove">
							<button type="button" :disabled="disabled" :aria-label="`Удалить строку ${index + 1}`" @click="emit('remove-row', row.key)">
								<UIcon name="i-lucide-trash-2" aria-hidden="true" />
							</button>
						</td>
					</tr>
				</tbody>
			</table>
		</div>
		<button class="receipt-lines__add" type="button" :disabled="disabled" @click="emit('add-row')">
			<UIcon name="i-lucide-plus" aria-hidden="true" /> Добавить строку
		</button>
		<p class="receipt-lines__keyboard">Tab — следующее поле · Enter в количестве — новая строка</p>
	</section>
</template>

<style scoped lang="scss">
	.receipt-lines {
		overflow: visible;
		border: 1px solid #dce3df;
		border-radius: 8px;
		background: #fff;
		&__heading { display: flex; align-items: baseline; gap: 10px; padding: 17px 20px; border-bottom: 1px solid #dce3df; }
		&__heading h2 { margin: 0; color: #202b28; font-size: 18px; font-weight: 600; }
		&__heading span { color: #77827d; font-size: 12px; }
		&__scroll { overflow: visible; }
		table { width: 100%; border-collapse: separate; border-spacing: 0; table-layout: fixed; }
		th { padding: 10px 12px; background: #eaf0ec; color: #53615a; font-size: 11px; font-weight: 500; text-align: left; }
		td { padding: 5px 8px; border-bottom: 1px solid #e5eae7; color: #36433d; font-size: 13px; }
		tbody tr:last-child td { border-bottom: 0; }
		&__number { width: 50px; text-align: center; }
		&__unit { width: 68px; color: #5f6b64; }
		&__quantity { width: 190px; }
		&__remove { width: 48px; text-align: center; }
		&__quantity + th { text-align: left; }
		input[type='number'] { width: 100%; min-height: 38px; padding: 7px 10px; border: 1px solid #d8dfdb; border-radius: 5px; color: #25332e; text-align: right; font: inherit; font-size: 13px; }
		input:focus { border-color: var(--cx-green-ink, #286b55); outline: 0; }
		&__remove button { display: inline-grid; place-items: center; padding: 8px; border: 0; background: transparent; color: #68736e; cursor: pointer; }
		&__remove button:hover:not(:disabled) { color: #a83327; }
		&__remove button:disabled { cursor: not-allowed; opacity: .45; }
		&__add { display: inline-flex; align-items: center; gap: 5px; margin: 14px 16px; padding: 0; border: 0; background: transparent; color: var(--cx-green-ink, #286b55); cursor: pointer; font: inherit; font-size: 13px; font-weight: 600; }
		&__add:disabled { opacity: .5; cursor: not-allowed; }
		&__keyboard { float: right; margin: 14px 18px; color: #8a948e; font-size: 10px; }
		@media (max-width: 720px) {
			&__keyboard { float: none; margin: 0 16px 14px; }
		}
	}
	.sr-only { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0; }
</style>
