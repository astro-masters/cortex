<template>
	<section class="page">
		<div class="page__heading">
			<span class="page__eyebrow">Модуль</span>
			<h1>Проекты</h1>
			<p>Здесь появится реестр проектов после подключения API.</p>
		</div>
		<div class="empty-state">
			<UIcon class="empty-state__icon" name="i-lucide-building-2" />
			<strong>Раздел подготовлен</strong>
			<span>Данные проекта пока не загружаются.</span>
		</div>
	</section>
</template>

<style lang="scss" scoped>
	@use '../../../shared/styles/page';
</style>
