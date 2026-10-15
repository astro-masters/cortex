<script setup lang="ts">
	import TransitionRoute from "@/shared/ui/route/TransitionRoute.vue";
</script>
<template>
	<section class="identity-layout">
		<nav class="identity-layout__menu" aria-label="Раздел Identity">
			<RouterLink class="identity-layout__link" active-class="identity-layout__link--active" :to="{ name: 'identity-users' }">
				<UIcon name="i-lucide-users" aria-hidden="true" />
				<span>Пользователи</span>
			</RouterLink>
			<RouterLink class="identity-layout__link" active-class="identity-layout__link--active" :to="{ name: 'identity-roles' }">
				<UIcon name="i-lucide-shield-check" aria-hidden="true" />
				<span>Роли</span>
			</RouterLink>
			<RouterLink class="identity-layout__link" active-class="identity-layout__link--active" :to="{ name: 'identity-permissions' }">
				<UIcon name="i-lucide-key-round" aria-hidden="true" />
				<span>Права доступа</span>
			</RouterLink>
		</nav>

		<TransitionRoute />
	</section>
</template>

<style scoped lang="scss">
	.identity-layout {
		display: grid;
		gap: 18px;
	}

	.identity-layout__menu {
		display: flex;
		gap: 4px;
		width: fit-content;
		max-width: 100%;
		padding: 4px;
		border: 1px solid var(--cx-border);
		border-radius: var(--cx-radius-lg);
		background: var(--cx-surface-raised);
	}

	.identity-layout__link {
		display: inline-flex;
		align-items: center;
		gap: 8px;
		padding: 9px 12px;
		border-radius: var(--cx-radius-md);
		color: var(--cx-text-2);
		font-size: 12px;
		text-decoration: none;
		white-space: nowrap;
	}

	.identity-layout__link:hover {
		background: var(--cx-surface);
		color: var(--cx-text);
	}

	.identity-layout__link--active {
		background: var(--cx-nav-active);
		color: var(--cx-nav-text);
	}

	@media (max-width: 600px) {
		.identity-layout__menu {
			width: 100%;
			overflow-x: auto;
		}

		.identity-layout__link {
			flex: 1;
			justify-content: center;
			padding-inline: 8px;
		}
	}
</style>
