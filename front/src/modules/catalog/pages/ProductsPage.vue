<script setup lang="ts">
	import { computed, onMounted, ref, shallowRef, watch } from 'vue'
	import { useRoute, useRouter } from 'vue-router'
	import { isAppApiError, useApiClient } from '@/shared/api'
	import { GridTable, type GridTableColumn, type GridTableFilterField, type GridTableFilterValue } from '@/shared/lib/grid/table'
	import type { DynamicFormDefinition, FormState } from '@/shared/lib/dynamic-form/core'
	import DynamicForm from '@/shared/ui/DynamicForm.vue'
	import {
		createProduct, deleteProduct, loadMeasurementUnits, loadProducts, PRODUCT_PAGE_SIZE,
		updateProduct, type MeasurementUnit, type Product,
	} from '../api'

	type LoadState = 'idle' | 'loading' | 'ready' | 'error'
	type DrawerMode = 'create' | 'edit'

	const client = useApiClient()
	const route = useRoute()
	const router = useRouter()
	const state = ref<LoadState>('idle')
	const error = ref('')
	const products = ref<Product[]>([])
	const total = ref(0)
	const units = ref<MeasurementUnit[]>([])
	const unitsLoaded = ref(false)
	const page = ref(1)
	const filterValue = shallowRef<GridTableFilterValue>({ search: '', values: {} })
	const drawerOpen = ref(false)
	const drawerMode = ref<DrawerMode>('create')
	const selectedProduct = ref<Product | null>(null)
	const formState = shallowRef<FormState>({})
	const saving = ref(false)
	const saveError = ref('')
	const productToDelete = ref<Product | null>(null)
	const deleteModalOpen = ref(false)
	const deleting = ref(false)
	const deleteError = ref('')
	let requestSequence = 0

	const filterFields = computed<GridTableFilterField[]>(() => [{
		name: 'metricId', widget: 'select', label: 'Единица измерения', placeholder: 'Все единицы',
		items: units.value.map(unit => ({ id: unit.id, title: unit.title })),
	}])
	const columns: GridTableColumn<Product>[] = [
		{ accessorKey: 'title', label: 'Товар', isSortable: true,
			meta: { style: { td: { whiteSpace: 'normal', overflowWrap: 'anywhere' } } } },
		{ accessorKey: 'metricTitle', label: 'Единица', isSortable: true },
		{ accessorKey: 'metricRate', label: 'Норма расхода', isSortable: true },
	]
	const formDefinition = computed<DynamicFormDefinition>(() => ({
		version: 1,
		schema: {
			type: 'object',
			required: drawerMode.value === 'create' ? ['title', 'metricId', 'metricRate'] : ['title', 'metricRate'],
			properties: {
				title: { type: 'string', minLength: 1, maxLength: 2000 },
				metricRate: { type: 'string', pattern: '^(?:0|[1-9][0-9]{0,11})(?:\\.[0-9]{1,6})?$' },
				...(drawerMode.value === 'create' ? { metricId: { type: 'string', minLength: 1 } } : {}),
			},
		},
		ui: { fields: [
			{ name: 'title', widget: 'text', label: 'Название товара', placeholder: 'Введите название' },
			...(drawerMode.value === 'create' ? [{
				name: 'metricId', widget: 'select', label: 'Единица измерения', placeholder: 'Выберите единицу',
				items: units.value.map(unit => ({ id: unit.id, title: unit.title })),
			}] : []),
			{ name: 'metricRate', widget: 'text', label: 'Норма расхода', placeholder: 'Например, 1.25',
				help: 'Неотрицательное число, до 6 знаков после точки.' },
		] },
	}))
	const drawerTitle = computed(() => drawerMode.value === 'create' ? 'Создание товара' : 'Редактирование товара')

	onMounted(() => {
		readQuery()
		void loadPage()
	})
	watch(() => route.query, () => {
		readQuery()
		void loadPage()
	}, { deep: true })

	function readQuery(): void {
		const query = route.query
		const nextPage = Number(query.page)
		page.value = Number.isSafeInteger(nextPage) && nextPage > 0 ? nextPage : 1
		filterValue.value = {
			search: typeof query.title === 'string' ? query.title : '',
			values: typeof query.metricId === 'string' && query.metricId ? { metricId: query.metricId } : {},
		}
	}

	async function loadPage(): Promise<void> {
		const sequence = ++requestSequence
		state.value = 'loading'
		error.value = ''
		try {
			const metricId = filterValue.value.values.metricId
			const [collection, unitCollection] = await Promise.all([
				loadProducts(client, page.value, filterValue.value.search.trim() || undefined,
					typeof metricId === 'string' ? metricId : undefined),
				unitsLoaded.value ? Promise.resolve(units.value) : loadMeasurementUnits(client),
			])
			if (sequence !== requestSequence) return
			products.value = collection.items
			total.value = collection.total
			units.value = unitCollection
			unitsLoaded.value = true
			state.value = 'ready'
		} catch (cause) {
			if (sequence !== requestSequence) return
			state.value = 'error'
			error.value = apiErrorMessage(cause)
		}
	}

	function apiErrorMessage(cause: unknown): string {
		if (isAppApiError(cause) && cause.type === 'forbidden') return 'У вашей учётной записи нет доступа к каталогу.'
		if (isAppApiError(cause) && cause.type === 'unauthorized') return 'Сеанс завершён. Войдите в систему и повторите попытку.'
		return cause instanceof Error ? cause.message : 'Не удалось загрузить товары.'
	}

	function applyFilter(value: GridTableFilterValue): void {
		const query = { ...route.query }
		delete query.page
		delete query.title
		delete query.metricId
		if (value.search.trim()) query.title = value.search.trim()
		if (typeof value.values.metricId === 'string' && value.values.metricId) query.metricId = value.values.metricId
		void router.replace({ query })
	}

	function openCreate(): void {
		selectedProduct.value = null
		drawerMode.value = 'create'
		formState.value = { metricRate: '' }
		saveError.value = ''
		drawerOpen.value = true
	}

	function editProduct(product: Product): void {
		selectedProduct.value = product
		drawerMode.value = 'edit'
		formState.value = { title: product.title, metricRate: product.metricRate }
		saveError.value = ''
		drawerOpen.value = true
	}

	async function saveProduct(form: FormState): Promise<void> {
		if (saving.value) return
		saving.value = true
		saveError.value = ''
		try {
			const data = {
				title: typeof form.title === 'string' ? form.title.trim() : '',
				metricRate: typeof form.metricRate === 'string' ? form.metricRate.trim() : '',
			}
			if (drawerMode.value === 'create') {
				await createProduct(client, { ...data, metricId: typeof form.metricId === 'string' ? form.metricId : '' })
			} else if (selectedProduct.value) {
				await updateProduct(client, selectedProduct.value.id, data)
			}
			drawerOpen.value = false
			selectedProduct.value = null
			await loadPage()
		} catch (cause) {
			saveError.value = cause instanceof Error ? cause.message : 'Не удалось сохранить товар.'
		} finally {
			saving.value = false
		}
	}

	function confirmDelete(product: Product): void {
		productToDelete.value = product
		deleteError.value = ''
		deleteModalOpen.value = true
	}

	async function removeProduct(): Promise<void> {
		if (!productToDelete.value || deleting.value) return
		deleting.value = true
		deleteError.value = ''
		try {
			await deleteProduct(client, productToDelete.value.id)
			deleteModalOpen.value = false
			productToDelete.value = null
			await loadPage()
		} catch (cause) {
			deleteError.value = cause instanceof Error ? cause.message : 'Не удалось удалить товар.'
		} finally {
			deleting.value = false
		}
	}

	function rowActions(row: { original: Product }): Record<string, unknown>[] {
		return [
			{ label: 'Редактировать', icon: 'i-lucide-pencil', onSelect: () => editProduct(row.original) },
			{ label: 'Удалить', icon: 'i-lucide-trash-2', color: 'error', onSelect: () => confirmDelete(row.original) },
		]
	}
