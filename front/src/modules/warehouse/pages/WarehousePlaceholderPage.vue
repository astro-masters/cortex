<script setup lang="ts">
	defineProps<{
		title: string
		description: string
		icon: string
	}>()
</script>

<template>
	<section class="page">
		<div class="page__heading">
			<span class="page__eyebrow">Склад</span>
			<h1>{{ title }}</h1>
			<p>{{ description }}</p>
		</div>
		<div class="empty-state">
			<UIcon class="empty-state__icon" :name="icon" />
			<strong>Раздел подготовлен</strong>
			<span>Данные пока не загружаются.</span>
		</div>
	</section>
</template>

<style lang="scss" scoped>
	@use '../../../shared/styles/page';
</style>
