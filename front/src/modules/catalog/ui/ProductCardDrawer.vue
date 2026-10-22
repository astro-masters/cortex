<script setup lang="ts">
	import { computed, ref, shallowRef, watch } from 'vue'
	import { useApiClient } from '@/shared/api'
	import type { DynamicFormDefinition, FormState } from '@/shared/lib/dynamic-form/core'
	import DynamicForm from '@/shared/ui/DynamicForm.vue'
	import ProductEstimatesTab from './ProductEstimatesTab.vue'
	import { createProduct, loadMeasurementUnits, type MeasurementUnit, type Product, updateProduct } from '../api'
	import { loadProductStockMovements, loadProductWarehouseBalances, type ProductStockMovement, type ProductWarehouseBalance } from '@/modules/warehouse/api'
	import { useStyledToast } from '@/app/composable/useStyledToast'

	type DrawerMode = 'create' | 'edit'
	type ProductTab = 'properties' | 'warehouses' | 'estimates'

	const props = defineProps<{ product: Product | null; mode: DrawerMode }>()
	const emit = defineEmits<{ saved: [] }>()
	const open = defineModel<boolean>('open', { required: true })
	const client = useApiClient()
	const { apiSuccess } = useStyledToast()
	const activeTab = ref<ProductTab>('warehouses')
	const editing = ref(false)
	const units = ref<MeasurementUnit[]>([])
	const unitsLoaded = ref(false)
	const unitsLoading = ref(false)
	const unitsError = ref(false)
	const formState = shallowRef<FormState>({})
	const saving = ref(false)
	const saveError = ref('')
	const warehouseBalances = ref<ProductWarehouseBalance[]>([])
	const stockMovements = ref<ProductStockMovement[]>([])
	const detailsLoading = ref(false)
	const detailsError = ref('')
	let detailsRequest = 0

	const isCreate = computed(() => props.mode === 'create')
	const drawerTitle = computed(() => props.product?.title ?? 'Новый товар')
	const totalQuantity = computed(() => warehouseBalances.value.reduce((total, item) => total + Number(item.quantity), 0))
	const incomingDocuments = computed(() => stockMovements.value.filter(item => item.documentType === 'receipt'))
	const formDefinition = computed<DynamicFormDefinition>(() => ({
		version: 1,
		schema: {
			type: 'object',
			required: isCreate.value ? ['title', 'metricId', 'metricRate'] : ['title', 'metricRate'],
			properties: {
				title: { type: 'string', minLength: 1, maxLength: 2000 },
				metricRate: { type: 'string', pattern: '^(?:0|[1-9][0-9]{0,11})(?:\\.[0-9]{1,6})?$' },
				...(isCreate.value ? { metricId: { type: 'string', minLength: 1 } } : {}),
			},
		},
		ui: {
			fields: [
				{ name: 'title', widget: 'text', label: 'Название товара', placeholder: 'Введите название' },
				...(isCreate.value ? [{
					name: 'metricId', widget: 'select', label: 'Единица измерения', placeholder: 'Выберите единицу',
					items: units.value.map(unit => ({ id: unit.id, title: unit.title })),
				}] : []),
				{ name: 'metricRate', widget: 'text', label: 'Норма расхода', placeholder: 'Например, 1.25', help: 'Неотрицательное число, до 6 знаков после точки.' },
			],
		},
	}))

	watch(() => [open.value, props.product?.id, props.mode] as const, ([isOpen]) => {
		if (!isOpen) return
		activeTab.value = props.mode === 'create' ? 'properties' : 'warehouses'
		editing.value = props.mode === 'create'
		formState.value = props.product ? { title: props.product.title, metricRate: props.product.metricRate } : { metricRate: '' }
		saveError.value = ''
		unitsError.value = false
		if (props.mode === 'create') void ensureUnits()
		else if (props.product) void loadDetails(props.product.id)
	}, { immediate: true })

	async function ensureUnits(): Promise<void> {
		if (unitsLoaded.value || unitsLoading.value) return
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

	async function loadDetails(productId: string): Promise<void> {
		const request = ++detailsRequest
		detailsLoading.value = true
		detailsError.value = ''
		try {
			const [balances, movements] = await Promise.all([
				loadProductWarehouseBalances(client, productId),
				loadProductStockMovements(client, productId),
			])
			if (request !== detailsRequest) return
			warehouseBalances.value = balances
			stockMovements.value = movements
		} catch (cause) {
			if (request === detailsRequest) detailsError.value = cause instanceof Error ? cause.message : 'Не удалось загрузить сведения о товаре.'
		} finally {
			if (request === detailsRequest) detailsLoading.value = false
		}
	}

	function startEditing(): void {
		if (!props.product) return
		formState.value = { title: props.product.title, metricRate: props.product.metricRate }
		saveError.value = ''
		activeTab.value = 'properties'
		editing.value = true
	}

	function cancelEditing(): void {
		saveError.value = ''
		if (isCreate.value) {
			open.value = false
			return
		}
		formState.value = { title: props.product?.title ?? '', metricRate: props.product?.metricRate ?? '' }
		editing.value = false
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
			if (isCreate.value) {
				await createProduct(client, { ...data, metricId: typeof form.metricId === 'string' ? form.metricId : '' })
			} else if (props.product) {
				await updateProduct(client, props.product.id, data)
			}
			apiSuccess(isCreate.value ? 'Мы создали товар' : 'Мы сохранили товар')
			emit('saved')
		} catch (cause) {
			saveError.value = cause instanceof Error ? cause.message : 'Не удалось сохранить товар.'
		} finally {
			saving.value = false
		}
	}

	function formatQuantity(value: string | number): string {
		return String(value).replace(/(\.\d*?[1-9])0+$|\.0+$/, '$1')
	}

	function formatDate(value: string): string {
		return /^\d{4}-\d{2}-\d{2}$/.test(value) ? value.split('-').reverse().join('.') : value
	}
