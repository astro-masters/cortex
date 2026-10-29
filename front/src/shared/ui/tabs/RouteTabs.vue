<script setup lang="ts">
defineProps<{ label: string; items: { name: string; title: string; icon?: string }[] }>()
</script>
<template>
  <nav class="route-tabs" :aria-label="label">
    <RouterLink v-for="item in items" :key="item.name" :to="{ name: item.name }" class="route-tabs__link" active-class="route-tabs__link--active">
      <UIcon v-if="item.icon" :name="item.icon" aria-hidden="true" />{{ item.title }}
    </RouterLink>
  </nav>
</template>
<style scoped lang="scss">
.route-tabs { display:flex; gap:24px; max-width:100%; overflow-x:auto; border-bottom:1px solid var(--cx-border); }
.route-tabs__link { display:inline-flex; align-items:center; gap:8px; padding:10px 2px 12px; border-bottom:2px solid transparent; color:var(--cx-text-2); font-size:13px; text-decoration:none; white-space:nowrap; }
.route-tabs__link:hover { color:var(--cx-text); }
.route-tabs__link--active { border-color:var(--cx-green-ink); color:var(--cx-green-ink); font-weight:600; }
</style>
