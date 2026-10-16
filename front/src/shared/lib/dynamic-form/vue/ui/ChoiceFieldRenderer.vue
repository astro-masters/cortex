<template>
	<USelectMenu
		:model-value="value"
		:items="items"
		:multiple="field.widget === 'multiselect'"
		:placeholder="field.placeholder"
		:disabled="disabled || field.disabled"
		value-key="id"
		label-key="label"
		class="w-full"
		@update:model-value="updateValue"
	/>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import USelectMenu from '@nuxt/ui/components/SelectMenu.vue'
import { normalizeFormOptions, type FormValue } from '../../core'
import { formFieldRendererProps } from './rendererProps'

const props = defineProps(formFieldRendererProps)
const emit = defineEmits(['update:modelValue'])

const items = computed(() => normalizeFormOptions(props.field.items ?? []))
const value = computed(() => {
	if (Array.isArray(props.modelValue)) {
		return props.modelValue.filter(
			(item): item is string | number => (
				typeof item === 'string' || typeof item === 'number'
			),
		)
	}

	return typeof props.modelValue === 'string' || typeof props.modelValue === 'number'
		? props.modelValue
		: undefined
})

function updateValue(value: FormValue | undefined): void {
	emit('update:modelValue', value)
}
</script>
