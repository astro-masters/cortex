<script lang="ts" setup>
	import { ref } from 'vue'
	import EstimateImportDrawer from '../ui/EstimateImportDrawer.vue'

	const importOpen = ref(false)
</script>

<template>
	<section class="estimates-page">
		<header class="estimates-page__heading">
			<div><span class="estimates-page__eyebrow">Модуль</span><h1>Сметы</h1><p>Импортируйте XLSX в выбранный договор и опубликуйте новую версию после
				проверки.</p></div>
			<UButton icon="i-lucide-upload" @click="importOpen = true">Импортировать смету</UButton>
		</header>
		<div class="estimates-page__panel">
			<UIcon name="i-lucide-file-spreadsheet" />
			<div><strong>Предпросмотр до публикации</strong><p>Ошибки и сопоставление каталога будут показаны до создания новой версии сметы.</p></div>
		</div>
		<EstimateImportDrawer v-model:open="importOpen" />
	</section>
</template>

<style lang="scss" scoped>
	.estimates-page {
		display: grid;
		gap: 20px;
	}

	.estimates-page__heading {
		display: flex;
		justify-content: space-between;
		align-items: flex-start;
		gap: 16px;
	}

	.estimates-page__heading h1 {
		margin: 5px 0;
		font-size: 26px;
	}

	.estimates-page__heading p {
		margin: 0;
		color: var(--cx-text-2);
		font-size: 13px;
	}

	.estimates-page__eyebrow {
		color: var(--cx-green-ink);
		font: 11px var(--cx-font-mono);
		letter-spacing: .1em;
		text-transform: uppercase;
	}

	.estimates-page__panel {
		display: flex;
		align-items: flex-start;
		gap: 12px;
		padding: 18px;
		border: 1px solid var(--cx-border);
		border-radius: var(--cx-radius-lg);
		background: var(--cx-surface-raised);
	}

	.estimates-page__panel > :deep(svg) {
		color: var(--cx-green-ink);
	}

	.estimates-page__panel strong {
		font-size: 14px;
	}

	.estimates-page__panel p {
		margin: 5px 0 0;
		color: var(--cx-text-2);
		font-size: 12px;
	}

	@media (max-width: 700px) {
		.estimates-page__heading {
			flex-direction: column;
		}
		.estimates-page__heading :deep(button) {
			width: 100%;
			justify-content: center;
		}
	}
</style>
