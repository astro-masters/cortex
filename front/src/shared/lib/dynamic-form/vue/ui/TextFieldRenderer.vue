<script setup lang="ts">
import { computed } from 'vue'
import UInput from '@nuxt/ui/components/Input.vue'
import { vMaska } from 'maska/vue'
import type { MaskaDetail } from 'maska'
import { formFieldRendererProps } from './rendererProps'

const props = defineProps(formFieldRendererProps)
const emit = defineEmits(['update:modelValue'])

const value = computed(() => (
	typeof props.modelValue === 'string' ? props.modelValue : ''
))
const inputOptions = computed(() => {
	const { mask: _mask, ...options } = props.field.rendererOptions ?? {}

	return options
})
const mask = computed(() => {
	const configuredMask = props.field.rendererOptions?.mask

	return typeof configuredMask === 'string' ? configuredMask : undefined
})
const maskOptions = computed(() => ({
	mask: mask.value,
	onMaska: (detail: MaskaDetail): void => {
		emit('update:modelValue', detail.masked)
	},
}))

function updateValue(value: string | number): void {
	emit('update:modelValue', String(value))
}
</script>

<template>
	<UInput
		v-if="mask"
		v-maska="maskOptions"
		v-bind="inputOptions"
		:model-value="value"
		:placeholder="props.field.placeholder"
		:disabled="props.disabled || props.field.disabled"
		class="w-full"
	/>
	<UInput
		v-else
		v-bind="inputOptions"
		:model-value="value"
		:placeholder="props.field.placeholder"
		:disabled="props.disabled || props.field.disabled"
		class="w-full"
		@update:model-value="updateValue"
	/>
</template>
