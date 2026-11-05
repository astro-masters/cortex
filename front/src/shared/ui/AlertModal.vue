<script setup lang="ts">
	const props = withDefaults(defineProps<{
		title: string
		message: string
		icon: string
		acceptLabel?: string
		dismissLabel?: string
		acceptColor?: 'primary' | 'secondary' | 'success' | 'info' | 'warning' | 'error' | 'neutral'
		busy?: boolean
		error?: string
	}>(), {
		acceptLabel: 'Подтвердить',
		dismissLabel: 'Отмена',
		acceptColor: 'primary',
		busy: false,
		error: '',
	})

	const open = defineModel<boolean>({ required: true })
	const emit = defineEmits<{
		(e: 'accept'): void
		(e: 'dismiss'): void
	}>()

	function dismiss(): void {
		if (open.value && !props.busy) {
			open.value = false
			emit('dismiss')
		}
	}
</script>

<template>
	<UModal v-model:open="open" :title="title" :dismissible="false" :ui="{ overlay: 'alert-modal-overlay z-[200]', content: 'z-[201]' }">
		<template #content>
			<div class="p-4">
				<p v-if="error" class="mb-3" role="alert">{{ error }}</p>
				<div class="mb-3 flex items-center justify-center text-2xl text-warning">
					<UIcon :name="icon" />
				</div>
				<p class="my-8 block text-center">{{ message }}</p>
				<div class="flex justify-center gap-2 mb-2 mt-13">
					<UButton color="neutral" variant="outline" :disabled="busy" @click="dismiss">{{ dismissLabel }}</UButton>
					<UButton :color="acceptColor" :loading="busy" @click="emit('accept')">{{ acceptLabel }}</UButton>
				</div>
			</div>
		</template>
	</UModal>
</template>
