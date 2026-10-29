<template>
	<section class="inventory-drafts">
		<h1>Черновики приёмки</h1>
		<p>Страница находится в разработке.</p>
		<UButton :to="{ name: 'warehouse-document-create' }" color="neutral" variant="outline" icon="i-lucide-arrow-left">К приёмке</UButton>
	</section>
</template>

<style scoped>
.inventory-drafts { max-width: 1500px; margin: 0 auto; padding: 22px 28px; }
.inventory-drafts h1 { font-size: 24px; font-weight: 600; }
.inventory-drafts p { margin: 16px 0; color: #66726c; }
</style>
