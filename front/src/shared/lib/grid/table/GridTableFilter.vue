<script setup lang="ts">
	import { computed, ref, watch } from 'vue'
	import UBadge from '@nuxt/ui/components/Badge.vue'
	import UIcon from '@nuxt/ui/components/Icon.vue'
	import UPopover from '@nuxt/ui/components/Popover.vue'
	import {
		type FormFieldUi,
		type FormJsonSchema,
		type FormOptionsLoader,
		type FormState,
		getFieldLabel,
		getPropertySchema,
		type JsonSchemaProperty,
		normalizeFormOptions,
		resolveFieldWidget
	} from '@/shared/lib/dynamic-form/core'
	import { nuxtUiFormRenderers } from '@/shared/lib/dynamic-form/vue/ui'
	import type { GridTableFilterField, GridTableFilterValue } from './types'

	const props = withDefaults(defineProps<{
		fields?: GridTableFilterField[]
		searchTitle?: string
		optionsLoader?: FormOptionsLoader
		modelValue?: GridTableFilterValue
	}>(), {
		fields: () => [],
		searchTitle: '',
		modelValue: () => ({ search: '', values: {} }),
	})

	const emit = defineEmits<{
		(e: 'apply', apply: GridTableFilterValue): void
		(e: 'update:modelValue', value: GridTableFilterValue): void
	}>()

	const search = ref('')
	const open = ref(false)
	const draft = ref<FormState>({})
	const applied = ref<FormState>({})
	const renderers = nuxtUiFormRenderers

	const schema = computed<FormJsonSchema>(() => ({
		type: 'object',
		properties: Object.fromEntries(props.fields.map(field => [field.name, field.schema ?? inferSchema(field)])),
	}))
	const definition = computed(() => ({ version: 1 as const, schema: schema.value, ui: { fields: props.fields } }))
	const activeFields = computed(() => props.fields.filter(field => hasValue(applied.value[field.name])))
	const searchPlaceholder = computed(() => activeFields.value.length || search.value ? '' : `Поиск по ${props.searchTitle}`)

	watch(() => props.modelValue, (value) => {
		search.value = value.search
		applied.value = compactValues(value.values)
		draft.value = { ...applied.value }
	}, { deep: true, immediate: true })
	watch(() => props.fields, (fields) => {
		const names = new Set(fields.map(field => field.name))
		draft.value = pickFields(draft.value, names)
		applied.value = pickFields(applied.value, names)
	}, { deep: true })
	watch(open, (isOpen) => {
		if (isOpen) draft.value = { ...applied.value }
	})

	function inferSchema(field: FormFieldUi): JsonSchemaProperty {
		const widget = field.widget
		if (widget === 'checkbox') return { type: 'boolean', title: field.label }
		if (widget === 'number') return { type: 'number', title: field.label }
		if (widget === 'multiselect') return { type: 'array', items: { type: 'string' }, title: field.label }
		if (widget === 'datetime') return { type: 'string', format: 'date-time', title: field.label }
		return { type: 'string', title: field.label }
	}

	function pickFields(source: FormState, names: Set<string>): FormState {
		return Object.fromEntries(Object.entries(source).filter(([name]) => names.has(name)))
	}

	function hasValue(value: FormState[string]): boolean {
		if (value === undefined || value === null) return false
		if (typeof value === 'string') return value.trim() !== ''
		if (value instanceof Array) return value.length > 0
		return true
	}

	function fieldValueLabel(field: GridTableFilterField): string {
		const value = applied.value[field.name]
		const options = normalizeFormOptions(field.items ?? [])
		if (value instanceof Array) {
			return value.map(item => options.find(option => option.id === item)?.label ?? String(item)).join(', ')
		}
		if (typeof value === 'boolean') return value ? 'Да' : 'Нет'
		if (value !== undefined && value !== null) return options.find(option => option.id === value)?.label ?? String(value)
		return String(value ?? '')
	}

	function apply(): void {
		applied.value = compactValues(draft.value)
		open.value = false
		emitFilter()
	}

	function cancel(): void {
		close()
	}

	function reset(): void {
		search.value = ''
		draft.value = {}
		applied.value = {}
		open.value = false
		emitFilter()
	}

	function close(): void {
		draft.value = { ...applied.value }
		open.value = false
	}

	function removeField(name: string): void {
		const next = { ...applied.value }
		delete next[name]
		applied.value = next
		draft.value = { ...next }
		emitFilter()
	}

	function clearSearch(): void {
		search.value = ''
		emitFilter()
	}

	function compactValues(values: FormState): FormState {
		return Object.fromEntries(Object.entries(values).filter(([, value]) => hasValue(value)))
	}

	function emitFilter(): void {
		const value = { search: search.value.trim(), values: { ...applied.value } }
		emit('update:modelValue', value)
		emit('apply', value)
	}
