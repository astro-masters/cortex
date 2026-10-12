<template>
  <section class="page">
    <div class="page__heading">
      <span class="page__eyebrow">Рабочее пространство</span>
      <h1>Обзор</h1>
      <p>Основные разделы Cortex доступны в боковой навигации.</p>
    </div>

    <div class="module-grid">
      <RouterLink class="module-card" to="/projects">
        <UIcon name="i-lucide-building-2" class="module-card__icon" />
        <strong>Проекты</strong>
        <span>Реестр проектов и зданий</span>
        <UIcon name="i-lucide-arrow-up-right" class="module-card__arrow" />
      </RouterLink>
      <RouterLink class="module-card" to="/estimates">
        <UIcon name="i-lucide-list-tree" class="module-card__icon" />
        <strong>Сметы</strong>
        <span>Версии, позиции и импорт</span>
        <UIcon name="i-lucide-arrow-up-right" class="module-card__arrow" />
      </RouterLink>
    </div>
  </section>
</template>

<style scoped lang="scss">
.page__heading {
  margin-bottom: 22px;

  h1 {
    margin: 7px 0 6px;
    font-size: 26px;
    line-height: 1.2;
    font-weight: 600;
  }

  p {
    margin: 0;
    color: var(--cx-text-2);
  }
}

.page__eyebrow {
  color: var(--cx-green-ink);
  font: 11px var(--cx-font-mono);
  letter-spacing: .12em;
  text-transform: uppercase;
}

.module-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
}

.module-card {
  position: relative;
  min-height: 142px;
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 6px;
  padding: 18px;
  border-radius: var(--cx-radius-lg);
  background: var(--cx-surface-raised);
  box-shadow: var(--cx-shadow-box);
  color: var(--cx-text);
  text-decoration: none;
  transition: transform .18s var(--cx-ease);

  &:hover {
    transform: translateY(-2px);
  }

  strong {
    margin-top: 10px;
    font-size: 16px;
  }

  span {
    color: var(--cx-text-2);
    font-size: 13px;
  }

  &__icon {
    width: 21px;
    height: 21px;
    color: var(--cx-green-ink);
  }

  &__arrow {
    position: absolute;
    top: 18px;
    right: 18px;
    width: 17px;
    height: 17px;
  }
}

@media (max-width: 760px) {
  .module-grid {
    grid-template-columns: 1fr;
  }
}
</style>
