<script setup lang="ts">
	import { computed, ref } from 'vue'
	import { useRouter } from 'vue-router'
	import ReceiptAttachment from './ReceiptAttachment.vue'
	import ReceiptMaterialsTable from './ReceiptMaterialsTable.vue'
	import ReceiptImportPreview from './ReceiptImportPreview.vue'
	import { useReceiptDraft } from '../composables/useReceiptDraft'

	const router = useRouter()
	const receipt = useReceiptDraft()
	const importInput = ref<HTMLInputElement | null>(null)
	const drawerOpen = ref(false)
	const drawerKind = ref<'unit' | 'zone'>('unit')
	const drawerTarget = ref<{ kind: 'row' | 'preview'; index: number } | null>(null)
	const code = ref('')
	const title = ref('')
	const drawerError = ref('')
	const drawerSaving = ref(false)
	const contractOptions = computed(() => receipt.contracts.value.map(item => ({ label: `${item.number} — ${item.customerTitle}`, value: item.id })))
	const warehouseOptions = computed(() => receipt.contractWarehouses.value.map(item => ({ label: item.title, value: item.id })))
	const versionOptions = computed(() => [{ label: 'Без сметы', value: '__none__' }, ...receipt.estimates.value.map(item => ({
		label: item.label,
		value: item.id
	}))])

	function openDrawer(kind: 'unit' | 'zone', target: 'row' | 'preview', index: number): void {
		if (kind === 'zone' && !receipt.warehouseId.value) {
			receipt.error.value = 'Выберите склад для создания зоны.';
			return
		}
		drawerKind.value = kind
		drawerTarget.value = { kind: target, index }
		code.value = ''
		title.value = ''
		drawerError.value = ''
		drawerOpen.value = true
	}

	async function saveReference(): Promise<void> {
		if (!code.value.trim() || !title.value.trim() || !drawerTarget.value) {
			drawerError.value = 'Укажите код и название.';
			return
		}
		drawerSaving.value = true
		drawerError.value = ''
		try {
			const item = drawerKind.value === 'unit' ? await receipt.addUnit(code.value, title.value) : await receipt.addZone(code.value, title.value)
			const target = drawerTarget.value
			if (target.kind === 'row') {
				const row = receipt.rows.value.find(row => row.key === target.index)
				if (row) {
					if (drawerKind.value === 'unit') {
						row.metricId = item.id;
						row.productId = null
					} else row.zoneId = item.id
				}
			} else {
				const line = receipt.preview.value?.lines[target.index]
				if (line) {
					if (drawerKind.value === 'unit') line.metricId = item.id
					else line.zoneId = item.id
				}
			}
			drawerOpen.value = false
		} catch (cause) { drawerError.value = cause instanceof Error ? cause.message : 'Не удалось создать запись.' } finally { drawerSaving.value = false }
	}

	async function chooseImport(event: Event): Promise<void> {
		const input = event.target as HTMLInputElement
		const file = input.files?.[0]
		if (file) await receipt.openImport(file)
		input.value = ''
	}
</script>

