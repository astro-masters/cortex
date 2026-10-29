<script setup lang="ts">
import { computed, ref, toRaw, watch } from 'vue'
import {
	createDynamicFormValidator,
	createInitialFormState,
	getFieldLabel,
	getPropertySchema,
	resolveFieldWidget,
	type DynamicFormDefinition,
	type DynamicFormError,
	type FormOptionItem,
	type FormOptionsLoader,
	type FormState,
} from '../lib/dynamic-form/core'
import { nuxtUiFormRenderers } from '../lib/dynamic-form/vue/ui'

const props = withDefaults(defineProps<{
	definition: DynamicFormDefinition
	state?: FormState
	errors?: Record<string, string>
	optionsLoader?: FormOptionsLoader
	submitLabel?: string
	busy?: boolean
}>(), {
	state: () => ({}),
	errors: () => ({}),
	submitLabel: '',
	busy: false,
})

const emit = defineEmits<{
	(e: 'update:state', state: FormState): void
	(e: 'state', state: FormState, dirtyFields: string[]): void
	(e: 'dirtyFields', fields: string[]): void
	(e: 'submit', state: FormState, dirtyFields: string[]): void
	(e: 'field-select', name: string, item: FormOptionItem | undefined): void
}>()

const state = ref<FormState>(createInitialFormState(props.definition, props.state))
const initialState = ref<FormState>(structuredClone(toRaw(state.value)))
const validator = computed(() => createDynamicFormValidator(props.definition.schema, props.definition.ui.fields))
const validationErrors = ref<Record<string, string>>({})
const renderers = nuxtUiFormRenderers

watch(() => [props.definition, props.state] as const, ([definition, value]) => {
	state.value = createInitialFormState(definition, value)
	initialState.value = structuredClone(toRaw(state.value))
	validationErrors.value = {}
}, { deep: true })

function dirtyFields(): string[] {
	return props.definition.ui.fields
		.map(field => field.name)
		.filter(name => JSON.stringify(state.value[name]) !== JSON.stringify(initialState.value[name]))
}

function updateField(name: string, value: FormState[string]): void {
	state.value[name] = value
	const current = { ...state.value }
	const dirty = dirtyFields()
	emit('update:state', current)
	emit('state', current, dirty)
	emit('dirtyFields', dirty)
}

function handleSubmit(): void {
	const errors = indexErrors(validator.value(state.value))
	validationErrors.value = errors
	if (Object.keys(errors).length > 0) {
		return
	}

	emit('submit', { ...state.value }, dirtyFields())
}

function indexErrors(errors: DynamicFormError[]): Record<string, string> {
	return errors.reduce<Record<string, string>>((result, error) => {
		result[error.name] ??= error.message
		return result
	}, {})
}
</script>

<template>
	<form class="dynamic-form" novalidate @submit.prevent="handleSubmit">
		<div class="dynamic-form__fields">
			<UFormField
				v-for="field in definition.ui.fields"
				:key="field.name"
				:label="resolveFieldWidget(field, getPropertySchema(definition.schema, field.name)) === 'checkbox' ? undefined : getFieldLabel(definition, field)"
				:name="field.name"
				:description="field.help"
				:error="props.errors[field.name] ?? validationErrors[field.name]"
			>
				<component
					:is="renderers[resolveFieldWidget(field, getPropertySchema(definition.schema, field.name))]"
					:field="field"
					:property-schema="getPropertySchema(definition.schema, field.name)"
					:model-value="state[field.name]"
					:root-schema="definition.schema"
					v-bind="resolveFieldWidget(field, getPropertySchema(definition.schema, field.name)) === 'checkbox' ? { label: getFieldLabel(definition, field) } : {}"
					:options-loader="optionsLoader"
					:disabled="busy"
					class="dynamic-form__control"
					@update:model-value="updateField(field.name, $event)"
					@option-select="emit('field-select', field.name, $event)"
				/>
			</UFormField>
			<slot name="after-fields" />
		</div>
		<div v-if="$slots.actions || submitLabel" class="dynamic-form__actions">
			<slot name="actions" :state="state" :dirty-fields="dirtyFields()" :submit="handleSubmit">
				<UButton v-if="submitLabel" type="submit" :disabled="busy" :loading="busy">
					{{ submitLabel }}
				</UButton>
			</slot>
		</div>
	</form>
</template>

<style scoped lang="scss">
.dynamic-form {
	display: grid;
	gap: 16px;

	&__fields {
		display: grid;
		gap: 14px;
	}

	&__control {
		width: 100%;
	}

	&__actions {
		min-width: 0;
	}

	&--drawer {
		min-height: 100%;
		grid-template-rows: minmax(0, 1fr) auto;
		gap: 0;

		.dynamic-form__fields {
			align-content: start;
			gap: 18px;
			padding: 4px 0 24px;
		}

		.dynamic-form__actions {
			position: sticky;
			bottom: 0;
			display: flex;
			justify-content: flex-end;
			gap: 8px;
			padding: 16px 0 0;
			border-top: 1px solid var(--cx-border);
			background: var(--cx-surface-raised);
		}
	}
}
</style>
