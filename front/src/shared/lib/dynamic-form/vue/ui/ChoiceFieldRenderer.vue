<template>
	<div ref="root" class="w-full min-w-0">
	<USelectMenu
		:model-value="value"
		:items="items"
		:multiple="field.widget === 'multiselect'"
		:placeholder="field.placeholder"
		:search-input="{ placeholder: 'Поиск...' }"
		:disabled="disabled || field.disabled"
		value-key="id"
		label-key="label"
		:ui="field.widget === 'multiselect' ? multiselectUi : undefined"
		class="w-full min-w-0"
		@update:model-value="updateValue"
		@update:open="onOpenChange"
	>
		<template #default>
			<span v-if="field.widget === 'multiselect'" class="flex min-w-0 flex-wrap items-center gap-1 overflow-hidden">
				<span v-if="selectedOptions.length === 0" class="text-muted">
					{{ field.placeholder ?? 'Не выбрано' }}
				</span>
				<UBadge
					v-for="option in visibleSelectedOptions"
					:key="option.id"
					color="neutral"
					variant="subtle"
					size="sm"
					class="min-w-0 max-w-[45%] truncate"
				>
					{{ option.label }}
				</UBadge>
				<UBadge
					v-if="hiddenSelectedCount > 0"
					color="neutral"
					variant="outline"
					size="sm"
				>
					ещё {{ hiddenSelectedCount }}
				</UBadge>
			</span>
			<span v-else-if="value !== undefined && value !== null && value !== ''">
				{{ getOptionLabel(value) }}
			</span>
			<span v-else>{{ field.placeholder ?? '\u00a0' }}</span>
		</template>
	</USelectMenu>
	</div>
</template>

<script setup lang="ts">
import { computed, nextTick, useTemplateRef } from 'vue'
import USelectMenu from '@nuxt/ui/components/SelectMenu.vue'
import UBadge from '@nuxt/ui/components/Badge.vue'
import { normalizeFormOptions, type FormValue } from '../../core'
import { formFieldRendererProps } from './rendererProps'

const props = defineProps(formFieldRendererProps)
const emit = defineEmits(['update:modelValue'])
const root = useTemplateRef<HTMLDivElement>('root')
const multiselectUi = {
	base: 'h-auto max-h-32 min-w-0 max-w-full items-start overflow-y-auto rounded-lg bg-white text-[var(--cx-text)]',
	content: 'z-[110] bg-white text-[var(--cx-text)]',
	value: 'min-w-0 whitespace-normal break-words text-left overflow-visible',
	item: 'cursor-pointer',
}

const displayKey = computed(() => {
	const key = props.field.rendererOptions?.optionLabelKey
	return typeof key === 'string' ? key : 'label'
})
const maxVisibleItems = computed(() => {
	const limit = props.field.rendererOptions?.maxVisibleItems
	return typeof limit === 'number' && Number.isFinite(limit)
		? Math.max(0, Math.floor(limit))
		: 2
})
const items = computed(() => normalizeFormOptions(props.field.items ?? []).map((item) => ({
	...item,
	label: getDisplayLabel(item),
})))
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
const selectedOptions = computed(() => getSelectedOptions(value.value))
const visibleSelectedOptions = computed(() => selectedOptions.value.slice(0, maxVisibleItems.value))
const hiddenSelectedCount = computed(() => selectedOptions.value.length - visibleSelectedOptions.value.length)

function updateValue(value: FormValue | undefined): void {
	emit('update:modelValue', value)
}

function onOpenChange(open: boolean): void {
	if (open) return
	void nextTick(() => {
		const active = document.activeElement
		if (!(active instanceof HTMLElement) || !active.closest('[data-focus-scope-unmounting][aria-hidden="true"]')) return
		active.blur()
		root.value?.querySelector<HTMLButtonElement>('button')?.focus()
	})
}

function getSelectedOptions(selectedValue: unknown): Array<{ id: string | number; label: string }> {
	if (!Array.isArray(selectedValue)) {
		return []
	}

	return selectedValue
		.filter((item): item is string | number => typeof item === 'string' || typeof item === 'number')
		.map((id) => ({
			id,
			label: items.value.find((item) => item.id === id)?.label ?? String(id),
		}))
}

function getDisplayLabel(item: { label: string; [key: string]: unknown }): string {
	const label = item[displayKey.value]
	return typeof label === 'string' || typeof label === 'number'
		? String(label)
		: item.label
}

function getOptionLabel(selectedValue: unknown): string {
	if (typeof selectedValue !== 'string' && typeof selectedValue !== 'number') {
		return ''
	}

	return items.value.find((item) => item.id === selectedValue)?.label ?? String(selectedValue)
}
</script>
