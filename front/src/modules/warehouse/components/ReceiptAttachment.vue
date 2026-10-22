<script setup lang="ts">
	import { ref } from 'vue'
	import { useApiClient } from '@/shared/api'
	import { uploadStoredFile, type FileResource } from '@/modules/projects/api'

	const props = defineProps<{ fileName: string; disabled?: boolean }>()
	const emit = defineEmits<{
		(e: 'uploaded', file: FileResource): void
		(e: 'error', message: string): void
	}>()
	const client = useApiClient()
	const fileInput = ref<HTMLInputElement | null>(null)
	const uploading = ref(false)

	async function upload(event: Event): Promise<void> {
		const input = event.target as HTMLInputElement
		const file = input.files?.[0]
		if (!file) return
		uploading.value = true
		try {
			emit('uploaded', await uploadStoredFile(client, file))
		} catch (cause) {
			emit('error', cause instanceof Error ? cause.message : 'Не удалось загрузить файл.')
		} finally {
			uploading.value = false
			input.value = ''
		}
	}
</script>

<template>
	<div class="receipt-attachment">
		<UIcon name="i-lucide-paperclip" aria-hidden="true" />
		<span v-if="fileName" class="receipt-attachment__name">{{ fileName }}</span>
		<span v-else class="receipt-attachment__empty">Накладная не прикреплена</span>
		<button type="button" :disabled="disabled || uploading" @click="fileInput?.click()">
			{{ uploading ? 'Загрузка…' : (fileName ? 'Заменить' : 'Прикрепить файл') }}
		</button>
		<input ref="fileInput" type="file" accept=".pdf,.jpg,.jpeg,.png,.xlsx,.xls" hidden :disabled="disabled || uploading" @change="upload" />
	</div>
</template>

<style scoped lang="scss">
	.receipt-attachment { display: flex; align-items: center; gap: 9px; color: #69756f; font-size: 12px; }
	.receipt-attachment__name { color: #48564f; }
	.receipt-attachment__empty { color: #828c87; }
	.receipt-attachment button { padding: 0; border: 0; background: transparent; color: var(--cx-green-ink, #286b55); cursor: pointer; font: inherit; font-weight: 600; }
	.receipt-attachment button:disabled { opacity: .5; cursor: wait; }
</style>
