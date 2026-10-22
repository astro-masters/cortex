<script setup lang="ts">
	import { useRouter } from 'vue-router'
	import { GridTable, type GridTableColumn } from '@/shared/lib/grid/table'
	import { type DocumentTab, type InventoryDocumentRow, useInventoryDocuments } from '../composables/useInventoryDocuments'
	import { computed } from "vue";

	const router = useRouter()
	const documents = useInventoryDocuments()
	const tabs: { id: DocumentTab; label: string }[] = [
		{ id: 'all', label: 'Все' },
		{ id: 'drafts', label: 'Черновики' },
		{ id: 'posted', label: 'Проведённые' },
		{ id: 'reversals', label: 'Отмены' },
	]
	const columns: GridTableColumn<InventoryDocumentRow>[] = [
		{ accessorKey: 'number', label: 'Номер', isSortable: false },
		{ accessorKey: 'dateLabel', label: 'Дата', isSortable: false },
		{ accessorKey: 'warehouseTitle', label: 'Склад', isSortable: false },
		{ accessorKey: 'operation', label: 'Операция', isSortable: false },
	]

	function createReceipt(): void {
		void router.push({ name: 'warehouse-document-create' })
	}

	const showCancelBtn = computed(() => (
		documents.selectedDocument.value.type === 'receipt'
		&& documents.selectedDocument.value.status === 'posted'
		&& !documents.selectedDocument.value.reversalDocumentId
	))

</script>

