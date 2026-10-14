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
		{ label: 'Договоры', value: '19', detail: 'в работе', icon: 'i-lucide-files' },
		{ label: 'Сметы', value: '10', detail: 'опубликовано', icon: 'i-lucide-list-tree' },
		{ label: 'Замечания', value: '0', detail: 'требуют внимания', icon: 'i-lucide-circle-check' },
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
				<div><span class="overview-page__eyebrow">Рабочее пространство</span><h1>Обзор</h1><p>Договоры и сметы вашей организации.</p></div>
				<UButton icon="i-lucide-plus" @click="startNew">Новый договор</UButton>
		</header>

		<div v-if="state === 'loading'" aria-label="Загружаем договоры" class="overview-page__loading">
				<USkeleton class="h-24 w-full" />
				<USkeleton class="h-40 w-full" />
		</div>
		<div v-else-if="state === 'error'" class="overview-page__error" role="alert">
				<UIcon aria-hidden="true" name="i-lucide-circle-alert" />
				<div><strong>Список договоров недоступен</strong><p>{{ error }}</p></div>
				<UButton variant="outline" @click="load">Повторить</UButton>
		</div>
		<template v-else>
				<UPageGrid class="overview-page__stats">
					<UCard v-for="item in stats" :key="item.label" class="overview-page__stat">
						<div class="overview-page__stat-top"><span>{{ item.label }}</span>
							<UIcon :name="item.icon" aria-hidden="true" />
						</div>
						<strong>{{ item.value }}</strong><small>{{ item.detail }}</small>
					</UCard>
				</UPageGrid>

				<section class="overview-page__contracts">
					<div class="overview-page__section-heading">
						<div><h2>Договоры</h2><span>{{ contracts.length }} в загруженной странице</span></div>
						<UButton size="sm" variant="outline" @click="load">Обновить список</UButton>
					</div>
					<ul>
						<li v-for="contract in contracts" :key="contract.id">
							<div class="overview-page__contract-icon">
								<UIcon name="i-lucide-file-text" />
							</div>
							<div class="overview-page__contract-copy"><strong>Договор {{ contract.number }}</strong><span>{{
									contract.customerTitle
								}} · {{ contract.address }}</span><small v-if="contract.description">{{ contract.description }}</small></div>
							<UIcon aria-hidden="true" class="overview-page__arrow" name="i-lucide-arrow-up-right" />
						</li>
					</ul>
				<p v-if="contracts.length === 0" class="overview-page__empty">Договоров пока нет. Создайте первый договор.</p>
			</section>
		</template>
	</section>
</template>

<style lang="scss" scoped>
	.overview-page {
		display: grid;
		gap: 22px;
	}

	.overview-page__heading {
		display: flex;
		align-items: flex-start;
		justify-content: space-between;
		gap: 16px;
	}

	.overview-page__heading h1 {
		margin: 5px 0;
		font-size: 26px;
	}

	.overview-page__heading p {
		margin: 0;
		color: var(--cx-text-2);
		font-size: 13px;
	}

	.overview-page__eyebrow {
		color: var(--cx-green-ink);
		font: 11px var(--cx-font-mono);
		letter-spacing: .1em;
		text-transform: uppercase;
	}

	.overview-page__stats {
		grid-template-columns: repeat(3, minmax(0, 1fr));
	}

	.overview-page__stat {
		display: grid;
		gap: 8px;
		background: var(--cx-surface-raised);
		color: var(--cx-text);
	}

	.overview-page__stat-top {
		display: flex;
		align-items: center;
		justify-content: space-between;
		color: var(--cx-text-2);
		font-size: 12px;
	}

	.overview-page__stat-top :deep(svg) {
		color: var(--cx-green-ink);
	}

	.overview-page__stat > strong {
		font-size: 26px;
		line-height: 1;
	}

	.overview-page__stat small {
		color: var(--cx-text-2);
		font-size: 11px;
	}

	.overview-page__contracts {
		padding: 18px;
		border: 1px solid var(--cx-border);
		border-radius: var(--cx-radius-lg);
		background: var(--cx-surface-raised);
		box-shadow: var(--cx-shadow-box);
	}

	.overview-page__section-heading {
		display: flex;
		align-items: center;
		justify-content: space-between;
		gap: 12px;
		margin-bottom: 12px;
	}

	.overview-page__section-heading h2 {
		margin: 0 0 3px;
		font-size: 17px;
	}

	.overview-page__section-heading span {
		color: var(--cx-text-2);
		font-size: 11px;
	}

	.overview-page__contracts ul {
		display: grid;
		gap: 6px;
		margin: 0;
		padding: 0;
		list-style: none;
	}

	.overview-page__contracts li {
		display: flex;
		align-items: center;
		gap: 12px;
		padding: 12px 8px;
		border-top: 1px solid var(--cx-border);
	}

	.overview-page__contract-icon {
		display: grid;
		place-items: center;
		width: 36px;
		height: 36px;
		flex: 0 0 auto;
		border-radius: var(--cx-radius-md);
		background: color-mix(in srgb, var(--cx-green-ink) 9%, transparent);
		color: var(--cx-green-ink);
	}

	.overview-page__contract-copy {
		display: grid;
		min-width: 0;
		flex: 1;
		gap: 3px;
	}

	.overview-page__contract-copy strong {
		font-size: 13px;
	}

	.overview-page__contract-copy span, .overview-page__contract-copy small {
		overflow: hidden;
		color: var(--cx-text-2);
		font-size: 11px;
		text-overflow: ellipsis;
		white-space: nowrap;
	}

	.overview-page__arrow {
		color: var(--cx-text-2);
	}

	.overview-page__empty {
		margin: 0;
		padding: 20px 0;
		color: var(--cx-text-2);
		text-align: center;
	}

	.overview-page__error {
		display: flex;
		align-items: center;
		gap: 12px;
		padding: 16px;
		border: 1px solid var(--cx-border);
		border-radius: var(--cx-radius-lg);
		color: var(--cx-text);
	}

	.overview-page__error > :deep(svg) {
		flex: 0 0 auto;
		color: var(--cx-danger, #a83327);
	}

	.overview-page__error div {
		flex: 1;
	}

	.overview-page__error p {
		margin: 4px 0 0;
		color: var(--cx-text-2);
		font-size: 12px;
	}

	.overview-page__loading {
		display: grid;
		gap: 12px;
	}

	@media (max-width: 760px) {
		.overview-page__stats {
			grid-template-columns: 1fr;
		}
		.overview-page__heading {
			align-items: stretch;
			flex-direction: column;
		}
		.overview-page__heading :deep(button) {
			justify-content: center;
		}
	}
</style>
