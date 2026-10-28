<template>
	<UCheckbox
		:model-value="value"
		:label="label"
		:disabled="disabled || field.disabled"
		@update:model-value="updateValue"
	/>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import UCheckbox from '@nuxt/ui/components/Checkbox.vue'
import { formFieldRendererProps } from './rendererProps'

const props = defineProps({
	...formFieldRendererProps,
	label: { type: String, required: true },
})
const emit = defineEmits(['update:modelValue'])

const value = computed(() => props.modelValue === true)

function updateValue(value: boolean | 'indeterminate'): void {
	emit('update:modelValue', value === true)
}
</script>
