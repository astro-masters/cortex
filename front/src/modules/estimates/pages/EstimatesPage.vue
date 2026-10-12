<template>
  <section class="page">
    <div class="page__heading">
      <span class="page__eyebrow">Модуль</span>
      <h1>Сметы</h1>
      <p>Реестр смет и просмотр позиций будут подключены после готовности API.</p>
    </div>
    <div class="empty-state">
      <UIcon name="i-lucide-list-tree" class="empty-state__icon" />
      <strong>Раздел подготовлен</strong>
      <span>Позиции сметы пока не загружаются.</span>
    </div>
  </section>
</template>

<style scoped lang="scss">
@use '../../../shared/styles/page';
</style>
