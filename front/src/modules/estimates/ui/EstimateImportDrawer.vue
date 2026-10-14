<script lang="ts" setup>
	import { computed, ref, watch } from 'vue'
	import { useApiClient } from '../../../shared/api/vue'
	import StoredFileUpload from '../../../shared/ui/StoredFileUpload.vue'
	import { type ContractResource, type FileResource, loadContracts } from '../../projects/api'
	import { useEstimateImport } from '../model/useEstimateImport'
	import EstimateImportPreview from './EstimateImportPreview.vue'
	import EstimateImportProgress from './EstimateImportProgress.vue'

	const props = defineProps<{ open: boolean; contractId?: string | null; contractNumber?: string }>()
	const emit = defineEmits<{ 'update:open': [value: boolean]; published: [] }>()
	const client = useApiClient()
	const flow = useEstimateImport()
	const contracts = ref<ContractResource[]>([])
	const selectedContractId = ref(props.contractId ?? '')
	const contractLoadError = ref('')
	const selectedFile = ref<FileResource | null>(null)
	const uploadError = ref('')
	const fileUploading = ref(false)
	const selectedContract = computed(() => contracts.value.find(item => item.id === selectedContractId.value))
	const canStart = computed(() => Boolean(selectedFile.value?.id && selectedContractId.value && !flow.isLoading))
	const isPublished = computed(() => flow.activeImport?.state === 'published')

	watch(() => props.contractId, async value => {
		if (value) {
			selectedContractId.value = value
			if (props.open) await flow.restore(value)
		}
	})

	watch(() => props.open, async open => {
		if (!open) return
		if (props.contractId) {
			selectedContractId.value = props.contractId
			await flow.restore(props.contractId)
		} else {
			try { contracts.value = await loadContracts(client) } catch (error) {
				contractLoadError.value = error instanceof Error ? error.message : 'Не удалось загрузить список договоров.'
			}
		}
	})

	watch(selectedContractId, async value => {
		if (!value) return
		const existing = contracts.value.find(item => item.id === value)
		if (existing) await flow.restore(existing.id)
	})

	async function beginImport(): Promise<void> {
		if (!selectedFile.value || !selectedContractId.value) return
		const currentContract = selectedContract.value
		await flow.startFromStoredFile(selectedFile.value.id, selectedContractId.value, currentContract?.number ?? props.contractNumber ?? '')
	}

	function onUpload(file: FileResource): void {
		selectedFile.value = file
		uploadError.value = ''
	}

	function close(): void {
		emit('update:open', false)
	}

	function done(): void {
		emit('published')
		close()
	}
</script>

