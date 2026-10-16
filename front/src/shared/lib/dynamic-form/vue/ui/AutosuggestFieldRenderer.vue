<template>
	<USelectMenu
		v-model:search-term="searchTerm"
		:model-value="value"
		:items="items"
		:placeholder="field.placeholder"
		:disabled="disabled || field.disabled"
		:search-input="{ placeholder: 'Начните вводить для поиска' }"
		ignore-filter
		value-key="id"
		label-key="label"
		class="w-full"
		@update:model-value="updateValue"
	>
		<template #empty>
			<span>{{ emptyMessage }}</span>
		</template>
	</USelectMenu>
</template>

<script setup lang="ts">
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import USelectMenu from '@nuxt/ui/components/SelectMenu.vue'
import {
	mergeFormOptions,
	type FormOptionItem,
	type FormValue,
} from '../../core'
import { formFieldRendererProps } from './rendererProps'

const props = defineProps(formFieldRendererProps)
const emit = defineEmits(['update:modelValue'])

const searchTerm = ref('')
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

const emptyMessage = computed(() => {
	if (loading.value) {
		return 'Поиск...'
	}

	if (loadError.value) {
		return loadError.value
	}

	const minChars = props.field.datasource?.minChars ?? 2

	if (searchTerm.value.trim().length < minChars) {
		return `Введите минимум ${minChars} символа`
	}

	return 'Ничего не найдено'
})

watch(searchTerm, query => {
	scheduleSearch(query)
})

onBeforeUnmount(() => {
	clearPendingSearch()
})

function scheduleSearch(query: string): void {
	clearPendingSearch()
	loadError.value = ''

	const datasource = props.field.datasource
	const normalizedQuery = query.trim()

	if (
		!datasource
		|| !props.optionsLoader
		|| normalizedQuery.length < (datasource.minChars ?? 2)
	) {
		resultItems.value = []
		return
	}

	debounceTimer = setTimeout(() => {
		void loadItems(normalizedQuery)
	}, datasource.debounceMs ?? 300)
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

async function loadItems(query: string): Promise<void> {
	const datasource = props.field.datasource

	if (!datasource || !props.optionsLoader) {
		return
	}

	const currentSequence = ++requestSequence
	const controller = new AbortController()
	requestController = controller
	loading.value = true

	try {
		const response = await props.optionsLoader({
			field: props.field,
			datasource,
			query,
			signal: controller.signal,
		})

		if (currentSequence === requestSequence) {
			resultItems.value = response
		}
	} catch {
		if (currentSequence === requestSequence && !controller.signal.aborted) {
			resultItems.value = []
			loadError.value = 'Не удалось загрузить варианты'
		}
	} finally {
		if (currentSequence === requestSequence) {
			loading.value = false
		}
	}
}

function updateValue(value: FormValue | undefined): void {
	emit('update:modelValue', value)
}
</script>