<template>
	<section class="receipt-editor">
		<header class="receipt-editor__heading">
			<div><h1>Приёмка материалов</h1><span>{{ receipt.posted.value ? 'Проведён' : (receipt.documentId.value ? 'Черновик сохранён' : 'Черновик') }}</span>
			</div>
			<div class="receipt-editor__actions">
				<UButton color="neutral" variant="outline" :loading="receipt.importing.value" :disabled="receipt.posted.value || receipt.saving.value || receipt.posting.value || receipt.loadingDraft.value" @click="importInput?.click()">
					Импорт XML / ZIP ЭДО
				</UButton>
				<UButton color="neutral" variant="outline" icon="i-lucide-files" :to="{ name: 'warehouse-document-drafts' }">Все черновики</UButton>
				<UButton color="neutral" variant="outline" icon="i-lucide-arrow-left" @click="router.push({ name: 'warehouse-documents' })">К документам
				</UButton>
			</div>
			<input ref="importInput" type="file" accept=".xml,.zip,application/xml,application/zip" hidden @change="chooseImport" />
		</header>
		<div v-if="receipt.loading.value" class="receipt-editor__loading">
			<USkeleton class="h-40 w-full" />
			<USkeleton class="h-80 w-full" />
		</div>
		<template v-else>
			<section class="receipt-metadata" aria-label="Реквизиты документа">
				<div class="receipt-metadata__fields">
					<label><span>Договор</span>
						<USelect :model-value="receipt.contractId.value" :items="contractOptions" placeholder="Выберите договор" :disabled="receipt.posted.value || receipt.saving.value || receipt.importing.value || receipt.loadingDraft.value || !!receipt.preview.value" class="w-full" @update:model-value="value => receipt.changeContract(String(value ?? ''))" />
					</label>
					<label v-if="receipt.contractId.value"><span>Склад</span>
						<USelect v-model="receipt.warehouseId.value" :items="warehouseOptions" :placeholder="warehouseOptions.length ? 'Выберите склад' : 'Нет складов для договора'" :disabled="receipt.posted.value || receipt.saving.value || receipt.importing.value || receipt.loadingDraft.value || !warehouseOptions.length" class="w-full" />
					</label>
					<label v-if="!receipt.preview.value"><span>Номер документа</span><input v-model="receipt.documentNumber.value" :disabled="receipt.posted.value || receipt.saving.value || receipt.loadingDraft.value" maxlength="100" /></label>
					<label v-if="!receipt.preview.value"><span>Дата</span><input v-model="receipt.documentDate.value" :disabled="receipt.posted.value || receipt.saving.value || receipt.loadingDraft.value" type="date" /></label>
					<label><span>Проект / текущая версия сметы</span>
						<USelect :model-value="receipt.estimateVersionId.value || '__none__'" :items="versionOptions" placeholder="Без сметы" :disabled="!receipt.contractId.value || receipt.posted.value || receipt.saving.value || receipt.importing.value || receipt.loadingDraft.value" class="w-full" @update:model-value="value => receipt.changeVersion(value === '__none__' ? '' : String(value ?? ''))" />
					</label>
				</div>
				<ReceiptAttachment v-if="!receipt.preview.value" :file-name="receipt.sourceFileName.value" :disabled="receipt.posted.value || receipt.saving.value || receipt.posting.value || receipt.loadingDraft.value || receipt.importedSource.value" @uploaded="receipt.onFileUploaded" @error="message => receipt.error.value = message" />
			</section>
			<UAlert v-if="receipt.latestDraft.value && receipt.latestDraft.value.id !== receipt.documentId.value && !receipt.preview.value" class="receipt-editor__draft-alert" color="warning" icon="i-lucide-triangle-alert" title="Для этого склада есть черновик приёмки" description="Вы можете продолжить работу с последним черновиком или открыть список черновиков.">
				<template #actions>
					<UButton color="warning" :loading="receipt.loadingDraft.value" @click="receipt.loadLatestDraft">Загрузить черновик</UButton>
					<UButton color="warning" variant="outline" :disabled="receipt.loadingDraft.value" :to="{ name: 'warehouse-document-drafts' }">Все черновики</UButton>
				</template>
			</UAlert>
			<p v-if="receipt.error.value" class="receipt-editor__error" role="alert">{{ receipt.error.value }}</p>
			<p v-if="receipt.estimateError.value" class="receipt-editor__error" role="status">{{ receipt.estimateError.value }}</p>
			<ReceiptImportPreview v-if="receipt.preview.value" :preview="receipt.preview.value" :file-name="receipt.previewFileName.value" :units="receipt.units.value" :zones="receipt.zones.value" :busy="receipt.importing.value" @cancel="receipt.preview.value = null" @confirm="receipt.confirmImport" @add-unit="index => openDrawer('unit', 'preview', index)" @add-zone="index => openDrawer('zone', 'preview', index)" />
			<template v-else>
				<ReceiptMaterialsTable :rows="receipt.rows.value" :units="receipt.units.value" :zones="receipt.zones.value" :positions="receipt.positions.value" :version-id="receipt.estimateVersionId.value" :bulk-position-id="receipt.bulkPositionId.value" :disabled="receipt.posted.value || receipt.saving.value || receipt.posting.value || receipt.loadingDraft.value" @add-row="receipt.addRow" @remove-row="receipt.removeRow" @add-unit="key => openDrawer('unit', 'row', key)" @add-zone="key => openDrawer('zone', 'row', key)" @bulk-position="value => receipt.bulkPositionId.value = value" @apply-bulk="receipt.applyBulk" />
				<footer class="receipt-editor__footer"><span>Черновик не изменяет остатки и не создаёт товары</span>
					<div>
						<UButton color="neutral" variant="outline" :loading="receipt.saving.value" :disabled="receipt.posted.value || receipt.posting.value || receipt.loadingDraft.value" @click="receipt.saveDraft">
							Сохранить черновик
						</UButton>
						<UButton :loading="receipt.posting.value" :disabled="receipt.posted.value || receipt.loadingDraft.value || !receipt.warehouseId.value" @click="receipt.postReceipt">
							Провести приход
						</UButton>
					</div>
				</footer>
			</template>
		</template>
		<UDrawer v-model:open="drawerOpen" direction="right" :title="drawerKind === 'unit' ? 'Новая единица измерения' : 'Новая зона склада'" description="Укажите название и код" :ui="{ overlay: 'z-[100]', content: 'cortex-grid-drawer z-[101]' }">
			<template #body>
				<form class="reference-form" @submit.prevent="saveReference"><label>Название
					<input v-model="title" :maxlength="drawerKind === 'unit' ? 100 : 255" required /></label><label>Код
					<input v-model="code" :maxlength="drawerKind === 'unit' ? 64 : 100" required /></label>
					<p v-if="drawerError" class="receipt-editor__error" role="alert">{{ drawerError }}</p>
					<div>
						<UButton color="neutral" variant="outline" :disabled="drawerSaving" @click="drawerOpen = false">Отмена</UButton>
						<UButton type="submit" :loading="drawerSaving">Добавить</UButton>
					</div>
				</form>
			</template>
		</UDrawer>
	</section>
