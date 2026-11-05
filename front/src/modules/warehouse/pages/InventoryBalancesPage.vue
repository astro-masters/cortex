<script setup lang="ts">
import { computed, ref, useTemplateRef, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
	import { useApiClient } from '@/shared/api'
	import { ResourceGrid } from '@/shared/lib/grid/table'
	import { useStyledToast } from '@/app/composable/useStyledToast'
import { loadProductStockMovements, loadProductWarehouseBalances, loadWarehouse, loadWarehouses, transferInventory, type InventoryBalance, type ProductStockMovement, type ProductWarehouseBalance, type Warehouse } from '../api'
import { loadContracts, type ContractResource } from '@/modules/projects/api'

	const client = useApiClient()
	const { apiSuccess } = useStyledToast()
	const grid = useTemplateRef<{ refresh(): Promise<void> }>('grid')
	const router = useRouter()
	const route = useRoute()
	const warehouseId = computed(() => String(route.params.warehouseId ?? ''))
	const warehouseTitle = ref('')
	const gridParams = computed(() => warehouseId.value ? { warehouseId: warehouseId.value } : {})

	watch(warehouseId, async id => {
		warehouseTitle.value = ''
		if (!id) return
		try {
			warehouseTitle.value = (await loadWarehouse(client, id)).title
		} catch {
			warehouseTitle.value = 'Склад'
		}
	}, { immediate: true })
	const drawerOpen = ref(false)
	const selected = ref<InventoryBalance | null>(null)
	const warehouseBalances = ref<ProductWarehouseBalance[]>([])
	const stockMovements = ref<ProductStockMovement[]>([])
	const detailsTab = ref<'balances' | 'history'>('balances')
	const loadingDetails = ref(false)
	const detailsError = ref('')
	const totalQuantity = computed(() => {
		if (loadingDetails.value && selected.value) return selected.value.quantity
		if (warehouseId.value) {
			return warehouseBalances.value.find(balance => balance.warehouseId === warehouseId.value)?.quantity ?? '0.0000'
		}
		return sumQuantities(warehouseBalances.value.map(balance => balance.quantity))
	})
	const transferOpen = ref(false)
	const transferBusy = ref(false)
	const transferError = ref('')
	const transferQuantity = ref('')
	const sourceWarehouseId = ref('')
	const destinationContractId = ref('')
	const destinationWarehouseId = ref('')
	const warehouses = ref<Warehouse[]>([])
	const contracts = ref<ContractResource[]>([])
	const activeContracts = computed(() => contracts.value.filter(item => item.status === 'active'))
	const sourceOptions = computed(() => warehouseBalances.value.filter(item => Number(item.quantity) > 0).map(item => ({ label: `${item.warehouseTitle} · ${formatQuantity(item.quantity)}`, value: item.warehouseId })))
	const contractOptions = computed(() => activeContracts.value.map(item => ({ label: `${item.number} — ${item.customerTitle}`, value: item.id })))
	const destinationOptions = computed(() => warehouses.value.filter(item => item.contractId === destinationContractId.value && item.id !== sourceWarehouseId.value).map(item => ({ label: item.title, value: item.id })))

	function formatQuantity(value: string): string {
		return value.replace(/(\.\d*?[1-9])0+$|\.0+$/, '$1')
	}

	async function openDetails(balance: InventoryBalance): Promise<void> {
		selected.value = balance
		warehouseBalances.value = []
		stockMovements.value = []
		detailsTab.value = 'balances'
		detailsError.value = ''
		drawerOpen.value = true
		loadingDetails.value = true
		try {
			[warehouseBalances.value, stockMovements.value] = await Promise.all([
				loadProductWarehouseBalances(client, balance.productId),
				loadProductStockMovements(client, balance.productId),
			])
		} catch (cause) {
			detailsError.value = cause instanceof Error ? cause.message : 'Не удалось загрузить распределение остатков.'
		} finally {
			loadingDetails.value = false
		}
	}

	function openReceipt(): void {
		void router.push({ name: 'warehouse-document-create' })
	}

	async function openTransfer(): Promise<void> {
		if (!selected.value) return
		transferOpen.value = true
		transferError.value = ''
		try {
			const [allWarehouses, contractPages] = await Promise.all([
				loadWarehouses(client),
				Promise.all(Array.from({ length: 10 }, (_, index) => loadContracts(client, index + 1))),
			])
			warehouses.value = allWarehouses
			contracts.value = contractPages.flat().filter((contract, index, all) => all.findIndex(item => item.id === contract.id) === index)
			sourceWarehouseId.value = warehouseId.value || sourceOptions.value[0]?.value || ''
			destinationContractId.value = warehouses.value.find(item => item.id === sourceWarehouseId.value)?.contractId ?? ''
			destinationWarehouseId.value = ''
			transferQuantity.value = ''
		} catch (cause) {
			transferError.value = cause instanceof Error ? cause.message : 'Не удалось загрузить данные для перемещения.'
		}
	}

	async function submitTransfer(): Promise<void> {
		if (!selected.value || !sourceWarehouseId.value || !destinationWarehouseId.value || transferBusy.value) return
		transferBusy.value = true
		transferError.value = ''
		try {
			await transferInventory(client, { productId: selected.value.productId, sourceWarehouseId: sourceWarehouseId.value, destinationWarehouseId: destinationWarehouseId.value, quantity: transferQuantity.value })
			apiSuccess('Мы переместили товар')
			transferOpen.value = false
			const [balances, movements] = await Promise.all([loadProductWarehouseBalances(client, selected.value.productId), loadProductStockMovements(client, selected.value.productId)])
			warehouseBalances.value = balances
			stockMovements.value = movements
			await grid.value?.refresh()
		} catch (cause) {
			transferError.value = cause instanceof Error ? cause.message : 'Не удалось переместить товар.'
		} finally {
			transferBusy.value = false
		}
	}

	function sumQuantities(values: string[]): string {
		const total = values.reduce((sum, value) => {
			const [whole = '0', fraction = ''] = value.split('.')
			return sum + BigInt(whole) * 10_000n + BigInt(fraction.padEnd(4, '0').slice(0, 4))
		}, 0n)
		return `${total / 10_000n}.${(total % 10_000n).toString().padStart(4, '0')}`
	}
</script>

<template>
	<section class="inventory-balances-page">
		<header class="inventory-balances-page__heading">
			<div>
				<span class="inventory-balances-page__eyebrow">Склад</span>
				<h1>{{ warehouseTitle ? `Остатки · ${warehouseTitle}` : 'Остатки' }}</h1>
				<p>Наличие материалов по местам хранения.</p>
			</div>
			<UButton trailing-icon="i-lucide-plus" color="secondary" @click="openReceipt">Принять материалы</UButton>
		</header>

		<ResourceGrid ref="grid" uri="/inventory-balances" :fixed-params="gridParams" :with-row-actions="false" empty="Материалы не найдены.">
			<template #actions>
				<span class="inventory-balances-page__hint">Остатки сгруппированы по материалам</span>
			</template>
			<template #productTitle-cell="{ row }">
				<button type="button" class="inventory-balances-page__product-link"
					:aria-label="`Открыть остатки материала ${row.original.productTitle}`"
					@click="openDetails(row.original)">
					{{ row.original.productTitle }}
				</button>
			</template>
		</ResourceGrid>

		<UDrawer v-model:open="drawerOpen" direction="right" :title="selected?.productTitle ?? 'Остаток'"
			:description="selected ? `Единица измерения: ${selected.metricTitle}` : undefined"
			:ui="{ overlay: 'z-[100]', content: 'cortex-grid-drawer z-[101]' }">
			<template #body>
				<div v-if="selected" class="inventory-balance-details">
					<div class="inventory-balance-details__tabs" role="tablist" aria-label="Сведения об остатке">
						<button type="button" role="tab" :aria-selected="detailsTab === 'balances'" @click="detailsTab = 'balances'">Наличие</button>
						<button type="button" role="tab" :aria-selected="detailsTab === 'history'" @click="detailsTab = 'history'">История</button>
					</div>
					<template v-if="detailsTab === 'balances'">
					<div class="inventory-balance-details__total">
						<strong>{{ formatQuantity(totalQuantity) }} <span>{{ selected.metricTitle }}</span></strong>
						<span>{{ warehouseId ? 'На этом складе' : 'На складах' }}</span>
					</div>

					<div class="inventory-balance-details__section-title">Наличие по складам</div>
					<UButton size="sm" variant="outline" @click="openTransfer">Переместить</UButton>
					<div v-if="loadingDetails" class="inventory-balance-details__loading">
						<USkeleton v-for="item in 3" :key="item" class="h-12 w-full" />
					</div>
					<p v-else-if="detailsError" class="inventory-balance-details__error" role="alert">{{ detailsError }}</p>
					<div v-else-if="warehouseBalances.length" class="inventory-balance-details__list">
						<div v-for="item in warehouseBalances" :key="item.id" class="inventory-balance-details__row">
							<UIcon name="i-lucide-warehouse" aria-hidden="true" />
							<span>{{ item.warehouseTitle }}</span>
							<strong>{{ formatQuantity(item.quantity) }} {{ selected.metricTitle }}</strong>
						</div>
					</div>
					<p v-else class="inventory-balance-details__empty">Товар пока не зарегистрирован на складах.</p>

					<div v-if="!loadingDetails && !detailsError && stockMovements.length" class="inventory-balance-details__last-operation">
						<strong>Последняя операция</strong>
						<div class="inventory-balance-details__movement">
							<UIcon name="i-lucide-file-text" aria-hidden="true" />
							<div><b>{{ stockMovements[0]?.documentNumber }}</b><span>{{ stockMovements[0]?.createdAt }} · {{ stockMovements[0]?.actorName }} · {{ stockMovements[0]?.warehouseTitle }}{{ stockMovements[0]?.destinationWarehouseTitle ? ` → ${stockMovements[0].destinationWarehouseTitle}` : '' }}</span></div>
							<b :class="Number(stockMovements[0]?.quantityDelta) >= 0 ? 'inventory-balance-details__positive' : 'inventory-balance-details__negative'">
								{{ Number(stockMovements[0]?.quantityDelta) > 0 ? '+' : '' }}{{ formatQuantity(stockMovements[0]?.quantityDelta ?? '0') }} {{ selected.metricTitle }}
							</b>
						</div>
					</div>
					</template>
					<div v-else-if="detailsTab === 'history'" class="inventory-balance-details__history">
						<div v-if="loadingDetails" class="inventory-balance-details__loading"><USkeleton v-for="item in 3" :key="item" class="h-12 w-full" /></div>
						<p v-else-if="detailsError" class="inventory-balance-details__error" role="alert">{{ detailsError }}</p>
						<p v-else-if="!stockMovements.length" class="inventory-balance-details__empty">Движений по этому материалу пока нет.</p>
						<div v-else v-for="movement in stockMovements" :key="movement.id" class="inventory-balance-details__movement">
							<UIcon name="i-lucide-file-text" aria-hidden="true" />
							<div><b>{{ movement.documentNumber }}</b><span>{{ movement.createdAt }} · {{ movement.actorName }} · {{ movement.warehouseTitle }}{{ movement.destinationWarehouseTitle ? ` → ${movement.destinationWarehouseTitle}` : '' }}</span></div>
							<b :class="Number(movement.quantityDelta) >= 0 ? 'inventory-balance-details__positive' : 'inventory-balance-details__negative'">
								{{ Number(movement.quantityDelta) > 0 ? '+' : '' }}{{ formatQuantity(movement.quantityDelta) }} {{ selected.metricTitle }}
							</b>
						</div>
					</div>
				</div>
			</template>
		</UDrawer>
		<UModal v-model:open="transferOpen" title="Перемещение товара" :ui="{ overlay: 'alert-modal-overlay z-[200]', content: 'z-[201]' }">
			<template #body>
				<div class="grid gap-4">
					<UFormField label="С какого склада" required><USelect v-model="sourceWarehouseId" :items="sourceOptions" :ui="{ content: 'z-[210]' }" class="w-full" placeholder="Выберите склад" /></UFormField>
					<UFormField label="Договор назначения" required><USelect v-model="destinationContractId" :items="contractOptions" :ui="{ content: 'z-[210]' }" class="w-full" placeholder="Выберите договор" @update:model-value="destinationWarehouseId = ''" /></UFormField>
					<UFormField label="Склад назначения" required><USelect v-model="destinationWarehouseId" :items="destinationOptions" :ui="{ content: 'z-[210]' }" class="w-full" placeholder="Выберите склад" /></UFormField>
					<UFormField label="Количество" required><UInput v-model="transferQuantity" type="number" min="0.0001" step="0.0001" class="w-full" /></UFormField>
					<p v-if="transferError" role="alert" class="text-error">{{ transferError }}</p>
				</div>
			</template>
			<template #footer><div class="ml-auto flex gap-2"><UButton variant="outline" :disabled="transferBusy" @click="transferOpen = false">Отмена</UButton><UButton :loading="transferBusy" :disabled="!destinationWarehouseId || !transferQuantity" @click="submitTransfer">Переместить</UButton></div></template>
		</UModal>
	</section>
</template>

<style scoped lang="scss">
	.inventory-balances-page {
		display: grid;
		gap: 20px;
	}

	.inventory-balances-page__heading {
		display: flex;
		align-items: flex-end;
		justify-content: space-between;
		gap: 16px;
	}

	.inventory-balances-page__heading h1 {
		margin: 5px 0;
		font-size: 26px;
	}

	.inventory-balances-page__heading p {
		margin: 0;
		color: var(--cx-text-2);
		font-size: 13px;
	}

	.inventory-balances-page__eyebrow {
		color: var(--cx-green-ink);
		font: 11px var(--cx-font-mono);
		letter-spacing: .1em;
		text-transform: uppercase;
	}

	.inventory-balances-page__hint {
		align-self: center;
		color: var(--cx-text-2);
		font-size: 12px;
	}

	.inventory-balances-page__product-link {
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

	.inventory-balances-page__product-link:hover {
		color: var(--cx-green-strong, #1f5945);
	}

	.inventory-balance-details {
		display: grid;
		gap: 18px;
	}

	.inventory-balance-details__total {
		display: grid;
		gap: 4px;
		padding: 20px;
		border-radius: var(--cx-radius-md);
		background: color-mix(in srgb, var(--cx-green-ink) 9%, var(--cx-surface-raised));
	}

	.inventory-balance-details__total strong {
		font-size: 34px;
		line-height: 1.2;
	}

	.inventory-balance-details__total strong span {
		font-size: 20px;
	}

	.inventory-balance-details__total > span,
	.inventory-balance-details__note,
	.inventory-balance-details__empty {
		color: var(--cx-text-2);
		font-size: 13px;
	}

	.inventory-balance-details__section-title {
		font-size: 14px;
		font-weight: 600;
	}

	.inventory-balance-details__tabs {
		display: flex;
		gap: 24px;
		border-bottom: 1px solid var(--cx-border);
	}

	.inventory-balance-details__tabs button {
		padding: 8px 4px;
		border-bottom: 2px solid transparent;
		color: var(--cx-text-2);
		font-size: 13px;
	}

	.inventory-balance-details__tabs button[aria-selected='true'] {
		border-color: var(--cx-green-ink);
		color: var(--cx-green-ink);
		font-weight: 600;
	}

	.inventory-balance-details__last-operation,
	.inventory-balance-details__history {
		display: grid;
		gap: 12px;
		padding-top: 18px;
		border-top: 1px solid var(--cx-border);
	}

	.inventory-balance-details__movement {
		display: grid;
		grid-template-columns: 20px minmax(0, 1fr) auto;
		align-items: start;
		gap: 10px;
		padding: 8px 0;
		font-size: 13px;
	}

	.inventory-balance-details__movement > div {
		display: grid;
		gap: 4px;
	}

	.inventory-balance-details__movement span {
		color: var(--cx-text-2);
		font-size: 12px;
	}

	.inventory-balance-details__positive {
		color: var(--cx-green-ink);
	}

	.inventory-balance-details__negative {
		color: var(--cx-danger-ink, #b42318);
	}

	.inventory-balance-details__list,
	.inventory-balance-details__loading {
		display: grid;
	}

	.inventory-balance-details__row {
		display: grid;
		grid-template-columns: 20px minmax(0, 1fr) auto;
		align-items: center;
		gap: 10px;
		min-height: 52px;
		border-bottom: 1px solid var(--cx-border);
		font-size: 13px;
	}

	.inventory-balance-details__row > span {
		min-width: 0;
	}

	.inventory-balance-details__row strong {
		white-space: nowrap;
	}

	.inventory-balance-details__note {
		padding-top: 14px;
		border-top: 1px solid var(--cx-border);
	}

	.inventory-balance-details__error {
		color: var(--cx-danger-ink, #b42318);
	}
</style>
