<script setup lang="ts">
	type LoadState = 'idle' | 'loading' | 'ready' | 'error'

	withDefaults(defineProps<{
		title: string
		description: string
		state?: LoadState
		error?: string
	}>(), { state: 'ready', error: '' })
	defineEmits<{ refresh: [] }>()
</script>

<template>
	<section class="identity-page">
		<header class="identity-page__heading">
			<div>
				<span class="identity-page__eyebrow">Identity</span>
				<h1>{{ title }}</h1>
				<p>{{ description }}</p>
			</div>
			<div class="identity-page__heading-actions"><slot name="actions" /></div>
		</header>

		<slot name="search" />

		<div v-if="state === 'loading' || state === 'idle'" class="identity-page__loading" aria-label="Загрузка списка">
			<USkeleton class="h-12 w-full" />
			<USkeleton class="h-64 w-full" />
		</div>
		<div v-else-if="state === 'error'" class="identity-page__error" role="alert">
			<UIcon name="i-lucide-circle-alert" aria-hidden="true" />
			<div><strong>Список недоступен</strong><p>{{ error }}</p></div>
			<UButton color="neutral" variant="outline" @click="$emit('refresh')">Повторить</UButton>
		</div>
		<slot v-else />
	</section>
</template>

<style scoped lang="scss">
	.identity-page {
		display: grid;
		gap: 18px;
	}

	.identity-page__heading {
		display: flex;
		align-items: flex-start;
		justify-content: space-between;
		gap: 16px;
	}

	.identity-page__heading-actions {
		display: flex;
		align-items: flex-end;
		flex-direction: column;
		gap: 8px;
	}

	.identity-page__heading h1 {
		margin: 5px 0;
		font-size: 26px;
	}

	.identity-page__heading p {
		margin: 0;
		color: var(--cx-text-2);
		font-size: 13px;
	}

	.identity-page__eyebrow {
		color: var(--cx-green-ink);
		font: 11px var(--cx-font-mono);
		letter-spacing: .1em;
		text-transform: uppercase;
	}

	.identity-page__loading {
		display: grid;
		gap: 10px;
	}

	.identity-page__error {
		display: flex;
		align-items: center;
		gap: 12px;
		padding: 16px;
		border: 1px solid var(--cx-border);
		border-radius: var(--cx-radius-lg);
		background: var(--cx-surface-raised);
	}

	.identity-page__error > :deep(svg) {
		flex: 0 0 auto;
		color: var(--cx-green-ink);
	}

	.identity-page__error div {
		flex: 1;
	}

	.identity-page__error p {
		margin: 4px 0 0;
		color: var(--cx-text-2);
		font-size: 12px;
	}

	@media (max-width: 700px) {
		.identity-page__heading {
			align-items: stretch;
			flex-direction: column;
		}

		.identity-page__heading-actions {
			align-items: flex-start;
		}

		.identity-page__error {
			align-items: flex-start;
			flex-direction: column;
		}
	}
</style>
