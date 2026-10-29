<script setup lang="ts">
	import TransitionRoute from "@/shared/ui/route/TransitionRoute.vue";
	import RouteTabs from "@/shared/ui/tabs/RouteTabs.vue";

	const tabs = [
		{
			name: 'identity-users',
			title: 'Пользователи',
			icon: 'i-lucide-users'
		}, {
			name: 'identity-roles',
			title: 'Роли',
			icon: 'i-lucide-shield-check'
		}, {
			name: 'identity-permissions',
			title: 'Права доступа',
			icon: 'i-lucide-key-round'
		}
	]
</script>
<template>
	<section class="identity-layout">
		<RouteTabs label="Раздел Identity" :items="tabs" />

		<TransitionRoute />
	</section>
</template>

<style scoped lang="scss">
	.identity-layout {
		display: grid;
		gap: 18px;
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