</script>

<template>
	<UDrawer v-model:open="open" direction="right" :title="drawerTitle"
		:description="product ? `Единица измерения: ${product.metricTitle}` : 'Новый материал каталога'"
		:ui="{ overlay: 'z-[100]', content: 'cortex-grid-drawer z-[101]' }">
		<template #body>
			<div class="product-card">
				<div class="product-card__tabs" role="tablist" aria-label="Карточка товара">
					<button type="button" role="tab" :aria-selected="activeTab === 'properties'" @click="activeTab = 'properties'">Свойства</button>
					<button type="button" role="tab" :aria-selected="activeTab === 'warehouses'" :disabled="isCreate" @click="activeTab = 'warehouses'">На складах</button>
					<button type="button" role="tab" :aria-selected="activeTab === 'estimates'" :disabled="isCreate" @click="activeTab = 'estimates'">В сметах</button>
				</div>

				<section v-if="activeTab === 'properties'" class="product-card__section">
					<DynamicForm v-if="editing" class="dynamic-form--drawer" :definition="formDefinition" :state="formState"
						:busy="saving || unitsLoading || unitsError" @submit="saveProduct">
						<template #actions="{ submit }">
							<div class="product-card__actions">
								<UButton v-if="!isCreate" color="neutral" variant="outline" :disabled="saving" @click="cancelEditing">Отмена</UButton>
								<UButton v-else color="neutral" variant="outline" :disabled="saving" @click="cancelEditing">Отмена</UButton>
								<UButton :loading="saving || unitsLoading" :disabled="unitsError" @click="submit">{{ isCreate ? 'Создать товар' : 'Сохранить' }}</UButton>
							</div>
						</template>
					</DynamicForm>
					<dl v-else-if="product" class="product-card__properties">
						<div><dt>Название товара</dt><dd>{{ product.title }}</dd></div>
						<div><dt>Единица измерения</dt><dd>{{ product.metricTitle }}</dd></div>
						<div><dt>Норма расхода</dt><dd>{{ formatQuantity(product.metricRate) }} {{ product.metricTitle }}</dd></div>
					</dl>
					<p v-if="saveError" class="product-card__error" role="alert">{{ saveError }}</p>
					<UButton v-if="!editing && product" class="product-card__edit-button" block color="neutral" variant="outline"
						icon="i-lucide-pencil" @click="startEditing">Редактировать свойства</UButton>
				</section>

				<section v-else-if="activeTab === 'warehouses' && product" class="product-card__section">
					<div class="product-card__summary"><span>Единица измерения: {{ product.metricTitle }}</span><strong>{{ formatQuantity(totalQuantity) }} {{ product.metricTitle }}</strong><small>Всего на складах</small></div>
					<h3>Остатки на складах</h3>
					<div v-if="detailsLoading" class="product-card__loading"><USkeleton v-for="row in 3" :key="row" class="h-10 w-full" /></div>
					<p v-else-if="detailsError" class="product-card__error" role="alert">{{ detailsError }}</p>
					<p v-else-if="!warehouseBalances.length" class="product-card__empty">Материал пока не поступал на склады.</p>
					<div v-else class="product-card__table">
						<div class="product-card__table-head"><span>Склад</span><span>Количество</span></div>
						<div v-for="balance in warehouseBalances" :key="balance.id" class="product-card__table-row">
							<span><UIcon name="i-lucide-warehouse" aria-hidden="true" />{{ balance.warehouseTitle }}</span>
							<strong>{{ formatQuantity(balance.quantity) }} {{ product.metricTitle }}</strong>
						</div>
					</div>
					<UButton v-if="!detailsLoading && !detailsError" class="product-card__all-balances" color="neutral" variant="link" trailing-icon="i-lucide-arrow-right" :to="{ name: 'warehouse-inventory' }">Открыть все остатки</UButton>

					<div class="product-card__documents">
						<h3>Связанные документы</h3>
						<p v-if="!detailsLoading && !detailsError && !incomingDocuments.length" class="product-card__empty">Приходных документов пока нет.</p>
						<div v-for="document in incomingDocuments" :key="document.id" class="product-card__document">
							<UIcon name="i-lucide-file-text" aria-hidden="true" />
							<span><strong>{{ document.documentNumber }}</strong><small>{{ formatDate(document.documentDate) }} · {{ document.warehouseTitle }}</small></span>
							<b>+{{ formatQuantity(document.quantityDelta) }} {{ product.metricTitle }}</b>
						</div>
					</div>
				</section>

				<ProductEstimatesTab v-else-if="activeTab === 'estimates'" :product-id="product?.id ?? null" />
			</div>
		</template>
	</UDrawer>