</script>

<template>
	<div class="grid-table-filter-wrap" :class="{ 'grid-table-filter-wrap--actions-only': !fields.length && !searchTitle }">
		<div v-if="fields.length || searchTitle" class="grid-table-filter">
			<UPopover v-if="fields.length" v-model:open="open" :content="{ align: 'start', side: 'bottom', sideOffset: 6 }" :ui="{ content: 'grid-table-filter__popover' }">
				<div class="grid-table-filter__search" @click="open = true">
					<div class="grid-table-filter__tokens">
						<UBadge v-for="field in activeFields" :key="field.name" color="primary" variant="subtle" class="grid-table-filter__badge">
							<span class="grid-table-filter__badge-label">{{ getFieldLabel(definition, field) }}: {{ fieldValueLabel(field) }}</span>
							<button type="button" :aria-label="`Сбросить фильтр «${getFieldLabel(definition, field)}»`" @click.stop="removeField(field.name)">
								<UIcon name="i-lucide-x" class="size-3.5" />
							</button>
						</UBadge>
						<input
							v-model="search"
							class="grid-table-filter__input"
							:placeholder="searchPlaceholder"
							:aria-label="`Поиск по ${searchTitle}`"
							@focus="open = true"
							@keydown.enter.prevent="emitFilter"
						/>
					</div>
					<button type="button" class="grid-table-filter__icon-button" aria-label="Применить поиск" @click.stop="emitFilter">
						<UIcon name="i-lucide-search" class="size-5" />
					</button>
					<button v-if="search" type="button" class="grid-table-filter__icon-button" aria-label="Очистить поиск" @click.stop="clearSearch">
						<UIcon name="i-lucide-x" class="size-5" />
					</button>
				</div>

				<template #content>
					<form class="grid-table-filter__panel" @submit.prevent="apply">
						<header class="grid-table-filter__header">
							<strong>Фильтры</strong>
							<UButton icon="i-lucide-x" color="neutral" variant="ghost" size="sm" aria-label="Закрыть фильтр" @click="close" />
						</header>
						<div class="grid-table-filter__fields">
							<div v-for="field in fields" :key="field.name" class="grid-table-filter__field">
								<label class="grid-table-filter__label">{{ getFieldLabel(definition, field) }}</label>
								<component
									:is="renderers[resolveFieldWidget(field, getPropertySchema(schema, field.name))]"
									:field="field"
									:property-schema="getPropertySchema(schema, field.name)"
									:model-value="draft[field.name]"
									:root-schema="schema"
									:options-loader="optionsLoader"
									@update:model-value="draft[field.name] = $event"
								/>
							</div>
						</div>
							<footer class="grid-table-filter__actions">
								<UButton color="primary" type="submit">Применить</UButton>
								<UButton color="neutral" variant="outline" type="button" @click="reset">Сбросить</UButton>
								<UButton color="neutral" variant="outline" type="button" @click="cancel">Отменить</UButton>
						</footer>
					</form>
				</template>
			</UPopover>
			<div v-else class="grid-table-filter__search">
				<div class="grid-table-filter__tokens">
					<UBadge v-for="field in activeFields" :key="field.name" color="primary" variant="subtle" class="grid-table-filter__badge">
						<span class="grid-table-filter__badge-label">{{ getFieldLabel(definition, field) }}: {{ fieldValueLabel(field) }}</span>
						<button type="button" :aria-label="`Сбросить фильтр «${getFieldLabel(definition, field)}»`" @click.stop="removeField(field.name)">
							<UIcon name="i-lucide-x" class="size-3.5" />
						</button>
					</UBadge>
					<input v-model="search" class="grid-table-filter__input" :placeholder="searchPlaceholder" :aria-label="`Поиск по ${searchTitle}`" @keydown.enter.prevent="emitFilter" />
				</div>
				<button type="button" class="grid-table-filter__icon-button" aria-label="Применить поиск" @click="emitFilter">
					<UIcon name="i-lucide-search" class="size-5" />
				</button>
				<button v-if="search" type="button" class="grid-table-filter__icon-button" aria-label="Очистить поиск" @click="clearSearch">
					<UIcon name="i-lucide-x" class="size-5" />
				</button>
			</div>
		</div>
		<div class="grid-table-filter__actions-table">
			<slot name="actions" />
		</div>
	</div>