</template>
<style scoped lang="scss">
	.receipt-editor {
		max-width: 1500px;
		margin: 0 auto;
		padding: 22px 28px 30px;
		color: #202b28;

		&__breadcrumb {
			margin-bottom: 20px;
			color: #75817b;
			font-size: 11px;
		}

		&__breadcrumb a {
			color: inherit;
		}

		&__heading {
			display: flex;
			justify-content: space-between;
			gap: 20px;
			margin-bottom: 18px;
		}

		&__heading h1 {
			display: inline;
			margin-right: 12px;
			font-size: 24px;
			font-weight: 600;
		}

		&__heading span {
			color: #596b60;
			font-size: 12px;
		}

		&__actions, &__footer > div {
			display: flex;
			gap: 9px;
		}

		&__loading {
			display: grid;
			gap: 16px;
		}

		&__draft-alert { margin-bottom: 14px; }
	&__error {
			margin: 12px 0;
			padding: 10px;
			border: 1px solid #edc9c4;
			border-radius: 5px;
			background: #fff4f2;
			color: #a83327;
			font-size: 13px;
		}

		&__footer {
			display: flex;
			justify-content: space-between;
			align-items: center;
			gap: 18px;
			margin-top: 18px;
			padding: 14px 18px;
			border: 1px solid #dce3df;
			border-radius: 7px;
			background: #fff;
			font-size: 12px;
			color: #76827c;
		}

		@media (max-width: 720px) {
			padding: 16px;
			&__heading, &__footer, &__actions {
				align-items: stretch;
				flex-direction: column;
			}
		}
	}

	.receipt-metadata {
		display: grid;
		gap: 18px;
		margin-bottom: 14px;
		padding: 22px;
		border: 1px solid #dce3df;
		border-radius: 7px;
		background: #fff;

		&__fields {
			display: grid;
			grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
			gap: 18px;
		}

		label {
			display: grid;
			gap: 7px;
			color: #66726c;
			font-size: 11px;
		}

		label :deep(button[data-slot='base']) {
			min-height: 38px;
		}

		input, select {
			width: 100%;
			min-height: 38px;
			padding: 8px 11px;
			border: 1px solid #d8dfdb;
			border-radius: 5px;
			background: #fff;
			color: #35413b;
			font-size: 13px;
		}
	}

	.reference-form {
		display: grid;
		gap: 16px;
	}

	.reference-form label {
		display: grid;
		gap: 6px;
		font-size: 13px;
	}

	.reference-form input {
		padding: 10px;
		border: 1px solid #d8dfdb;
		border-radius: 5px;
	}
</style>
