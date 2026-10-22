<script setup lang="ts">
	import { useRouter } from 'vue-router'
	import ReceiptAttachment from './ReceiptAttachment.vue'
	import ReceiptMaterialsTable from './ReceiptMaterialsTable.vue'
	import { useReceiptDraft } from '../composables/useReceiptDraft'

	const router = useRouter()
	const receipt = useReceiptDraft()

	function changeQuantity(key: number, quantity: string): void {
		const row = receipt.rows.value.find(item => item.key === key)
		if (row) row.quantity = quantity
	}

	function onUploadError(message: string): void {
		receipt.error.value = message
	}
</script>

<template>
	<section class="receipt-editor">
		<div class="receipt-editor__breadcrumb">
			<RouterLink :to="{ name: 'warehouse-inventory' }">Склад</RouterLink>
			<UIcon name="i-lucide-chevron-right" aria-hidden="true" />
			<span>Документы</span>
			<UIcon name="i-lucide-chevron-right" aria-hidden="true" />
			<span>{{ receipt.documentNumber.value || 'Новый приход' }}</span>
		</div>

		<header class="receipt-editor__heading">
			<div class="receipt-editor__title">
				<h1>Приёмка материалов</h1>
				<span :class="['receipt-editor__status', { 'receipt-editor__status--posted': receipt.posted.value }]">
					{{ receipt.posted.value ? 'Проведён' : (receipt.documentId.value ? 'Черновик сохранён' : 'Черновик') }}
				</span>
			</div>
			<UButton color="neutral" variant="outline" icon="i-lucide-arrow-left" @click="router.push({ name: 'warehouse-documents' })">
				К документам
			</UButton>
		</header>

		<div v-if="receipt.loading.value" class="receipt-editor__loading" aria-label="Загрузка данных для приёмки">
			<USkeleton class="h-40 w-full" />
			<USkeleton class="h-80 w-full" />
		</div>
		<template v-else>
			<section class="receipt-metadata" aria-label="Реквизиты документа">
				<div class="receipt-metadata__fields">
					<label>
						<span>Склад</span>
						<select v-model="receipt.warehouseId.value" :disabled="receipt.posted.value || receipt.saving.value || receipt.posting.value">
							<option value="" disabled>Выберите склад</option>
							<option v-for="warehouse in receipt.warehouses.value" :key="warehouse.id" :value="warehouse.id">{{ warehouse.title }}</option>
						</select>
					</label>
					<label>
						<span>Номер документа</span>
						<input v-model="receipt.documentNumber.value" :disabled="receipt.posted.value || receipt.saving.value || receipt.posting.value" type="text" maxlength="100" placeholder="Например, ПР-2026-001" />
					</label>
					<label>
						<span>Дата</span>
						<input v-model="receipt.documentDate.value" :disabled="receipt.posted.value || receipt.saving.value || receipt.posting.value" type="date" />
					</label>
				</div>
				<ReceiptAttachment
					:file-name="receipt.sourceFileName.value"
					:disabled="receipt.posted.value || receipt.saving.value || receipt.posting.value"
					@uploaded="receipt.onFileUploaded"
					@error="onUploadError"
				/>
			</section>

			<p v-if="receipt.error.value" class="receipt-editor__error" role="alert">{{ receipt.error.value }}</p>
			<p v-else-if="receipt.warehouses.value.length === 0" class="receipt-editor__error" role="alert">Сначала добавьте склад, чтобы оформить приёмку.</p>

			<ReceiptMaterialsTable
				:rows="receipt.rows.value"
				:products="receipt.products.value"
				:product-total="receipt.productTotal.value"
				:search="receipt.searchProducts"
				:disabled="receipt.posted.value || receipt.saving.value || receipt.posting.value"
				@select-product="receipt.selectProduct"
				@quantity-change="changeQuantity"
				@add-row="receipt.addRow"
				@remove-row="receipt.removeRow"
			/>

			<footer class="receipt-editor__footer">
				<span><UIcon name="i-lucide-info" aria-hidden="true" /> Черновик не изменяет остатки</span>
				<div>
					<UButton color="neutral" variant="outline" :loading="receipt.saving.value" :disabled="receipt.posted.value || receipt.loading.value || receipt.posting.value" @click="receipt.saveDraft">
						Сохранить черновик
					</UButton>
					<UButton color="primary" icon="i-lucide-check" :loading="receipt.posting.value" :disabled="receipt.posted.value || receipt.loading.value || receipt.warehouses.value.length === 0" @click="receipt.postReceipt">
						Провести приход
					</UButton>
				</div>
			</footer>
		</template>
	</section>
</template>

<style scoped lang="scss">
	.receipt-editor {
		max-width: 1500px;
		margin: 0 auto;
		padding: 22px 28px 30px;
		color: #202b28;
		&__breadcrumb { display: flex; align-items: center; gap: 8px; margin-bottom: 20px; color: #75817b; font-size: 11px; }
		&__breadcrumb a { color: inherit; text-decoration: none; }
		&__breadcrumb a:hover { color: var(--cx-green-ink, #286b55); }
		&__breadcrumb :deep(svg) { width: 12px; height: 12px; }
		&__heading { display: flex; align-items: center; justify-content: space-between; gap: 20px; margin-bottom: 18px; }
		&__title { display: flex; align-items: center; gap: 12px; }
		&__title h1 { margin: 0; color: #1f2b26; font-size: 24px; font-weight: 600; letter-spacing: -.02em; }
		&__status { padding: 4px 8px; border-radius: 4px; background: #e8efea; color: #596b60; font-size: 10px; }
		&__status--posted { background: #dcefe5; color: #236b4f; }
		&__loading { display: grid; gap: 16px; }
		&__error { margin: 12px 0; padding: 10px 12px; border: 1px solid #edc9c4; border-radius: 5px; background: #fff4f2; color: #a83327; font-size: 13px; }
		&__footer { display: flex; align-items: center; justify-content: space-between; gap: 18px; margin-top: 18px; padding: 14px 18px; border: 1px solid #dce3df; border-radius: 7px; background: #fff; }
		&__footer > span { display: inline-flex; align-items: center; gap: 7px; color: #76827c; font-size: 11px; }
		&__footer > span :deep(svg) { width: 14px; height: 14px; }
		&__footer > div { display: flex; gap: 9px; }
		@media (max-width: 720px) {
			padding: 16px;
			&__heading, &__footer { align-items: stretch; flex-direction: column; }
			&__title { align-items: flex-start; flex-direction: column; gap: 6px; }
			&__footer > div { flex-direction: column; }
		}
	}

	.receipt-metadata {
		display: grid;
		gap: 18px;
		margin-bottom: 14px;
		padding: 22px 24px 18px;
		border: 1px solid #dce3df;
		border-radius: 7px;
		background: #fff;
		&__fields { display: grid; grid-template-columns: 1.2fr 1fr .8fr; gap: 18px; }
		label { display: grid; gap: 7px; color: #66726c; font-size: 11px; }
		input, select { width: 100%; min-height: 40px; padding: 8px 11px; border: 1px solid #d8dfdb; border-radius: 5px; background: #fff; color: #35413b; font: inherit; font-size: 13px; }
		input:focus, select:focus { border-color: var(--cx-green-ink, #286b55); outline: 0; }
		input:disabled, select:disabled { background: #f7f8f7; color: #78837d; }
		@media (max-width: 720px) { padding: 16px; &__fields { grid-template-columns: 1fr; gap: 12px; } }
	}
</style>