<template>
	<section class="documents-page">
		<header class="documents-page__heading">
			<div>
				<span class="documents-page__eyebrow">Склад</span>
				<h1>Документы склада</h1>
			</div>
			<UButton color="primary" icon="i-lucide-plus" @click="createReceipt">Принять материалы</UButton>
		</header>

		<div class="documents-page__search">
			<UIcon name="i-lucide-search" aria-hidden="true" />
			<input v-model="documents.search.value" type="search" placeholder="Номер документа" aria-label="Поиск по номеру документа" />
		</div>

		<nav class="documents-page__tabs" aria-label="Тип документов">
			<button
				v-for="tab in tabs"
				:key="tab.id"
				type="button"
				:aria-current="documents.activeTab.value === tab.id ? 'page' : undefined"
				:class="{ 'is-active': documents.activeTab.value === tab.id }"
				@click="documents.setTab(tab.id)"
			>
				{{ tab.label }}
			</button>
		</nav>

		<p v-if="documents.error.value" class="documents-page__error" role="alert">
			{{ documents.error.value }}
			<UButton size="xs" color="neutral" variant="outline" @click="documents.refresh">Повторить</UButton>
		</p>
		<div v-else-if="documents.loading.value && !documents.documents.value.length" class="documents-page__loading">
			<USkeleton class="h-11 w-full" />
			<USkeleton class="h-72 w-full" />
		</div>
		<GridTable
			v-else
			name="inventory-documents-list"
			:data="documents.documents.value"
			:columns="columns"
			:with-selection="false"
			:with-row-actions="false"
			:is-draggable-column="false"
			:loading="documents.loading.value"
			:pagination="{ total: documents.total.value, pageSize: documents.pageSize }"
			empty="Документы не найдены."
		>
			<template #number-cell="{ row }">
				<button type="button" class="document-number-link" :aria-label="`Открыть документ ${row.original.number}`" @click="documents.openDocument(row.original)">
					{{ row.original.number }}
				</button>
			</template>
		</GridTable>

		<UDrawer
			v-model:open="documents.drawerOpen.value"
			direction="right"
			:title="documents.selectedDocument.value ? `Документ ${documents.selectedDocument.value.number}` : 'Документ склада'"
			:description="documents.selectedDocument.value?.type === 'receipt_reversal' ? 'Отмена прихода' : 'Просмотр приходного документа'"
			:ui="{ overlay: 'z-[100]', content: 'cortex-grid-drawer z-[101]' }"
		>
			<template #body>
				<p v-if="documents.detailsError.value" class="documents-page__error" role="alert">{{ documents.detailsError.value }}</p>
				<div v-else-if="documents.loadingDetails.value" class="documents-page__drawer-loading">
					<USkeleton class="h-24 w-full" />
					<USkeleton class="h-48 w-full" />
				</div>
				<div v-else-if="documents.selectedDocument.value" class="document-view">
					<dl class="document-view__summary">
						<div>
							<dt>Статус</dt>
							<dd>{{ documents.selectedDocument.value.status === 'posted' ? 'Проведён' : 'Черновик' }}</dd>
						</div>
						<div>
							<dt>Дата</dt>
							<dd>{{ documents.selectedDocument.value.documentDate.split('-').reverse().join('.') }}</dd>
						</div>
						<div>
							<dt>Склад</dt>
							<dd>{{ documents.selectedDocument.value.warehouseTitle }}</dd>
						</div>
						<div>
							<dt>Операция</dt>
							<dd>{{ documents.selectedDocument.value.type === 'receipt_reversal' ? 'Отмена прихода' : 'Приход' }}</dd>
						</div>
					</dl>
					<div class="document-view__lines-heading">
						<h2>Материалы</h2>
						<span>{{ documents.lines.value.length }} позиций</span>
					</div>
					<div v-if="documents.lines.value.length" class="document-view__lines">
						<div v-for="line in documents.lines.value" :key="line.id" class="document-view__line">
							<div><span>{{ line.lineNumber }}.</span><strong>{{ line.productTitle }}</strong></div>
							<span>{{ documents.formatQuantity(line.quantity) }} {{ line.metricTitle }}</span>
						</div>
					</div>
					<p v-else class="document-view__empty">В документе нет материалов.</p>
					<p v-if="documents.selectedDocument.value.reversalReason" class="document-view__note">
						Причина отмены прихода: {{ documents.selectedDocument.value.reversalReason }}
					</p>
					<p class="document-view__attachment">
						<UIcon name="i-lucide-paperclip" aria-hidden="true" />
						{{ documents.selectedDocument.value.sourceFileId ? 'К документу приложена накладная' : 'Вложение не прикреплено' }}
					</p>
					<p v-if="documents.selectedDocument.value.reversalDocumentId" class="document-view__reversed" role="status">
						Проведение отменено. Документ отмены прихода
						№{{ documents.selectedDocument.value.reversalDocumentNumber ?? documents.selectedDocument.value.reversalDocumentId }}
					</p>
					<UButton
						v-if="showCancelBtn"
						class="document-view__reverse-action"
						color="error"
						variant="outline"
						icon="i-lucide-undo-2"
						@click="documents.openReversal"
						label="Отменить проведение"
					/>
				</div>
			</template>
		</UDrawer>

		<UModal
			v-model:open="documents.reversalModalOpen.value"
			title="Отмена проведения документа"
			:dismissible="false"
			description="Будет создан документ отмены, а остатки склада уменьшатся на количество материалов в приходе."
		>
			<template #body>
				<UFormField label="Причина отмены" required>
					<textarea v-model="documents.reversalReason.value"
						class="document-view__reason"
						maxlength="1000" rows="4"
						placeholder="Укажите причину отмены"
					/>
				</UFormField>
				<p v-if="documents.reversalError.value" class="documents-page__error" role="alert">
					{{ documents.reversalError.value }}
				</p>
			</template>
			<template #footer>
				<div class="document-view__reverse-actions">
					<UButton color="neutral" variant="outline"
						:disabled="documents.reversing.value"
						@click="documents.reversalModalOpen.value = false"
						label="Назад"
					/>
					<UButton color="error"
						:loading="documents.reversing.value"
						:disabled="!documents.reversalReason.value.trim()"
						@click="documents.confirmReversal"
						label="Отменить проведение"
					/>
				</div>
			</template>
		</UModal>
	</section>
</template>

