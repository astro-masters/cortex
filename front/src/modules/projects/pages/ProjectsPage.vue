<template>
  <section class="page">
    <div class="page__heading">
      <span class="page__eyebrow">Модуль</span>
      <h1>Проекты</h1>
      <p>Здесь появится реестр проектов после подключения API.</p>
    </div>
    <div class="empty-state">
      <UIcon name="i-lucide-building-2" class="empty-state__icon" />
      <strong>Раздел подготовлен</strong>
      <span>Данные проекта пока не загружаются.</span>
    </div>
  </section>
</template>

<style scoped lang="scss">
@use '../../../shared/styles/page';
</style>
