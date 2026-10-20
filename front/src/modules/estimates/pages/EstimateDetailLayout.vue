<script setup lang="ts">
	import { computed } from 'vue'
	import { useRoute } from 'vue-router'
	import TransitionRoute from '@/shared/ui/route/TransitionRoute.vue'

	const route = useRoute()
	const params = computed(() => ({
		contractId: String(route.params.contractId),
		estimateId: String(route.params.estimateId),
		contractNumber: String(route.params.contractNumber),
	}))
</script>

<template>
	<section class="estimate-layout">
		<nav class="estimate-layout__menu" aria-label="Вид сметы">
			<RouterLink class="estimate-layout__link" exact-active-class="estimate-layout__link--active" :to="{ name: 'estimate-detail', params }">
				<UIcon name="i-lucide-list-tree" aria-hidden="true" />
				<span>С группировкой</span>
			</RouterLink>
			<RouterLink class="estimate-layout__link" exact-active-class="estimate-layout__link--active" :to="{ name: 'estimate-detail-flat', params }">
				<UIcon name="i-lucide-table-2" aria-hidden="true" />
				<span>Плоская таблица</span>
			</RouterLink>
		</nav>
		<TransitionRoute />
	</section>
</template>

<style scoped lang="scss">
	.estimate-layout { display: grid; gap: 18px; min-width: 0; }
	.estimate-layout__menu {
		display: flex; gap: 4px; width: fit-content; max-width: 100%; padding: 4px;
		border: 1px solid var(--cx-border); border-radius: var(--cx-radius-lg); background: var(--cx-surface-raised);
	}
	.estimate-layout__link {
		display: inline-flex; align-items: center; gap: 8px; padding: 9px 12px;
		border-radius: var(--cx-radius-md); color: var(--cx-text-2); font-size: 12px;
		text-decoration: none; white-space: nowrap;
	}
	.estimate-layout__link:hover { background: var(--cx-surface); color: var(--cx-text); }
	.estimate-layout__link--active { background: var(--cx-nav-active); color: var(--cx-nav-text); }
	@media (max-width: 600px) {
		.estimate-layout__menu { width: 100%; overflow-x: auto; }
		.estimate-layout__link { flex: 1; justify-content: center; padding-inline: 8px; }
	}
</style>
