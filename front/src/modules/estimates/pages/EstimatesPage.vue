<script lang="ts" setup>
	import { onMounted, ref } from 'vue'
	import { useRouter } from 'vue-router'
	import { isAppApiError, useApiClient } from '@/shared/api'
	import EstimateImportDrawer from '../ui/EstimateImportDrawer.vue'
	import { type ContractEstimateResource, type EstimatePosition, getContractEstimate, getEstimatePositions } from '../api'
	import { type ContractResource, loadContracts } from '../../projects/api'

	type EstimateCard = {
		contract: ContractResource
		estimate: ContractEstimateResource
		positions: EstimatePosition[]
		productCount: number
		workCount: number
		total: number
	}

	const client = useApiClient()
	const router = useRouter()
	const importOpen = ref(false)
	const loading = ref(true)
	const error = ref('')
	const cards = ref<EstimateCard[]>([])

	onMounted(() => void loadEstimates())

	async function loadEstimates(): Promise<void> {
		loading.value = true
		error.value = ''
		try {
			const contracts: ContractResource[] = []
			for (let page = 1; ; page += 1) {
				const items = await loadContracts(client, page)
				contracts.push(...items)
				if (items.length < 30) break
			}
			const results = await Promise.all(contracts.map(async contract => {
				try {
					const estimate = await getContractEstimate(client, contract.id)
					const positions = await getEstimatePositions(client, estimate.currentVersionId)
					return { contract, estimate, positions }
				} catch (cause) {
					if (isAppApiError(cause) && cause.type === 'not_found') return null
					throw cause
				}
			}))
			cards.value = results.filter((item): item is NonNullable<typeof item> => item !== null).map(item => {
				const children = new Set(item.positions.map(position => position.parentId).filter((id): id is number => id !== null))
				const leafPositions = item.positions.filter(position => !children.has(position.id))
				return {
					...item,
					productCount: item.positions.filter(position => position.type === 'material').length,
					workCount: item.positions.filter(position => position.type === 'work').length,
					total: leafPositions.reduce((sum, position) => sum + Number(position.total ?? 0), 0),
				}
			})
		} catch (cause) {
			error.value = cause instanceof Error ? cause.message : 'Не удалось загрузить сметы.'
		} finally {
			loading.value = false
		}
	}

	function openEstimate(card: EstimateCard): void {
		void router.push({
			name: 'estimate-detail',
			params: {
				contractId: card.contract.id,
				estimateId: card.estimate.id,
				contractNumber: card.contract.number,
			},
		})
	}

	function formatDate(value: string): string {
		return new Intl.DateTimeFormat('ru-RU', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(value))
	}

	function formatMoney(value: number): string {
		return new Intl.NumberFormat('ru-RU', { style: 'currency', currency: 'RUB', maximumFractionDigits: 2 }).format(value)
	}
</script>

<template>
	<section class="estimates-page">
		<header class="estimates-page__heading">
			<div><span class="estimates-page__eyebrow">Модуль</span><h1>Сметы</h1><p>Опубликованные версии смет по договорам.</p></div>
			<UButton icon="i-lucide-upload" @click="importOpen = true">Импортировать смету</UButton>
		</header>

		<div v-if="loading" class="estimates-page__cards" aria-label="Загрузка смет">
			<USkeleton v-for="item in 3" :key="item" class="h-48 w-full" />
		</div>
		<div v-else-if="error" class="estimates-page__state" role="alert">
			<UIcon name="i-lucide-circle-alert" />
			<div><strong>Список смет недоступен</strong><p>{{ error }}</p></div>
			<UButton color="secondary" variant="outline" @click="loadEstimates">Повторить</UButton>
		</div>
		<div v-else-if="cards.length" class="estimates-page__cards">
			<button v-for="card in cards" :key="card.estimate.id" class="estimate-card" type="button" @click="openEstimate(card)">
				<div class="estimate-card__top">
					<div><span class="estimate-card__eyebrow">Договор</span><h2>{{ card.contract.number }}</h2></div>
					<UIcon name="i-lucide-arrow-up-right" aria-hidden="true" />
				</div>
				<p class="estimate-card__customer">{{ card.contract.customerTitle }}</p>
				<div class="estimate-card__stats">
					<div><span>Последний импорт</span><strong>{{ formatDate(card.estimate.currentVersionCreatedAt) }}</strong></div>
					<div><span>Товары</span><strong>{{ card.productCount }}</strong></div>
					<div><span>Работы</span><strong>{{ card.workCount }}</strong></div>
				</div>
				<div class="estimate-card__total"><span>Итоговая сумма</span><strong>{{ formatMoney(card.total) }}</strong></div>
			</button>
		</div>
		<div v-else class="estimates-page__empty">
			<UIcon name="i-lucide-file-spreadsheet" />
			<strong>Опубликованных смет пока нет</strong>
			<p>После импорта и публикации смета появится в этом списке.</p>
		</div>
		<EstimateImportDrawer v-model:open="importOpen" @published="loadEstimates" />
	</section>