</template>

<style scoped lang="scss">
	.grid-table-filter-wrap {
		width: 100%;
		display: grid;
		grid-template-columns: minmax(0, 1fr) max-content;
		align-items: center;
		gap: 12px;
	}

	.grid-table-filter-wrap--actions-only {
		grid-template-columns: minmax(0, 1fr);
	}

	.grid-table-filter {
		border: 1px solid var(--cx-border);
		border-radius: var(--cx-radius-lg);
		background: var(--cx-surface-raised);
		box-shadow: var(--cx-shadow-box);
		width: 100%;

		&__actions-table {
			display: flex;
			justify-content: flex-end;
			align-items: center;
			min-height: 62px;
		}
	}

	@media (max-width: 700px) {
		.grid-table-filter-wrap {
			grid-template-columns: minmax(0, 1fr);
		}
		.grid-table-filter__actions-table {
			justify-content: flex-start;
			min-height: 0;
		}
	}

	.grid-table-filter__search {
		display: flex;
		align-items: center;
		gap: 8px;
		min-height: 48px;
		padding: 6px 10px;
		cursor: text;
	}

	.grid-table-filter__tokens {
		display: flex;
		align-items: center;
		flex: 1;
		flex-wrap: wrap;
		gap: 6px;
		min-width: 0;
	}

	.grid-table-filter__badge {
		display: inline-flex;
		align-items: center;
		gap: 4px;
		max-width: min(360px, 100%);
	}

	.grid-table-filter__badge-label {
		overflow: hidden;
		text-overflow: ellipsis;
		white-space: nowrap;
	}

	.grid-table-filter__badge button {
		display: inline-flex;
		flex: 0 0 auto;
		cursor: pointer;
	}

	.grid-table-filter__input {
		flex: 1;
		min-width: 140px;
		outline: none;
		background: transparent;
		color: var(--cx-text);
	}

	.grid-table-filter__input::placeholder {
		color: var(--cx-text-2);
	}

	.grid-table-filter__icon-button {
		display: inline-flex;
		flex: 0 0 auto;
		align-items: center;
		justify-content: center;
		padding: 4px;
		color: var(--cx-text-2);
		cursor: pointer;
	}

	.grid-table-filter__icon-button:hover {
		color: var(--cx-text);
	}

	:global(.grid-table-filter__popover) {
		width: min(860px, calc(100vw - 32px));
		max-height: min(75vh, 720px);
		overflow: auto;
		padding: 0;
		border-color: var(--cx-border);
		background: var(--cx-surface-raised);
		box-shadow: var(--cx-shadow-box);
	}

	.grid-table-filter__panel {
		display: grid;
		gap: 18px;
		padding: 18px 22px;
	}

	.grid-table-filter__header {
		display: flex;
		align-items: center;
		justify-content: space-between;
		color: var(--cx-text);
	}

	.grid-table-filter__fields {
		display: grid;
		gap: 14px;
	}

	.grid-table-filter__field {
		display: grid;
		grid-template-columns: minmax(140px, 3fr) minmax(0, 7fr);
		align-items: center;
		gap: 16px;
	}

	.grid-table-filter__label {
		color: var(--cx-text-2);
		text-align: right;
	}

	.grid-table-filter__actions {
		display: flex;
		justify-content: flex-end;
		gap: 8px;
		padding-top: 14px;
		border-top: 1px solid var(--cx-border);
	}

	@media (max-width: 600px) {
		.grid-table-filter__field {
			grid-template-columns: minmax(0, 1fr);
			gap: 6px;
		}
		.grid-table-filter__label {
			text-align: left;
		}
		.grid-table-filter__panel {
			padding: 14px;
		}
	}
</style>
