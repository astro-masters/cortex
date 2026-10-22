<script setup lang="ts">
	import TransitionRoute from "@/shared/ui/route/TransitionRoute.vue";
	import ApiErrorToastHandler from '@/app/ui/ApiErrorToastHandler.vue'

	const toaster = {
		position: 'bottom-center' as const,
		// position: 'top-center',
		duration: 7000,
		expand: false,
	}
	const ui = {
		button: {
			base: [
				'rounded-md disabled:cursor-not-allowed aria-disabled:cursor-not-allowed disabled:opacity-75 aria-disabled:opacity-75',
				'transition-colors',
				'cursor-pointer'
			]
		},
		input: {
			root: 'rounded-md bg-white',
			base: 'bg-transparent text-[var(--cx-text)] placeholder:text-[var(--cx-muted)]'
		},
		select: {
			base: 'rounded-md bg-white text-[var(--cx-text)]',
			value: 'text-[var(--cx-text)]',
			placeholder: 'text-[var(--cx-muted)]'
		},
		selectMenu: {
			base: 'rounded-md cursor-pointer bg-white text-[var(--cx-text)]',
			content: 'bg-white text-[var(--cx-text)]',
			item: 'cursor-pointer',
			value: 'text-[var(--cx-text)]',
			placeholder: 'text-[var(--cx-muted)]'
		},
		inputNumber: {
			root: 'rounded-md bg-white',
			base: 'bg-transparent text-[var(--cx-text)] placeholder:text-[var(--cx-muted)]'
		},
		textarea: {
			root: 'rounded-md bg-white',
			base: 'bg-transparent text-[var(--cx-text)] placeholder:text-[var(--cx-muted)]'
		}
	}
</script>
<template>
	<UApp :toaster="toaster">
		<div class="bg-default" data-vaul-drawer-wrapper>
			<UTheme :ui="ui" :props="{ drawer: { close: true, closeIcon: 'i-lucide-x' } }">
				<ApiErrorToastHandler />
				<TransitionRoute />
			</UTheme>
		</div>
	</UApp>
</template>

<style>
[role="checkbox"][data-slot="base"] {
	border-radius: 4px !important;
}
</style>
