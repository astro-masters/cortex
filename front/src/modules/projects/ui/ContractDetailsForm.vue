<script lang="ts" setup>
	import { computed } from 'vue'
	import DynamicForm from '../../../shared/ui/DynamicForm.vue'
	import type { DynamicFormDefinition, DynamicFormResponse, FormOptionItem, FormOptionsLoader, FormState } from '../../../shared/lib/dynamic-form/core'

	const props = defineProps<{ form: DynamicFormResponse | null; state: FormState; errors?: Record<string, string>; optionsLoader?: FormOptionsLoader; busy?: boolean }>()
	const emit = defineEmits<{
		state: [state: FormState, dirtyFields: string[]]
		'field-select': [name: string, item: FormOptionItem | undefined]
	}>()

	const definition = computed<DynamicFormDefinition | null>(() => {
		if (!props.form) return null
		const result = structuredClone(props.form.definition)
		for (const field of result.ui.fields) {
			if (field.name === 'number') {
				field.validationMessages = { ...field.validationMessages, required: 'Укажите номер договора' }
			}
			if (field.name === 'address') {
				field.widget = 'autosuggest'
				field.label = 'Адрес объекта'
				field.placeholder = 'Город, улица, дом'
				field.help = 'Начните вводить адрес и выберите подсказку DaData.'
				field.validationMessages = { ...field.validationMessages, required: 'Укажите адрес объекта' }
				field.datasource = {
					url: '/address-suggestions',
					queryParam: 'query',
					idKey: 'value',
					labelKey: 'value',
					minChars: 3,
					debounceMs: 400,
				}
			}
		}
		return result
	})
</script>

<template>
	<DynamicForm
		v-if="definition"
		:busy="busy"
		:definition="definition"
		:errors="errors"
		:options-loader="optionsLoader"
		:state="state"
		@state="(value, dirty) => emit('state', value, dirty)"
		@field-select="(name, item) => emit('field-select', name, item)"
	/>
</template>
