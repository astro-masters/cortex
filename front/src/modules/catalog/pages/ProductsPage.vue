<script setup lang="ts">
	import { computed, ref, shallowRef, useTemplateRef } from 'vue'
	import { useApiClient } from '@/shared/api'
	import { ResourceGrid } from '@/shared/lib/grid/table'
	import type { DynamicFormDefinition, FormState } from '@/shared/lib/dynamic-form/core'
	import DynamicForm from '@/shared/ui/DynamicForm.vue'
	import { createProduct, deleteProduct, loadMeasurementUnits, type MeasurementUnit, type Product, updateProduct, } from '../api'
	import { useStyledToast } from "@/app/composable/useStyledToast";

	const { apiSuccess, apiError } = useStyledToast();

	type DrawerMode = 'create' | 'edit'

	const client = useApiClient()
	const grid = useTemplateRef<{ refresh(): Promise<void> }>('grid')
	const units = ref<MeasurementUnit[]>([])
	const unitsLoaded = ref(false)
	const unitsLoading = ref(false)
	const unitsError = ref(false)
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
		ui: {
			fields: [
				{ name: 'title', widget: 'text', label: 'Название товара', placeholder: 'Введите название' },
				...(drawerMode.value === 'create' ? [{
					name: 'metricId', widget: 'select', label: 'Единица измерения', placeholder: 'Выберите единицу',
					items: units.value.map(unit => ({ id: unit.id, title: unit.title })),
				}] : []),
				{
					name: 'metricRate', widget: 'text', label: 'Норма расхода', placeholder: 'Например, 1.25',
					help: 'Неотрицательное число, до 6 знаков после точки.'
				},
			]
		},
	}))
	const drawerTitle = computed(() => drawerMode.value === 'create' ? 'Создание товара' : 'Редактирование товара')


	async function ensureUnits(): Promise<void> {
		if (unitsLoaded.value) return
		unitsLoading.value = true
		try {
			units.value = await loadMeasurementUnits(client)
			unitsLoaded.value = true
		} catch (cause) {
			unitsError.value = true
			saveError.value = cause instanceof Error ? cause.message : 'Не удалось загрузить единицы измерения.'
		} finally {
			unitsLoading.value = false
		}
	}

	async function openCreate(): Promise<void> {
		selectedProduct.value = null
		drawerMode.value = 'create'
		formState.value = { metricRate: '' }
		saveError.value = ''
		unitsError.value = false
		drawerOpen.value = true
		await ensureUnits()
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
			await grid.value?.refresh()
			apiSuccess('Мы сохранили товар')
		} catch (cause) {
			saveError.value = cause instanceof Error ? cause.message : 'Не удалось сохранить товар.'
			apiError(cause)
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
			await grid.value?.refresh()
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
		<ResourceGrid ref="grid" uri="/products" :row-actions="rowActions" empty="Товары не найдены.">
			<template #actions>
				<UButton trailing-icon="i-lucide-plus" color="secondary" @click="void openCreate()">Создать</UButton>
			</template>
		</ResourceGrid>
		<UDrawer v-model:open="drawerOpen" direction="right" :title="drawerTitle"
			:description="drawerMode === 'edit' ? selectedProduct?.metricTitle : undefined"
			:ui="{ overlay: 'z-[100]', content: 'products-drawer z-[101]' }">
			<template #body>
				<DynamicForm v-if="drawerOpen" :definition="formDefinition" :state="formState" :busy="saving || unitsLoading || unitsError" @submit="saveProduct">
					<template #actions="{ submit }">
						<div class="products-page__actions">
							<UButton color="neutral" variant="outline" :disabled="saving" @click="drawerOpen = false">Отмена</UButton>
							<UButton :loading="saving || unitsLoading" :disabled="unitsError" @click="submit">Сохранить</UButton>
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
	.products-page {
		display: grid;
		gap: 18px;
	}

	.products-page__heading h1 {
		margin: 5px 0;
		font-size: 26px;
	}

	.products-page__heading p {
		margin: 0;
		color: var(--cx-text-2);
		font-size: 13px;
	}

	.products-page__eyebrow {
		color: var(--cx-green-ink);
		font: 11px var(--cx-font-mono);
		letter-spacing: .1em;
		text-transform: uppercase;
	}

	.products-page__loading {
		display: grid;
		gap: 10px;
	}

	.products-page__error, .products-page__actions {
		display: flex;
		align-items: center;
		justify-content: space-between;
		gap: 8px;
	}

	.products-page__error {
		padding: 16px;
		border: 1px solid var(--cx-border);
		border-radius: var(--cx-radius-lg);
		background: var(--cx-surface-raised);
	}

	.products-page__actions {
		justify-content: flex-end;
		margin-top: 18px;
	}

	.products-page__message {
		margin: 12px 0 0;
		color: var(--cx-danger-ink, #b42318);
	}

	:global(.products-drawer) {
		width: min(520px, 100vw);
		max-width: none;
	}
</style>
