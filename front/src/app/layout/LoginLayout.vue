<script setup lang="ts">
	import TransitionRoute from "@/shared/ui/route/TransitionRoute.vue";
</script>
<template>
	<main class="login-layout">
		<TransitionRoute />
	</main>
</template>

<style scoped lang="scss">
	.login-layout {
		min-height: 100vh;
		display: grid;
		place-items: center;
		padding: var(--cx-space-4);
		background: var(--cx-bg);
	}
</style>
