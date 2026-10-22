<script setup lang="ts">
	import { useRouter } from 'vue-router'
	import { GridTable, type GridTableColumn } from '@/shared/lib/grid/table'
	import type { Row } from '@tanstack/vue-table'
	import { useInventoryDocuments, type DocumentTab, type InventoryDocumentRow } from '../composables/useInventoryDocuments'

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

	function rowActions(row: Row<InventoryDocumentRow>): Record<string, unknown>[] {
		return [{
			label: 'Просмотр документа',
			icon: 'i-lucide-eye',
			onSelect: () => void documents.openDocument(row.original),
		}]
	}

	function createReceipt(): void {
		void router.push({ name: 'warehouse-document-create' })
	}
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
			:row-actions="rowActions"
			:with-selection="false"
			:is-draggable-column="false"
			:loading="documents.loading.value"
			:pagination="{ total: documents.total.value, pageSize: documents.pageSize }"
			empty="Документы не найдены."
		/>

		<UDrawer
			v-model:open="documents.drawerOpen.value"
			direction="right"
			:title="documents.selectedDocument.value ? `Документ ${documents.selectedDocument.value.number}` : 'Документ склада'"
			:description="documents.selectedDocument.value?.type === 'receipt_reversal' ? 'Сторно прихода' : 'Просмотр приходного документа'"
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
						<div><dt>Статус</dt><dd>{{ documents.selectedDocument.value.status === 'posted' ? 'Проведён' : 'Черновик' }}</dd></div>
						<div><dt>Дата</dt><dd>{{ documents.selectedDocument.value.documentDate.split('-').reverse().join('.') }}</dd></div>
						<div><dt>Склад</dt><dd>{{ documents.selectedDocument.value.warehouseTitle }}</dd></div>
						<div><dt>Операция</dt><dd>{{ documents.selectedDocument.value.type === 'receipt_reversal' ? 'Сторно прихода' : 'Приход' }}</dd></div>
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
						Причина сторно: {{ documents.selectedDocument.value.reversalReason }}
					</p>
					<p class="document-view__attachment">
						<UIcon name="i-lucide-paperclip" aria-hidden="true" />
						{{ documents.selectedDocument.value.sourceFileId ? 'К документу приложена накладная' : 'Вложение не прикреплено' }}
					</p>
				</div>
			</template>
		</UDrawer>
	</section>
</template>

<style scoped lang="scss">
	.documents-page { display: grid; gap: 18px; max-width: 1500px; margin: 0 auto; padding: 22px 28px 30px; }
	.documents-page__heading { display: flex; align-items: center; justify-content: space-between; gap: 18px; }
	.documents-page__eyebrow { color: #7b8781; font-size: 11px; letter-spacing: .08em; text-transform: uppercase; }
	.documents-page__heading h1 { margin: 4px 0 0; color: #202b28; font-size: 24px; font-weight: 600; letter-spacing: -.02em; }
	.documents-page__search { display: flex; align-items: center; gap: 10px; min-height: 48px; padding: 0 14px; border: 1px solid #d8dfdb; border-radius: 6px; background: #fff; color: #78847e; }
	.documents-page__search input { width: 100%; border: 0; outline: 0; background: transparent; color: #29352f; font: inherit; font-size: 14px; }
	.documents-page__tabs { display: flex; gap: 28px; border-bottom: 1px solid #dce3df; }
	.documents-page__tabs button { position: relative; padding: 8px 0 12px; border: 0; background: transparent; color: #66726c; cursor: pointer; font: inherit; font-size: 13px; }
	.documents-page__tabs button.is-active { color: var(--cx-green-ink, #286b55); font-weight: 600; }
	.documents-page__tabs button.is-active::after { position: absolute; right: 0; bottom: -1px; left: 0; height: 3px; border-radius: 3px; background: var(--cx-green-ink, #286b55); content: ''; }
	.documents-page__error { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin: 0; padding: 12px; border: 1px solid #edc9c4; border-radius: 5px; background: #fff4f2; color: #a83327; font-size: 13px; }
	.documents-page__loading, .documents-page__drawer-loading { display: grid; gap: 12px; }
	.document-view { display: grid; gap: 20px; color: #26332d; }
	.document-view__summary { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin: 0; padding: 16px; border: 1px solid #dce3df; border-radius: 6px; background: #fff; }
	.document-view__summary dt { margin-bottom: 5px; color: #77827c; font-size: 11px; }
	.document-view__summary dd { margin: 0; font-size: 13px; font-weight: 500; }
	.document-view__lines-heading { display: flex; align-items: baseline; gap: 10px; }
	.document-view__lines-heading h2 { margin: 0; font-size: 16px; font-weight: 600; }
	.document-view__lines-heading span { color: #7b8781; font-size: 11px; }
	.document-view__lines { overflow: hidden; border: 1px solid #dce3df; border-radius: 6px; background: #fff; }
	.document-view__line { display: grid; gap: 7px; padding: 12px; border-bottom: 1px solid #e6ebe8; }
	.document-view__line:last-child { border-bottom: 0; }
	.document-view__line > div { display: flex; gap: 8px; }
	.document-view__line > div > span { color: #78847e; }
	.document-view__line > span { color: #4f5c55; font-size: 12px; }
	.document-view__note, .document-view__attachment { display: flex; align-items: center; gap: 6px; margin: 0; color: #66726c; font-size: 11px; }
	.document-view__attachment { color: var(--cx-green-ink, #286b55); }
	.document-view__empty { margin: 0; padding: 12px; color: #7d8983; font-size: 12px; }
	@media (max-width: 700px) {
		.documents-page { padding: 16px; }
		.documents-page__heading { align-items: flex-start; flex-direction: column; }
		.documents-page__tabs { gap: 18px; overflow-x: auto; }
	}
</style>
