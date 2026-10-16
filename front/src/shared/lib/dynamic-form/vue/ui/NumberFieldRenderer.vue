<template>
	<UInputNumber
		:model-value="value"
		:placeholder="field.placeholder"
		:disabled="disabled || field.disabled"
		:increment="false"
		:decrement="false"
		class="w-full"
		@update:model-value="updateValue"
	/>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import UInputNumber from '@nuxt/ui/components/InputNumber.vue'
import { formFieldRendererProps } from './rendererProps'

const props = defineProps(formFieldRendererProps)
const emit = defineEmits(['update:modelValue'])

const value = computed(() => (
	typeof props.modelValue === 'number' ? props.modelValue : undefined
))

function updateValue(value: number | undefined): void {
	emit('update:modelValue', value)
}
</script>
