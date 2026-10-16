<script setup lang="ts">
	import TransitionRoute from "@/shared/ui/route/TransitionRoute.vue";

	const toaster = {
		position: 'bottom-center' as const,
		// position: 'top-center',
		duration: 7000,
		expand: false,
	}
	const ui = {
		button: {
			base: [
				'rounded-full disabled:cursor-not-allowed aria-disabled:cursor-not-allowed disabled:opacity-75 aria-disabled:opacity-75',
				'transition-colors',
				'cursor-pointer'
			]
		},
		input: {
			base: 'rounded-full'
		},
		select: {
			base: 'rounded-full'
		},
		selectMenu: {
			base: 'rounded-full cursor-pointer'
		},
		inputNumber: {
			base: 'rounded-full'
		}
	}
</script>
<template>
	<UApp :toaster="toaster">
		<div class="bg-default" data-vaul-drawer-wrapper>
			<UTheme :ui="ui">
				<TransitionRoute />
			</UTheme>
		</div>
	</UApp>
</template>
