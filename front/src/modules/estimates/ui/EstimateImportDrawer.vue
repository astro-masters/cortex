<script lang="ts" setup>
	import { computed, ref, watch } from 'vue'
	import { useStyledToast } from '@/app/composable/useStyledToast'
	import { useApiClient } from '@/shared/api'
	import StoredFileUpload from '../../../shared/ui/StoredFileUpload.vue'
	import { type ContractResource, type FileResource, loadContracts } from '../../projects/api'
	import { useEstimateImport } from '../model/useEstimateImport'
	import EstimateImportPreview from './EstimateImportPreview.vue'
	import EstimateImportProgress from './EstimateImportProgress.vue'

	const props = defineProps<{ open: boolean; contractId?: string | null; contractNumber?: string }>()
	const emit = defineEmits<{ 'update:open': [value: boolean]; published: [] }>()
	const client = useApiClient()
	const flow = useEstimateImport()
	const toast = useStyledToast()
	const contracts = ref<ContractResource[]>([])
	const selectedContractId = ref(props.contractId ?? '')
	const contractLoadError = ref('')
	const selectedFile = ref<FileResource | null>()
	const uploadError = ref('')
	const fileUploading = ref(false)
	const contractOptions = computed(() => contracts.value.map(contract => ({
		label: `${contract.number} · ${contract.customerTitle}`,
		value: contract.id,
	})))
	const selectedContract = computed(() => contracts.value.find(item => item.id === selectedContractId.value))
	const canStart = computed(() => Boolean(selectedFile.value?.id && selectedContractId.value && !flow.isLoading))
	const isPublished = computed(() => flow.activeImport?.state === 'published')
	let importToastId: string | number | null = null
	let importToastPhase = ''
	const notifiedPreviewImports = new Set<string>()

	watch(() => [
		flow.activeImport?.id,
		flow.activeImport?.state,
		flow.activeImport?.rowsCount,
		flow.activeImport?.errorsCount,
		flow.activeImport?.warningsCount,
		flow.task?.state,
		flow.task?.stage,
		flow.task?.current,
		flow.task?.total,
		flow.currentMessage,
		flow.isConnected,
		flow.isReconnecting,
		flow.isLoading,
		flow.isConfirming,
		flow.localStage,
		flow.error,
	], showImportToast, { immediate: true })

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

	watch(selectedContractId, value => {
		if (!value || props.contractId) return
		flow.prepareContract(value)
	})

	watch(() => flow.activeImport?.id, (current, previous) => {
		if (previous && !current) selectedFile.value = null
	})

	async function clearResults(): Promise<void> {
		if (await flow.clearImport()) {
			selectedFile.value = null
			uploadError.value = ''
			clearImportToast()
		}
	}

	async function beginImport(): Promise<void> {
		if (!selectedFile.value || !selectedContractId.value) return
		const currentContract = selectedContract.value
		showImportToastState('processing', {
			title: 'Разбор сметы',
			description: 'Создаём задачу обработки…',
			color: 'info',
			icon: 'i-lucide-loader-circle',
			duration: 0,
			close: false,
			progress: false,
		})
		await flow.startFromStoredFile(selectedFile.value.id, selectedContractId.value, currentContract?.number ?? props.contractNumber ?? '')
		showImportToast()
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

	function showImportToast(): void {
		const importState = flow.activeImport?.state
		const taskState = flow.task?.state
		const isProcessing = flow.localStage === 'uploading'
			|| flow.localStage === 'loading_preview' && importToastPhase === 'processing'
			|| flow.isConfirming
			|| flow.localStage === 'queued' && flow.isLoading
			|| taskState === 'queued'
			|| taskState === 'running'
			|| importState === 'queued'
			|| importState === 'publishing'
		if (isProcessing) {
			const isPublishing = importState === 'publishing' || flow.task?.stage === 'publishing'
			const progress = typeof flow.task?.current === 'number' && typeof flow.task.total === 'number'
				? `${flow.task.current} из ${flow.task.total} строк`
				: ''
			const connection = flow.isReconnecting
				? 'Восстанавливаем связь с обработкой сметы.'
				: (flow.task && !flow.isConnected ? 'Связь временно недоступна. Повторяем подключение.' : '')
			showImportToastState('processing', {
				title: isPublishing ? 'Публикация версии сметы' : 'Разбор сметы',
				description: [connection, flow.error, flow.currentMessage, progress].filter(Boolean).join(' · ') || 'Подготавливаем обработку файла…',
				color: 'info',
				icon: 'i-lucide-loader-circle',
				duration: 0,
				close: false,
				progress: false,
			})
			return
		}

		if (importState === 'failed' || taskState === 'failed') {
			showImportToastState('failed', {
				title: 'Не удалось обработать смету',
				description: flow.error || flow.currentMessage || 'Проверьте состояние импорта и повторите обработку.',
				color: 'error',
				icon: 'i-lucide-circle-x',
				duration: 7000,
			})
			return
		}

		if (flow.error) {
			showImportToastState('error', {
				title: 'Ошибка импорта сметы',
				description: flow.error,
				color: 'error',
				icon: 'i-lucide-circle-x',
				duration: 7000,
			})
			return
		}

		if (importState === 'published') {
			showImportToastState('published', {
				title: 'Версия сметы опубликована',
				description: `${flow.activeImport?.rowsCount ?? 0} строк добавлено в договор.`,
				color: 'success',
				icon: 'i-lucide-circle-check',
				duration: 7000,
			})
			return
		}

		if (importState === 'preview_ready' || taskState === 'waiting_user') {
			const id = flow.activeImport?.id
			if (!id || wasPreviewNotified(id)) {
				if (importToastPhase === 'processing') clearImportToast()
				return
			}
			if (importToastPhase === 'preview_ready') clearImportToast()
			markPreviewNotified(id)
			showImportToastState('preview_ready', {
				title: 'Разбор сметы завершён',
				description: `${flow.activeImport?.rowsCount ?? 0} строк · ${flow.activeImport?.errorsCount ?? 0} ошибок · ${flow.activeImport?.warningsCount ?? 0} предупреждений. Предпросмотр готов.`,
				color: 'success',
				icon: 'i-lucide-list-checks',
				duration: 7000,
			})
			return
		}

		clearImportToast()
	}

	function wasPreviewNotified(id: string): boolean {
		if (notifiedPreviewImports.has(id)) return true
		try {
			return sessionStorage.getItem(`cortex.estimate-import.preview-notified:${id}`) === '1'
		} catch {
			return false
		}
	}

	function markPreviewNotified(id: string): void {
		notifiedPreviewImports.add(id)
		try {
			sessionStorage.setItem(`cortex.estimate-import.preview-notified:${id}`, '1')
		} catch {
			// Уведомление останется однократным на время жизни компонента.
		}
	}

	function clearImportToast(): void {
		if (importToastId !== null) toast.remove(importToastId)
		importToastId = null
		importToastPhase = ''
	}

	function showImportToastState(phase: string, options: Parameters<typeof toast.add>[0]): void {
		if (importToastPhase === phase) {
			if (options.duration === 0 && importToastId !== null) toast.update(importToastId, options)
			return
		}
		if (importToastId !== null) toast.remove(importToastId)
		importToastPhase = phase
		importToastId = toast.add(options)
	}
</script>

<template>
	<UDrawer
		:handle="false"
		:open="open"
		:title="'Импорт сметы'"
		:ui="{ overlay: 'z-40', content: 'z-50 estimate-import-drawer' }"
		direction="bottom"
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
					<UFormField v-if="!contractId" label="Договор" class="estimate-import__contract">
						<USelect
							v-model="selectedContractId"
							:items="contractOptions"
							class="w-full"
							label-key="label"
							placeholder="Выберите договор"
							:ui="{ content: 'z-[60]' }"
							value-key="value"
						/>
					</UFormField>
					<p v-if="contractLoadError" class="estimate-import__error" role="alert">{{ contractLoadError }}</p>

					<template v-if="flow.activeImport">
						<EstimateImportProgress
							:import-resource="flow.activeImport"
							:loading="flow.isLoading"
							:stage="flow.localStage"
							:task="flow.task"
						/>
						<EstimateImportPreview
							v-if="flow.activeImport.state === 'preview_ready' || flow.activeImport.state === 'publishing' || isPublished"
							:busy="flow.isLoading || flow.isConfirming || flow.isClearing"
							:import-resource="flow.activeImport"
							:issues="flow.issues"
							:rows="flow.rows"
							:save-row="flow.saveRow"
						/>
						<div class="estimate-import__actions">
							<UButton v-if="flow.canConfirm" :disabled="flow.isConfirming || flow.isClearing" :loading="flow.isConfirming" @click="flow.confirm">Опубликовать новую
								версию
							</UButton>
							<p v-else-if="flow.activeImport.state === 'preview_ready' && flow.activeImport.errorsCount > 0" class="estimate-import__blocked">
								Исправьте ошибки перед публикацией.</p>
							<UButton v-if="flow.task?.state === 'failed'" :disabled="flow.isClearing" variant="outline" @click="flow.retry">Повторить обработку</UButton>
							<UButton
								v-if="flow.activeImport.state === 'preview_ready' || flow.activeImport.state === 'failed'"
								color="neutral"
								variant="outline"
								:disabled="flow.isLoading || flow.isConfirming || flow.localStage === 'loading_preview' || (flow.task?.state !== 'waiting_user' && flow.task?.state !== 'failed')"
								:loading="flow.isClearing"
								@click="clearResults"
							>Очистить результаты</UButton>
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
						<UButton :disabled="!canStart || fileUploading" :loading="flow.isLoading" @click="beginImport">Начать разбор</UButton>
					</template>
				</div>
			</div>
		</template>
	</UDrawer>
</template>

<style lang="scss">
	.estimate-import-drawer {
		width: 100vw !important;
		max-width: 100vw !important;
		height: 95dvh !important;
		max-height: 100dvh !important;
	}

</style>
<style lang="scss" scoped>
	.estimate-import {
		display: flex;
		flex-direction: column;
		height: 100%;
		background: var(--cx-surface);
		color: var(--cx-text);
		width: 100%;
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