</template>

<style lang="scss" scoped>
	.estimates-page {
		display: grid;
		gap: 20px;
	}

	.estimates-page__heading {
		display: flex;
		justify-content: space-between;
		align-items: flex-start;
		gap: 16px;
	}

	.estimates-page__heading h1 {
		margin: 5px 0;
		font-size: 26px;
	}

	.estimates-page__heading p {
		margin: 0;
		color: var(--cx-text-2);
		font-size: 13px;
	}

	.estimates-page__eyebrow, .estimate-card__eyebrow {
		color: var(--cx-green-ink);
		font: 11px var(--cx-font-mono);
		letter-spacing: .1em;
		text-transform: uppercase;
	}

	.estimates-page__cards {
		display: grid;
		grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
		gap: 14px;
	}

	.estimate-card {
		display: grid;
		gap: 14px;
		padding: 18px;
		border: 1px solid var(--cx-border);
		border-radius: var(--cx-radius-lg);
		background: var(--cx-surface-raised);
		color: var(--cx-text);
		text-align: left;
		cursor: pointer;
		transition: border-color .18s, transform .18s;
	}

	.estimate-card:hover {
		border-color: var(--cx-green);
		transform: translateY(-2px);
	}

	.estimate-card:focus-visible {
		outline: 2px solid var(--cx-green);
		outline-offset: 2px;
	}

	.estimate-card__top {
		display: flex;
		justify-content: space-between;
		align-items: flex-start;
	}

	.estimate-card__top h2 {
		margin: 4px 0 0;
		font-size: 21px;
	}

	.estimate-card__top > :deep(svg) {
		color: var(--cx-green-ink);
	}

	.estimate-card__customer {
		margin: -9px 0 0;
		color: var(--cx-text-2);
		font-size: 12px;
	}

	.estimate-card__stats {
		display: grid;
		grid-template-columns: 1fr 1fr;
		gap: 10px;
	}

	.estimate-card__stats div, .estimate-card__total {
		display: grid;
		gap: 4px;
	}

	.estimate-card__stats div:first-child {
		grid-column: 1 / -1;
	}

	.estimate-card__stats span, .estimate-card__total span {
		color: var(--cx-text-2);
		font-size: 11px;
	}

	.estimate-card__stats strong {
		font-size: 13px;
		font-weight: 600;
	}

	.estimate-card__total {
		padding-top: 12px;
		border-top: 1px solid var(--cx-border);
	}

	.estimate-card__total strong {
		color: var(--cx-green-ink);
		font-size: 20px;
	}

	.estimates-page__empty, .estimates-page__state {
		display: flex;
		align-items: center;
		gap: 12px;
		padding: 18px;
		border: 1px solid var(--cx-border);
		border-radius: var(--cx-radius-lg);
		background: var(--cx-surface-raised);
	}

	.estimates-page__empty {
		display: grid;
		justify-items: center;
		padding: 48px 18px;
		text-align: center;
	}

	.estimates-page__empty > :deep(svg) {
		width: 28px;
		height: 28px;
		color: var(--cx-green-ink);
	}

	.estimates-page__empty p, .estimates-page__state p {
		margin: 4px 0 0;
		color: var(--cx-text-2);
		font-size: 12px;
	}

	.estimates-page__state > div {
		flex: 1;
	}

	@media (max-width: 700px) {
		.estimates-page__heading {
			flex-direction: column;
		}
		.estimates-page__heading :deep(button) {
			width: 100%;
			justify-content: center;
		}
	}
</style>
