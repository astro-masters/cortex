<template>
	<UTextarea
		:model-value="value"
		:placeholder="field.placeholder"
		:disabled="disabled || field.disabled"
		class="w-full"
		@update:model-value="updateValue"
	/>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import UTextarea from '@nuxt/ui/components/Textarea.vue'
import { formFieldRendererProps } from './rendererProps'

const props = defineProps(formFieldRendererProps)
const emit = defineEmits(['update:modelValue'])

const value = computed(() => (
	typeof props.modelValue === 'string' ? props.modelValue : ''
))

function updateValue(value: string | number): void {
	emit('update:modelValue', String(value))
}
</script>
