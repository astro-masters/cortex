<script lang="ts" setup>
	import { ref } from 'vue'
	import { useApiClient } from '../../../shared/api/vue'
	import StoredFileUpload from '../../../shared/ui/StoredFileUpload.vue'
	import { attachContractDocument, type ContractDocumentResource, type FileResource } from '../api'

	const props = defineProps<{ contractId: string }>()
	const emit = defineEmits<{
		linked: [document: ContractDocumentResource]
		busy: [value: boolean]
		failed: [message: string]
	}>()
	const client = useApiClient()
	const uploadedFile = ref<FileResource | null>(null)
	const busy = ref(false)
	const error = ref('')

	async function linkFile(file: FileResource | null = uploadedFile.value): Promise<void> {
		if (!file || busy.value) return
		busy.value = true
		emit('busy', true)
		error.value = ''
		try {
			const document = await attachContractDocument(client, props.contractId, file.id)
			emit('linked', document)
		} catch (cause) {
			error.value = cause instanceof Error ? cause.message : 'Файл загружен, но не удалось прикрепить его к договору.'
			emit('failed', error.value)
		} finally {
			busy.value = false
			emit('busy', false)
		}
	}

	function onUploaded(file: FileResource): void {
		uploadedFile.value = file
		void linkFile(file)
	}
</script>

<template>
	<div class="contract-document-upload">
		<StoredFileUpload
			:description="uploadedFile ? `Загружен файл ${uploadedFile.originalName}` : 'DOC, DOCX или PDF, до 60 МБ'"
			accept=".doc,.docx,.pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/pdf"
			label="Документ договора — необязательно"
			@error="emit('failed', $event)"
			@uploaded="onUploaded"
			@uploading="emit('busy', $event)"
		/>
		<div v-if="error" class="contract-document-upload__retry">
			<span role="alert">{{ error }}</span>
			<UButton :disabled="busy" :loading="busy" size="sm" @click="linkFile()">Повторить прикрепление</UButton>
		</div>
	</div>
</template>

<style lang="scss" scoped>
	.contract-document-upload__retry {
		display: flex;
		flex-wrap: wrap;
		align-items: center;
		justify-content: space-between;
		gap: 10px;
		color: var(--cx-danger, #a83327);
		font-size: 13px;
	}
</style>