</template>

<style scoped lang="scss">
	.product-card { display: grid; gap: 20px; }
	.product-card__tabs { display: flex; gap: 22px; border-bottom: 1px solid var(--cx-border); }
	.product-card__tabs button { padding: 8px 3px 10px; border: 0; border-bottom: 2px solid transparent; background: transparent; color: var(--cx-text-2); cursor: pointer; font-size: 13px; }
	.product-card__tabs button[aria-selected='true'] { border-color: var(--cx-green-ink); color: var(--cx-green-ink); font-weight: 600; }
	.product-card__tabs button:disabled { cursor: not-allowed; opacity: .5; }
	.product-card__section { display: grid; gap: 18px; }
	.product-card__section h3 { margin: 0; font-size: 14px; font-weight: 600; }
	.product-card__summary { display: grid; gap: 5px; padding: 16px; border-radius: var(--cx-radius-md); background: color-mix(in srgb, var(--cx-green-ink) 8%, var(--cx-surface-raised)); color: var(--cx-text-2); font-size: 12px; }
	.product-card__summary strong { color: var(--cx-text-1); font-size: 24px; line-height: 1.2; }
	.product-card__summary small { font-size: 12px; }
	.product-card__table { overflow: hidden; border: 1px solid var(--cx-border); border-radius: var(--cx-radius-md); }
	.product-card__table-head, .product-card__table-row { display: grid; grid-template-columns: minmax(0, 1fr) auto; align-items: center; gap: 12px; padding: 11px 12px; }
	.product-card__table-head { background: var(--cx-surface-muted, color-mix(in srgb, var(--cx-border) 35%, transparent)); color: var(--cx-text-2); font-size: 11px; }
	.product-card__table-row { border-top: 1px solid var(--cx-border); font-size: 12px; }
	.product-card__table-row > span { display: flex; align-items: center; gap: 8px; }
	.product-card__table-row strong { white-space: nowrap; }
	.product-card__table-row :deep(svg) { width: 15px; height: 15px; color: var(--cx-text-2); }
	.product-card__all-balances { justify-self: start; padding-inline: 0; }
	.product-card__documents { display: grid; gap: 12px; padding-top: 16px; border-top: 1px solid var(--cx-border); }
	.product-card__document { display: grid; grid-template-columns: 18px minmax(0, 1fr) auto; align-items: center; gap: 10px; color: inherit; text-decoration: none; }
	.product-card__document > :deep(svg) { color: var(--cx-text-2); }
	.product-card__document > span { display: grid; gap: 4px; min-width: 0; }
	.product-card__document strong { font-size: 12px; }
	.product-card__document small { overflow: hidden; color: var(--cx-text-2); font-size: 10px; text-overflow: ellipsis; white-space: nowrap; }
	.product-card__document b { color: var(--cx-green-ink); font-size: 11px; white-space: nowrap; }
	.product-card__properties { display: grid; gap: 16px; margin: 0; }
	.product-card__properties > div { display: grid; gap: 5px; }
	.product-card__properties dt { color: var(--cx-text-2); font-size: 11px; }
	.product-card__properties dd { margin: 0; font-size: 14px; }
	.product-card__edit-button { margin-top: 8px; }
	.product-card__actions { display: flex; justify-content: flex-end; gap: 10px; }
	.product-card__loading { display: grid; gap: 8px; }
	.product-card__empty, .product-card__error { margin: 0; color: var(--cx-text-2); font-size: 12px; }
	.product-card__error { color: var(--cx-danger-ink, #a13b36); }
</style>
