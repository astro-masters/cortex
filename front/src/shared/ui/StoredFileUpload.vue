<script setup lang="ts">
	import { ref, watch } from 'vue'
	import { useApiClient } from '../api/vue'
	import { type FileResource, uploadStoredFile } from '@/modules/projects/api'

	const props = withDefaults(defineProps<{
		accept: string
		label?: string
		description?: string
		maxSizeBytes?: number
	}>(), {
		label: 'Выберите файл или перетащите его сюда',
		description: '',
		maxSizeBytes: 60 * 1024 * 1024,
	})

	const emit = defineEmits<{
		(e: 'uploaded', file: FileResource): void
		(e: 'uploading', value: boolean): void
		(e: 'error', message: string): void
	}>()

	const client = useApiClient()
	const selectedFile = ref<File | undefined>()
	const uploadedFile = ref<FileResource | null>(null)
	const busy = ref(false)
	const error = ref('')

	watch(selectedFile, file => {
		if (file) void upload()
	})

	async function upload(): Promise<void> {
		const file = selectedFile.value
		if (!file || busy.value || uploadedFile.value) return
		if (file.size > props.maxSizeBytes) {
			showError('Файл превышает допустимый размер 60 МБ.')
			return
		}

		error.value = ''
		busy.value = true
		emit('uploading', true)
		try {
			uploadedFile.value = await uploadStoredFile(client, file)
			emit('uploaded', uploadedFile.value)
		} catch (cause) {
			showError(cause instanceof Error ? cause.message : 'Не удалось загрузить файл.')
		} finally {
			busy.value = false
			emit('uploading', false)
		}
	}

	function showError(message: string): void {
		error.value = message
		emit('error', message)
	}
</script>

<template>
	<div class="stored-file-upload">
		<UFileUpload
			v-model="selectedFile"
			:accept="accept"
			:label="label ?? ''"
			:description="description ?? ''"
			:file-icon="'i-lucide-file-spreadsheet'"
			:file-image="false"
			:disabled="busy || Boolean(uploadedFile)"
			layout="list"
			:multiple="false"
			position="inside"
		/>
		<p v-if="uploadedFile" class="stored-file-upload__stored">Файл сохранён: {{ uploadedFile.originalName }}</p>
		<p v-if="error" class="stored-file-upload__error" role="alert">{{ error }}</p>
	</div>
</template>

<style scoped lang="scss">
	.stored-file-upload {
		display: grid;
		gap: 10px;

		&__error {
			margin: 0;
			color: var(--cx-danger, #a83327);
			font-size: 13px;
		}

		&__stored {
			margin: 0;
			color: var(--cx-green-ink);
			font-size: 12px;
		}
	}
</style>