<style scoped lang="scss">
	.documents-page {
		display: grid;
		gap: 18px;
		max-width: 1500px;
		margin: 0 auto;
		padding: 22px 28px 30px;
	}

	.documents-page__heading {
		display: flex;
		align-items: center;
		justify-content: space-between;
		gap: 18px;
	}

	.documents-page__eyebrow {
		color: #7b8781;
		font-size: 11px;
		letter-spacing: .08em;
		text-transform: uppercase;
	}

	.documents-page__heading h1 {
		margin: 4px 0 0;
		color: #202b28;
		font-size: 24px;
		font-weight: 600;
		letter-spacing: -.02em;
	}

	.documents-page__search {
		display: flex;
		align-items: center;
		gap: 10px;
		min-height: 48px;
		padding: 0 14px;
		border: 1px solid #d8dfdb;
		border-radius: 6px;
		background: #fff;
		color: #78847e;
	}

	.documents-page__search input {
		width: 100%;
		border: 0;
		outline: 0;
		background: transparent;
		color: #29352f;
		font: inherit;
		font-size: 14px;
	}

	.documents-page__tabs {
		display: flex;
		gap: 28px;
		border-bottom: 1px solid #dce3df;
	}

	.documents-page__tabs button {
		position: relative;
		padding: 8px 0 12px;
		border: 0;
		background: transparent;
		color: #66726c;
		cursor: pointer;
		font: inherit;
		font-size: 13px;
	}

	.documents-page__tabs button.is-active {
		color: var(--cx-green-ink, #286b55);
		font-weight: 600;
	}

	.documents-page__tabs button.is-active::after {
		position: absolute;
		right: 0;
		bottom: -1px;
		left: 0;
		height: 3px;
		border-radius: 3px;
		background: var(--cx-green-ink, #286b55);
		content: '';
	}

	.documents-page__error {
		display: flex;
		align-items: center;
		justify-content: space-between;
		gap: 12px;
		margin: 0;
		padding: 12px;
		border: 1px solid #edc9c4;
		border-radius: 5px;
		background: #fff4f2;
		color: #a83327;
		font-size: 13px;
	}

	.documents-page__loading, .documents-page__drawer-loading {
		display: grid;
		gap: 12px;
	}

	.document-number-link {
		padding: 0;
		border: 0;
		background: transparent;
		color: var(--cx-green-ink, #286b55);
		cursor: pointer;
		font: inherit;
		text-decoration: underline;
		text-underline-offset: 2px;
	}

	.document-number-link:hover {
		color: var(--cx-green-strong, #1f5945);
	}

	.document-view {
		display: grid;
		gap: 14px;
		color: #26332d;
	}

	.document-view__summary {
		display: grid;
		grid-template-columns: 1fr 1fr;
		gap: 10px 12px;
		margin: 0;
		padding: 12px;
		border: 1px solid #dce3df;
		border-radius: 6px;
		background: #fff;
	}

	.document-view__summary dt {
		margin-bottom: 5px;
		color: #77827c;
		font-size: 11px;
	}

	.document-view__summary dd {
		margin: 0;
		font-size: 12px;
		font-weight: 500;
	}

	.document-view__lines-heading {
		display: flex;
		align-items: baseline;
		gap: 10px;
	}

	.document-view__lines-heading h2 {
		margin: 0;
		font-size: 14px;
		font-weight: 600;
	}

	.document-view__lines-heading span {
		color: #7b8781;
		font-size: 11px;
	}

	.document-view__lines {
		overflow: hidden;
		border: 1px solid #dce3df;
		border-radius: 6px;
		background: #fff;
	}

	.document-view__line {
		display: grid;
		gap: 4px;
		padding: 8px 10px;
		border-bottom: 1px solid #e6ebe8;
	}

	.document-view__line:last-child {
		border-bottom: 0;
	}

	.document-view__line > div {
		display: flex;
		gap: 8px;
	}

	.document-view__line > div > span {
		color: #78847e;
		font-size: 11px;
	}

	.document-view__line strong {
		font-size: 12px;
		font-weight: 500;
		line-height: 1.25;
	}

	.document-view__line > span {
		color: #4f5c55;
		font-size: 11px;
	}

	.document-view__note, .document-view__attachment {
		display: flex;
		align-items: center;
		gap: 6px;
		margin: 0;
		color: #66726c;
		font-size: 11px;
	}

	.document-view__attachment {
		color: var(--cx-green-ink, #286b55);
	}

	.document-view__reversed {
		margin: 0;
		color: #66726c;
		font-size: 12px;
	}

	.document-view__reverse-action {
		justify-self: start;
	}

	.document-view__reverse-actions {
		display: flex;
		justify-content: flex-end;
		gap: 10px;
		width: 100%;
	}

	.document-view__reason {
		width: 100%;
		min-height: 96px;
		padding: 10px;
		border: 1px solid #d8dfdb;
		border-radius: 6px;
		background: #fff;
		color: #29352f;
		font: inherit;
		font-size: 13px;
		resize: vertical;
	}

	.document-view__reason:focus {
		border-color: var(--cx-green-ink, #286b55);
		outline: 2px solid color-mix(in srgb, var(--cx-green-ink, #286b55) 18%, transparent);
	}

	.document-view__empty {
		margin: 0;
		padding: 12px;
		color: #7d8983;
		font-size: 12px;
	}

	@media (max-width: 700px) {
		.documents-page {
			padding: 16px;
		}
		.documents-page__heading {
			align-items: flex-start;
			flex-direction: column;
		}
		.documents-page__tabs {
			gap: 18px;
			overflow-x: auto;
		}
	}
</style>
