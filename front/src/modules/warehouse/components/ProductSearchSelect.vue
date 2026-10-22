<script setup lang="ts">
	import { computed, onBeforeUnmount, ref, watch } from 'vue'
	import type { Product } from '@/modules/catalog/api'

	const props = defineProps<{
		modelValue: Product | null
		initialOptions: Product[]
		initialTotal: number
		search: (query: string) => Promise<{ items: Product[]; total: number }>
		placeholder?: string
		disabled?: boolean
	}>()

	const emit = defineEmits<{
		(e: 'update:modelValue', product: Product | null): void
	}>()

	const query = ref('')
	const options = ref<Product[]>(props.initialOptions.slice(0, 20))
	const total = ref(props.initialTotal)
	const activeIndex = ref(0)
	const open = ref(false)
	const searching = ref(false)
	const searchError = ref('')
	let debounceTimer: ReturnType<typeof setTimeout> | undefined
	let requestId = 0

	const visibleOptions = computed(() => options.value.slice(0, 20))
	const showLimitHint = computed(() => total.value > 20)

	watch(() => props.initialOptions, items => {
		if (!query.value.trim()) {
			options.value = items.slice(0, 20)
			total.value = props.initialTotal
		}
	})

	function openOptions(): void {
		if (props.disabled) return
		query.value = ''
		options.value = props.initialOptions.slice(0, 20)
		total.value = props.initialTotal
		searchError.value = ''
		open.value = true
	}

	function focusInput(event: FocusEvent): void {
		openOptions();
		(event.target as HTMLInputElement).select()
	}

	function onQuery(value: string): void {
		requestId += 1
		query.value = value
		emit('update:modelValue', null)
		open.value = true
		searchError.value = ''
		if (debounceTimer) clearTimeout(debounceTimer)
		if (value.trim().length < 2) {
			options.value = props.initialOptions.slice(0, 20)
			total.value = props.initialTotal
			return
		}
		debounceTimer = setTimeout(() => void runSearch(value.trim()), 300)
	}

	async function runSearch(value: string): Promise<void> {
		const currentRequest = ++requestId
		searching.value = true
		try {
			const result = await props.search(value)
			if (currentRequest !== requestId) return
			options.value = result.items.slice(0, 20)
			total.value = result.total
			activeIndex.value = 0
		} catch (cause) {
			if (currentRequest !== requestId) return
			options.value = []
			searchError.value = cause instanceof Error ? cause.message : 'Не удалось найти товар.'
		} finally {
			if (currentRequest === requestId) searching.value = false
		}
	}

	function select(product: Product): void {
		emit('update:modelValue', product)
		query.value = ''
		open.value = false
	}

	function onKeydown(event: KeyboardEvent): void {
		if (event.key === 'ArrowDown' && open.value) {
			event.preventDefault()
			activeIndex.value = Math.min(activeIndex.value + 1, visibleOptions.value.length - 1)
		} else if (event.key === 'ArrowUp' && open.value) {
			event.preventDefault()
			activeIndex.value = Math.max(activeIndex.value - 1, 0)
		} else if (event.key === 'Enter' && open.value && visibleOptions.value[activeIndex.value]) {
			event.preventDefault()
			select(visibleOptions.value[activeIndex.value]!)
		} else if (event.key === 'Escape') {
			open.value = false
		}
	}

	function closeOptions(): void {
		window.setTimeout(() => { open.value = false }, 100)
	}

	onBeforeUnmount(() => {
		if (debounceTimer) clearTimeout(debounceTimer)
	})
</script>

<template>
	<div class="product-search" @focusout="closeOptions">
		<div class="product-search__field">
			<input
				:value="modelValue?.title ?? query"
				:placeholder="placeholder ?? 'Начните вводить название товара…'"
				:disabled="disabled"
				role="combobox"
				:aria-expanded="open"
				aria-autocomplete="list"
				@focus="focusInput"
				@input="onQuery(($event.target as HTMLInputElement).value)"
				@keydown="onKeydown"
			/>
			<button v-if="modelValue" type="button" aria-label="Очистить товар" @click="openOptions(); emit('update:modelValue', null)">
				<UIcon name="i-lucide-chevron-down" aria-hidden="true" />
			</button>
			<UIcon v-else name="i-lucide-chevron-down" aria-hidden="true" />
		</div>
		<div v-if="open" class="product-search__menu" role="listbox">
			<div v-if="searching" class="product-search__status">Ищем товары…</div>
			<div v-else-if="searchError" class="product-search__status product-search__status--error">{{ searchError }}</div>
			<div v-else-if="visibleOptions.length === 0" class="product-search__status">Товары не найдены</div>
			<button
				v-for="(product, index) in visibleOptions"
				:key="product.id"
				type="button"
				role="option"
				:aria-selected="modelValue?.id === product.id"
				:class="{ 'is-active': index === activeIndex }"
				@mousedown.prevent="select(product)"
			>
				<span>{{ product.title }}</span>
				<small>{{ product.metricTitle }}</small>
			</button>
			<p v-if="showLimitHint && !searching" class="product-search__hint">
				Показаны первые 20 из {{ total }}. Уточните название для поиска.
			</p>
			<p v-else-if="query.trim().length < 2 && total >= 20" class="product-search__hint">
				Для поиска по каталогу введите не менее двух символов.
			</p>
		</div>
	</div>
</template>

<style scoped lang="scss">
	.product-search {
		position: relative;
		min-width: 0;

		&__field {
			display: flex;
			align-items: center;
			min-height: 38px;
			border: 1px solid var(--cx-border, #d8dfdb);
			border-radius: 5px;
			background: #fff;

			&:focus-within { border-color: var(--cx-green-ink, #286b55); }
			input {
				width: 100%;
				min-width: 0;
				padding: 8px 10px;
				border: 0;
				outline: 0;
				background: transparent;
				color: var(--cx-text-primary, #202b28);
				font: inherit;
				font-size: 13px;
			}
			> :deep(svg), button { flex: 0 0 auto; margin: 0 10px; color: #68736e; }
			button { display: grid; place-items: center; padding: 0; border: 0; background: transparent; }
		}

		&__menu {
			position: absolute;
			z-index: 30;
			top: calc(100% + 5px);
			left: 0;
			width: 100%;
			max-height: 280px;
			overflow-y: auto;
			border: 1px solid #dce3df;
			border-radius: 6px;
			background: #fff;
			box-shadow: 0 8px 24px rgb(19 38 31 / 12%);
			button {
				display: flex;
				justify-content: space-between;
				gap: 12px;
				width: 100%;
				padding: 9px 12px;
				border: 0;
				background: transparent;
				color: #25332e;
				text-align: left;
				font: inherit;
				font-size: 13px;
				&:hover, &.is-active { background: #e9f1ec; }
				small { flex: 0 0 auto; color: #77827d; font-size: 11px; }
			}
		}

		&__status, &__hint { display: block; margin: 0; padding: 10px 12px; color: #77827d; font-size: 11px; }
		&__status--error { color: var(--cx-danger, #a83327); }
		&__hint { border-top: 1px solid #edf0ee; line-height: 1.4; }
	}
</style>
