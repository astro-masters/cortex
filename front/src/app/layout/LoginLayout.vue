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
		min-height: 100dvh;
		display: grid;
		place-items: center;
		padding: clamp(16px, 4vw, 32px);
		background: var(--cx-nav);
	}
</style>
