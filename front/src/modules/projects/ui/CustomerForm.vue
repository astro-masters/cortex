<script lang="ts" setup>
	import DynamicForm from '../../../shared/ui/DynamicForm.vue'
	import type { DynamicFormResponse, FormState } from '../../../shared/lib/dynamic-form/core'

	defineProps<{ form: DynamicFormResponse | null; state: FormState; errors?: Record<string, string>; busy?: boolean }>()
	const emit = defineEmits<{ state: [state: FormState, dirtyFields: string[]] }>()
</script>

<template>
	<DynamicForm
		v-if="form"
		:busy="busy"
		:definition="form.definition"
		:errors="errors"
		:state="state"
		@state="(value, dirty) => emit('state', value, dirty)"
	/>
</template>
