<script lang="ts" setup>
	import { onMounted, ref } from 'vue'
	import { useRoute, useRouter } from 'vue-router'
	import { isAppApiError, useApiClient } from '../../../shared/api'
	import { type ContractResource, loadContracts } from '../../projects/api'

	type LoadState = 'loading' | 'ready' | 'error'

	const client = useApiClient()
	const route = useRoute()
	const router = useRouter()
	const contracts = ref<ContractResource[]>(route.meta.contracts ?? [])
	const state = ref<LoadState>(route.meta.contractsResolved ? (route.meta.contractsLoadFailed ? 'error' : 'ready') : 'loading')
	const error = ref(route.meta.contractsLoadFailed ? 'Не удалось загрузить договоры. Проверьте права доступа и повторите попытку.' : '')

	const stats = [
		{ label: 'Договоры', value: '19', detail: 'в работе' },
		{ label: 'Сметы', value: '10', detail: 'опубликовано' },
		{ label: 'Замечания', value: '0', detail: 'требуют внимания' },
	]

	onMounted(() => {
		if (!route.meta.contractsResolved) void load()
	})

	async function load(): Promise<void> {
		state.value = 'loading'
		error.value = ''
		try {
			contracts.value = await loadContracts(client)
			state.value = 'ready'
		} catch (cause) {
			state.value = 'error'
			if (isAppApiError(cause) && cause.type === 'forbidden') error.value = 'У вашей учётной записи нет доступа к списку договоров.'
			else if (isAppApiError(cause) && cause.type === 'unauthorized') error.value = 'Сеанс завершён. Войдите в систему и повторите попытку.'
			else error.value = cause instanceof Error ? cause.message : 'Не удалось загрузить список договоров.'
		}
	}

	function startNew(): void {
		void router.push({ name: 'contract-create-wizard' })
	}
</script>

<template>
	<section class="overview-page">
		<header class="overview-page__heading">
			<div>
				<span class="overview-page__eyebrow">Рабочее пространство</span>
				<h1>Рабочий стол</h1>
				<p>Договоры, сметы и вопросы, которые требуют внимания.</p>
			</div>
			<UButton icon="i-lucide-plus" @click="startNew">Новый договор</UButton>
		</header>

		<section class="overview-page__summary" aria-label="Ключевые показатели">
			<div class="overview-page__summary-title">
				<span>Состояние работы</span>
				<strong>Ключевые показатели</strong>
			</div>
			<div v-for="item in stats" :key="item.label" class="overview-page__stat">
				<span>{{ item.label }}</span>
				<strong>{{ item.value }}</strong>
				<small>{{ item.detail }}</small>
			</div>
		</section>

		<section class="overview-page__contracts" aria-labelledby="overview-contracts-title">
			<div class="overview-page__section-heading">
				<div>
					<span class="overview-page__section-kicker">Реестр</span>
					<h2 id="overview-contracts-title">Договоры</h2>
					<p>Договоры вашей организации</p>
				</div>
				<UButton size="sm" color="neutral" variant="outline" :loading="state === 'loading'" @click="load">Обновить</UButton>
			</div>

			<div v-if="state === 'loading'" aria-label="Загружаем договоры" class="overview-page__loading">
				<USkeleton class="h-16 w-full" />
				<USkeleton class="h-16 w-full" />
				<USkeleton class="h-16 w-full" />
			</div>
			<div v-else-if="state === 'error'" class="overview-page__error" role="alert">
				<UIcon aria-hidden="true" name="i-lucide-circle-alert" />
				<div><strong>Список договоров недоступен</strong><p>{{ error }}</p></div>
				<UButton variant="outline" @click="load">Повторить</UButton>
			</div>
			<template v-else>
				<div v-if="contracts.length > 0" class="overview-page__table">
					<div class="overview-page__table-head" aria-hidden="true">
						<span>Договор</span><span>Заказчик</span><span>Адрес объекта</span>
					</div>
					<ul>
						<li v-for="contract in contracts" :key="contract.id">
							<div class="overview-page__contract-number">
								<strong>№ {{ contract.number }}</strong>
								<small v-if="contract.description">{{ contract.description }}</small>
							</div>
							<span class="overview-page__contract-customer">{{ contract.customerTitle || 'Не указан' }}</span>
							<span class="overview-page__contract-address">{{ contract.address || 'Не указан' }}</span>
						</li>
					</ul>
				</div>
				<div v-else class="overview-page__empty">
					<UIcon name="i-lucide-files" aria-hidden="true" />
					<strong>Договоров пока нет</strong>
					<p>Создайте первый договор, чтобы начать работу.</p>
					<UButton variant="outline" @click="startNew">Создать договор</UButton>
				</div>
			</template>
		</section>
	</section>
</template>

