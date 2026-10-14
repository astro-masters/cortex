<script lang="ts" setup>
	import DynamicForm from '../../../shared/ui/DynamicForm.vue'
	import type { CustomerRequisitesFormResponse } from '../api'
	import type { FormState } from '../../../shared/lib/dynamic-form/core'

	defineProps<{ form: CustomerRequisitesFormResponse | null; state: FormState; busy?: boolean; readOnly?: boolean }>()
	const emit = defineEmits<{ state: [state: FormState, dirtyFields: string[]] }>()
</script>

<template>
	<DynamicForm
		v-if="form"
		:busy="busy || readOnly"
		:definition="form.definition"
		:state="state"
		@state="(value, dirty) => emit('state', value, dirty)"
	/>
</template>
