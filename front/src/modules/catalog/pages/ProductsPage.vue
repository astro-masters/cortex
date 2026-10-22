<script setup lang="ts">
	import { ref, useTemplateRef } from 'vue'
	import { ResourceGrid } from '@/shared/lib/grid/table'
	import { ProductCardDrawer } from '../ui'
	import { deleteProduct, type Product } from '../api'
	import { useApiClient } from '@/shared/api'

	type DrawerMode = 'create' | 'edit'

	const client = useApiClient()
	const grid = useTemplateRef<{ refresh(): Promise<void> }>('grid')
	const drawerOpen = ref(false)
	const drawerMode = ref<DrawerMode>('edit')
	const selectedProduct = ref<Product | null>(null)
	const productToDelete = ref<Product | null>(null)
	const deleteModalOpen = ref(false)
	const deleting = ref(false)
	const deleteError = ref('')

	function openProduct(product: Product): void {
		selectedProduct.value = product
		drawerMode.value = 'edit'
		drawerOpen.value = true
	}

	function openCreate(): void {
		selectedProduct.value = null
		drawerMode.value = 'create'
		drawerOpen.value = true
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
			{ label: 'Редактировать свойства', icon: 'i-lucide-pencil', onSelect: () => openProduct(row.original) },
			{ label: 'Удалить', icon: 'i-lucide-trash-2', color: 'error', onSelect: () => confirmDelete(row.original) },
		]
	}

	async function refreshProducts(): Promise<void> {
		drawerOpen.value = false
		await grid.value?.refresh()
	}

	function formatQuantity(value: string | null | undefined): string {
		return (value ?? '0').replace(/(\.\d*?[1-9])0+$|\.0+$/, '$1')
	}
</script>

<template>
	<section class="products-page">
		<header class="products-page__heading">
			<div>
				<span class="products-page__eyebrow">Каталог</span>
				<h1>Товары</h1>
				<p>Справочник материалов и нормы расхода.</p>
			</div>
		</header>
		<ResourceGrid ref="grid" uri="/products" :row-actions="rowActions" empty="Товары не найдены.">
			<template #actions>
				<UButton trailing-icon="i-lucide-plus" color="secondary" @click="openCreate">Создать товар</UButton>
			</template>
			<template #title-cell="{ row }">
				<button type="button" class="products-page__product-link" @click="openProduct(row.original)">
					{{ row.original.title }}
				</button>
			</template>
			<template #quantity-cell="{ row }">
				{{ formatQuantity(row.original.quantity) }}
			</template>
		</ResourceGrid>

		<ProductCardDrawer
			v-model:open="drawerOpen"
			:product="selectedProduct"
			:mode="drawerMode"
			@saved="refreshProducts"
		/>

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
		gap: 20px;
	}

	.products-page__heading {
		display: flex;
		align-items: flex-end;
		justify-content: space-between;
		gap: 16px;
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

	.products-page__product-link {
		padding: 0;
		border: 0;
		background: transparent;
		color: var(--cx-green-ink, #286b55);
		cursor: pointer;
		font: inherit;
		text-align: left;
		text-decoration: underline;
		text-underline-offset: 2px;
	}

	.products-page__product-link:hover {
		color: var(--cx-green-strong, #1f5945);
	}

	.products-page__actions {
		display: flex;
		justify-content: flex-end;
		gap: 10px;
	}

	.products-page__message {
		margin: 12px 0 0;
		color: var(--cx-danger-ink, #a13b36);
		font-size: 13px;
	}
</style>