<style lang="scss" scoped>
	.overview-page { display: grid; gap: 28px; }
	.overview-page__heading, .overview-page__section-heading {
		display: flex; align-items: flex-start; justify-content: space-between; gap: 20px;
	}
	.overview-page__heading h1 {
		margin: 8px 0 6px; font-size: clamp(28px, 3vw, 36px); font-weight: 600;
		letter-spacing: -.035em; line-height: 1.15;
	}
	.overview-page__heading p, .overview-page__section-heading p {
		margin: 0; color: var(--cx-muted); font-size: 14px;
	}
	.overview-page__eyebrow, .overview-page__section-kicker {
		color: var(--cx-green-ink); font-size: 11px; font-weight: 600;
		letter-spacing: .1em; text-transform: uppercase;
	}
	.overview-page__heading :deep(button) { margin-top: 12px; }
	.overview-page__summary {
		display: grid; grid-template-columns: minmax(180px, 1.2fr) repeat(3, minmax(120px, 1fr));
		border: 1px solid var(--cx-border); border-radius: var(--cx-radius-lg);
		background: var(--cx-surface-raised);
	}
	.overview-page__summary-title, .overview-page__stat {
		display: grid; align-content: center; gap: 4px; min-height: 112px; padding: 18px 24px;
	}
	.overview-page__summary-title {
		background: var(--cx-surface); border-radius: var(--cx-radius-lg) 0 0 var(--cx-radius-lg);
	}
	.overview-page__summary-title span, .overview-page__stat span {
		color: var(--cx-muted); font-size: 12px;
	}
	.overview-page__summary-title strong { font-size: 16px; font-weight: 600; }
	.overview-page__stat + .overview-page__stat { border-left: 1px solid var(--cx-border); }
	.overview-page__stat strong {
		font-size: 30px; font-weight: 600; font-variant-numeric: tabular-nums; line-height: 1.1;
	}
	.overview-page__stat small { color: var(--cx-muted); font-size: 12px; }
	.overview-page__contracts {
		overflow: hidden; border: 1px solid var(--cx-border);
		border-radius: var(--cx-radius-lg); background: var(--cx-surface-raised);
	}
	.overview-page__section-heading { align-items: center; padding: 24px 26px; }
	.overview-page__section-heading h2 {
		margin: 4px 0; font-size: 21px; font-weight: 600; letter-spacing: -.02em;
	}
	.overview-page__table-head, .overview-page__table li {
		display: grid; grid-template-columns: minmax(170px, 1.1fr) minmax(180px, 1.1fr) minmax(220px, 1.5fr);
		align-items: center; gap: 18px; padding: 15px 26px;
	}
	.overview-page__table-head {
		border-top: 1px solid var(--cx-border); border-bottom: 1px solid var(--cx-border);
		background: var(--cx-bg); color: var(--cx-muted); font-size: 11px; font-weight: 600;
		letter-spacing: .05em; text-transform: uppercase;
	}
	.overview-page__table ul { margin: 0; padding: 0; list-style: none; }
	.overview-page__table li { min-height: 68px; font-size: 13px; }
	.overview-page__table li + li { border-top: 1px solid var(--cx-border); }
	.overview-page__contract-number { display: grid; min-width: 0; gap: 3px; }
	.overview-page__contract-number strong { font-weight: 600; }
	.overview-page__contract-number small, .overview-page__contract-address { color: var(--cx-muted); }
	.overview-page__contract-number small, .overview-page__contract-customer, .overview-page__contract-address {
		overflow: hidden; text-overflow: ellipsis; white-space: nowrap;
	}
	.overview-page__loading { display: grid; gap: 8px; padding: 16px 26px 26px; }
	.overview-page__error {
		display: flex; align-items: center; gap: 14px; padding: 24px 26px;
		border-top: 1px solid var(--cx-border);
	}
	.overview-page__error > :deep(svg) { flex: 0 0 auto; color: var(--cx-red-ink); }
	.overview-page__error div { flex: 1; }
	.overview-page__error p, .overview-page__empty p {
		margin: 4px 0 0; color: var(--cx-muted); font-size: 13px;
	}
	.overview-page__empty {
		display: grid; justify-items: center; gap: 8px; padding: 48px 20px;
		border-top: 1px solid var(--cx-border); text-align: center;
	}
	.overview-page__empty > :deep(svg) { width: 24px; height: 24px; color: var(--cx-green-ink); }
	.overview-page__empty :deep(button) { margin-top: 8px; }
	@media (max-width: 900px) {
		.overview-page__summary { grid-template-columns: repeat(3, minmax(0, 1fr)); }
		.overview-page__summary-title {
			grid-column: 1 / -1; min-height: auto;
			border-radius: var(--cx-radius-lg) var(--cx-radius-lg) 0 0;
		}
		.overview-page__table-head, .overview-page__table li {
			grid-template-columns: minmax(140px, 1fr) minmax(140px, 1fr);
		}
		.overview-page__table-head span:last-child, .overview-page__contract-address { display: none; }
	}
	@media (max-width: 600px) {
		.overview-page { gap: 20px; }
		.overview-page__heading { flex-direction: column; gap: 8px; }
		.overview-page__heading :deep(button) { margin-top: 0; }
		.overview-page__summary { grid-template-columns: 1fr; }
		.overview-page__summary-title { grid-column: auto; }
		.overview-page__stat {
			grid-template-columns: 1fr auto; min-height: auto; padding: 14px 18px;
		}
		.overview-page__stat strong { grid-column: 2; grid-row: 1 / 3; align-self: center; }
		.overview-page__stat + .overview-page__stat { border-top: 1px solid var(--cx-border); border-left: 0; }
		.overview-page__section-heading { padding: 18px; }
		.overview-page__section-heading p, .overview-page__table-head { display: none; }
		.overview-page__table li {
			grid-template-columns: 1fr; gap: 5px; padding: 15px 18px;
			border-top: 1px solid var(--cx-border);
		}
		.overview-page__contract-customer { color: var(--cx-muted); }
	}
</style>