</script>

<template>
	<section class="products-page">
		<header class="products-page__heading">
			<span class="products-page__eyebrow">Каталог</span>
			<h1>Товары</h1>
			<p>Список товаров и нормы расхода.</p>
		</header>
		<div v-if="state === 'loading' || state === 'idle'" class="products-page__loading" aria-label="Загрузка товаров">
			<USkeleton class="h-12 w-full" />
			<USkeleton class="h-64 w-full" />
		</div>
		<div v-else-if="state === 'error'" class="products-page__error" role="alert">
			<span>{{ error }}</span>
			<UButton color="neutral" variant="outline" @click="void loadPage()">Повторить</UButton>
		</div>
		<template v-else>
			<GridTable name="catalog-products" :data="products" :columns="columns" :row-actions="rowActions"
				:pagination="{ total, pageSize: PRODUCT_PAGE_SIZE }"
				:filters="filterFields" :filter-value="filterValue" search-title="названию товара"
				empty="Товары не найдены." @filter="applyFilter">
				<template #actions>
					<UButton trailing-icon="i-lucide-plus" color="info" @click="openCreate">Создать</UButton>
				</template>
			</GridTable>
		</template>

		<UDrawer v-model:open="drawerOpen" direction="right" :title="drawerTitle"
			:description="drawerMode === 'edit' ? selectedProduct?.metricTitle : undefined"
			:ui="{ overlay: 'z-[100]', content: 'products-drawer z-[101]' }">
			<template #body>
				<DynamicForm v-if="drawerOpen" :definition="formDefinition" :state="formState" :busy="saving" @submit="saveProduct">
					<template #actions="{ submit }">
						<div class="products-page__actions">
							<UButton color="neutral" variant="outline" :disabled="saving" @click="drawerOpen = false">Отмена</UButton>
							<UButton :loading="saving" @click="submit">Сохранить</UButton>
						</div>
					</template>
				</DynamicForm>
				<p v-if="saveError" class="products-page__message" role="alert">{{ saveError }}</p>
			</template>
		</UDrawer>

		<UModal v-model:open="deleteModalOpen" title="Удаление товара"
			:description="`Товар «${productToDelete?.title ?? ''}» будет удалён из каталога.`">
			<template #body>
				<p v-if="deleteError" class="products-page__message" role="alert">{{ deleteError }}</p>
			</template>
			<template #footer>
				<div class="products-page__actions">
					<UButton color="neutral" variant="outline" :disabled="deleting" @click="deleteModalOpen = false">Отмена</UButton>
					<UButton color="error" :loading="deleting" @click="removeProduct">Удалить товар</UButton>
				</div>
			</template>
		</UModal>
	</section>
</template>

<style scoped lang="scss">
	.products-page { display: grid; gap: 18px; }
	.products-page__heading h1 { margin: 5px 0; font-size: 26px; }
	.products-page__heading p { margin: 0; color: var(--cx-text-2); font-size: 13px; }
	.products-page__eyebrow { color: var(--cx-green-ink); font: 11px var(--cx-font-mono); letter-spacing: .1em; text-transform: uppercase; }
	.products-page__loading { display: grid; gap: 10px; }
	.products-page__error, .products-page__actions { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
	.products-page__error { padding: 16px; border: 1px solid var(--cx-border); border-radius: var(--cx-radius-lg); background: var(--cx-surface-raised); }
	.products-page__actions { justify-content: flex-end; margin-top: 18px; }
	.products-page__message { margin: 12px 0 0; color: var(--cx-danger-ink, #b42318); }
	:global(.products-drawer) { width: min(520px, 100vw); max-width: none; }
</style>