<template>
	<UDrawer
		:handle="false"
		:open="open"
		:title="'Импорт сметы'"
		:ui="{ overlay: 'z-40', content: 'z-50 estimate-import-drawer' }"
		direction="right"
		@update:open="emit('update:open', $event)"
	>
		<template #content>
			<div class="estimate-import">
				<header class="estimate-import__header">
					<div>
						<span class="estimate-import__eyebrow">Договор {{ selectedContract?.number || props.contractNumber || '—' }}</span>
						<h2>Импорт сметы</h2>
					</div>
					<UButton aria-label="Закрыть импорт" color="neutral" icon="i-lucide-x" variant="ghost" @click="close" />
				</header>

				<div class="estimate-import__body">
					<label v-if="!contractId" class="estimate-import__contract">
						<span>Договор</span>
						<select v-model="selectedContractId">
							<option value="">Выберите договор</option>
							<option v-for="contract in contracts" :key="contract.id" :value="contract.id">{{ contract.number }} · {{
									contract.customerTitle
								}}
							</option>
						</select>
					</label>
					<p v-if="contractLoadError" class="estimate-import__error" role="alert">{{ contractLoadError }}</p>

					<template v-if="flow.activeImport">
						<EstimateImportProgress
							:connected="flow.isConnected"
							:import-resource="flow.activeImport"
							:loading="flow.isLoading"
							:message="flow.currentMessage"
							:reconnecting="flow.isReconnecting"
							:stage="flow.localStage"
							:task="flow.task"
						/>
						<EstimateImportPreview
							v-if="flow.activeImport.state === 'preview_ready' || flow.activeImport.state === 'publishing' || isPublished"
							:busy="flow.isLoading || flow.isConfirming"
							:import-resource="flow.activeImport"
							:issues="flow.issues"
							:rows="flow.rows"
							@resolve-rate="flow.resolveRate"
						/>
						<div v-if="flow.error" class="estimate-import__error" role="alert">{{ flow.error }}</div>
						<div class="estimate-import__actions">
							<UButton v-if="flow.canConfirm" :disabled="flow.isConfirming" :loading="flow.isConfirming" @click="flow.confirm">Опубликовать новую
								версию
							</UButton>
							<p v-else-if="flow.activeImport.state === 'preview_ready' && flow.activeImport.errorsCount > 0" class="estimate-import__blocked">
								Исправьте ошибки и решения сопоставления перед публикацией.</p>
							<UButton v-if="flow.task?.state === 'failed'" variant="outline" @click="flow.retry">Повторить обработку</UButton>
							<UButton v-if="flow.activeImport.state === 'failed'" color="neutral" variant="outline" @click="flow.reset(); selectedFile = null">
								Выбрать другой файл
							</UButton>
							<UButton v-if="isPublished" @click="done">Завершить импорт</UButton>
						</div>
					</template>

					<template v-else>
						<StoredFileUpload
							:description="selectedFile ? `${selectedFile.originalName} загружен; его можно использовать повторно.` : 'Формат XLSX, размер до 60 МБ'"
							accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
							label="Выберите файл сметы"
							@error="uploadError = $event"
							@uploaded="onUpload"
							@uploading="value => { fileUploading = value; flow.setUploading(value) }"
						/>
						<p v-if="uploadError" class="estimate-import__error" role="alert">{{ uploadError }}</p>
						<p v-if="flow.error" class="estimate-import__error" role="alert">{{ flow.error }}</p>
						<p v-if="selectedFile" class="estimate-import__name">{{ selectedFile.originalName }}</p>
						<UButton :disabled="!canStart || fileUploading" :loading="flow.isLoading" @click="beginImport">Начать разбор</UButton>
					</template>
				</div>
			</div>
		</template>
	</UDrawer>
</template>

<style lang="scss">
	.estimate-import-drawer {
		width: min(720px, 100vw) !important;
		max-width: 100vw !important;
	}
</style>
<style lang="scss" scoped>
	.estimate-import {
		display: flex;
		flex-direction: column;
		height: 100%;
		background: var(--cx-surface);
		color: var(--cx-text);
	}

	.estimate-import__header {
		display: flex;
		justify-content: space-between;
		align-items: flex-start;
		gap: 14px;
		padding: 20px 22px;
		border-bottom: 1px solid var(--cx-border);
	}

	.estimate-import__header h2 {
		margin: 4px 0 0;
		font-size: 20px;
	}

	.estimate-import__eyebrow {
		color: var(--cx-green-ink);
		font: 11px var(--cx-font-mono);
		letter-spacing: .08em;
		text-transform: uppercase;
	}

	.estimate-import__body {
		display: grid;
		align-content: start;
		gap: 16px;
		overflow: auto;
		padding: 20px 22px;
	}

	.estimate-import__contract {
		display: grid;
		gap: 6px;
		font-size: 12px;
	}

	.estimate-import__contract select {
		min-height: 36px;
		padding: 6px 10px;
		border: 1px solid var(--cx-border);
		border-radius: var(--cx-radius-md);
		background: var(--cx-surface-raised);
		color: var(--cx-text);
	}

	.estimate-import__actions {
		display: flex;
		flex-wrap: wrap;
		align-items: center;
		gap: 8px;
	}

	.estimate-import__error {
		margin: 0;
		color: var(--cx-danger, #a83327);
		font-size: 13px;
	}

	.estimate-import__blocked, .estimate-import__name {
		margin: 0;
		color: var(--cx-text-2);
		font-size: 12px;
	}

	@media (max-width: 760px) {
		.estimate-import__header {
			padding: 14px;
		}
		.estimate-import__body {
			padding: 14px;
		}
	}
</style>
