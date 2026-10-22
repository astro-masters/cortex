<script setup lang="ts">
	defineProps<{ productId: string | null }>()
</script>

<template>
	<section class="product-estimates-tab" aria-labelledby="product-estimates-title">
		<h3 id="product-estimates-title">В сметах</h3>
		<div class="product-estimates-tab__empty">
			<UIcon name="i-lucide-clipboard-list" aria-hidden="true" />
			<strong>Связь со сметами скоро появится</strong>
			<p>Здесь будут показаны сметы, в которых используется этот материал.</p>
		</div>
	</section>
</template>

<style scoped lang="scss">
	.product-estimates-tab {
		display: grid;
		gap: 16px;
	}

	.product-estimates-tab h3 {
		margin: 0;
		font-size: 14px;
		font-weight: 600;
	}

	.product-estimates-tab__empty {
		display: grid;
		justify-items: center;
		gap: 10px;
		padding: 32px 20px;
		border: 1px dashed var(--cx-border);
		border-radius: var(--cx-radius-md);
		color: var(--cx-text-2);
		text-align: center;
	}

	.product-estimates-tab__empty :deep(svg) {
		width: 24px;
		height: 24px;
		color: var(--cx-green-ink);
	}

	.product-estimates-tab__empty strong {
		color: var(--cx-text-1);
		font-size: 13px;
	}

	.product-estimates-tab__empty p {
		margin: 0;
		font-size: 12px;
	}
</style>
