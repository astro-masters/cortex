<template>
	<div class="autosuggest-field">
		<UInput
			:model-value="query"
			:placeholder="field.placeholder"
			:disabled="disabled || field.disabled"
			:aria-expanded="isOpen"
			aria-autocomplete="list"
			class="w-full"
			autocomplete="off"
			@focus="isOpen = true"
			@blur="closeMenu"
			@update:model-value="updateQuery"
		/>
		<div v-if="isOpen && menuMessage" class="autosuggest-field__menu" role="status">
			<p class="autosuggest-field__message">{{ menuMessage }}</p>
		</div>
		<ul v-else-if="isOpen && items.length > 0" class="autosuggest-field__menu" role="listbox">
			<li v-for="item in items" :key="item.id" role="option" :aria-selected="item.id === value">
				<button type="button" class="autosuggest-field__option" @mousedown.prevent="selectItem(item)">
					{{ item.label }}
				</button>
			</li>
		</ul>
	</div>
</template>

<script setup lang="ts">
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import UInput from '@nuxt/ui/components/Input.vue'
import {
	mergeFormOptions,
	type FormOptionItem,
	type FormValue,
} from '../../core'
import { formFieldRendererProps } from './rendererProps'

const props = defineProps(formFieldRendererProps)
const emit = defineEmits<{
	(e: 'update:modelValue', value: FormValue | undefined): void
	(e: 'option-select', item: FormOptionItem | undefined): void
}>()

const query = ref('')
const isOpen = ref(false)
const resultItems = ref<FormOptionItem[]>([])
const loading = ref(false)
const loadError = ref('')

let debounceTimer: ReturnType<typeof setTimeout> | undefined
let requestController: AbortController | undefined
let requestSequence = 0

const items = computed(() => mergeFormOptions(
	props.field.initialItems ?? [],
	resultItems.value,
))
const value = computed(() => (
	typeof props.modelValue === 'string' || typeof props.modelValue === 'number'
		? props.modelValue
		: undefined
))
const selectedItem = computed(() => items.value.find(item => item.id === value.value))
const selectedLabel = computed(() => selectedItem.value?.label ?? (typeof value.value === 'string' ? value.value : ''))
const menuMessage = computed(() => {
	if (!isOpen.value || items.value.length > 0) return ''
	if (loading.value) return 'Поиск...'
	if (loadError.value) return loadError.value
	const minChars = props.field.datasource?.minChars ?? 2
	if (query.value.trim().length < minChars) return `Введите минимум ${minChars} символа`
	return 'Ничего не найдено'
})

watch(() => props.modelValue, () => {
	if (!isOpen.value || !query.value) query.value = selectedLabel.value
}, { immediate: true })
watch(query, text => scheduleSearch(text))

onBeforeUnmount(() => clearPendingSearch())

function updateQuery(value: string | number): void {
	const text = String(value)
	query.value = text
	isOpen.value = true
	emit('update:modelValue', text)
	emit('option-select', undefined)
}

function selectItem(item: FormOptionItem): void {
	if (item.id === undefined || item.id === null) return
	query.value = item.title ?? item.code ?? String(item.id)
	isOpen.value = false
	emit('update:modelValue', item.id)
	emit('option-select', item)
}

function closeMenu(): void {
	window.setTimeout(() => {
		isOpen.value = false
		query.value = selectedLabel.value || query.value
	}, 120)
}

function scheduleSearch(text: string): void {
	clearPendingSearch()
	loadError.value = ''
	resultItems.value = []
	const datasource = props.field.datasource
	const normalizedQuery = text.trim()
	if (!datasource || !props.optionsLoader || normalizedQuery.length < (datasource.minChars ?? 2)) {
		return
	}
	debounceTimer = setTimeout(() => void loadItems(normalizedQuery), datasource.debounceMs ?? 300)
}

function clearPendingSearch(): void {
	if (debounceTimer) {
		clearTimeout(debounceTimer)
		debounceTimer = undefined
	}
	requestSequence += 1
	requestController?.abort()
	requestController = undefined
	loading.value = false
}

async function loadItems(search: string): Promise<void> {
	const datasource = props.field.datasource
	if (!datasource || !props.optionsLoader) return
	const sequence = ++requestSequence
	const controller = new AbortController()
	requestController = controller
	loading.value = true
	try {
		const response = await props.optionsLoader({ field: props.field, datasource, query: search, signal: controller.signal })
		if (sequence === requestSequence) resultItems.value = response
	} catch {
		if (sequence === requestSequence && !controller.signal.aborted) {
			resultItems.value = []
			loadError.value = 'Не удалось загрузить варианты'
		}
	} finally {
		if (sequence === requestSequence) loading.value = false
	}
}
</script>

<style scoped lang="scss">
.autosuggest-field {
	position: relative;
	width: 100%;
}

.autosuggest-field__menu {
	position: absolute;
	z-index: 20;
	top: calc(100% + 4px);
	left: 0;
	width: 100%;
	max-height: 240px;
	overflow-y: auto;
	padding: 4px;
	border: 1px solid var(--cx-border);
	border-radius: var(--cx-radius-md);
	background: var(--cx-surface-raised);
	box-shadow: 0 8px 20px rgb(23 33 30 / 12%);
}

.autosuggest-field__message {
	margin: 0;
	padding: 8px 10px;
	color: var(--cx-text-2);
	font-size: 13px;
}

.autosuggest-field__option {
	display: block;
	width: 100%;
	padding: 8px 10px;
	border: 0;
	border-radius: var(--cx-radius-sm);
	background: transparent;
	color: var(--cx-text);
	text-align: left;
	cursor: pointer;
}

.autosuggest-field__option:hover,
.autosuggest-field__option:focus-visible {
	background: var(--cx-surface-2);
	outline: none;
}
</style>
