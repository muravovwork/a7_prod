<script setup lang="ts">
import { RouterLink } from 'vue-router'
import AppButton from '@/components/ui/AppButton.vue'
import { usePageSeo } from '@/composables/usePageSeo'

usePageSeo({
  title: 'Страница не найдена',
  path: '/404',
})
</script>

<template>
  <div class="not-found container">
    <p class="not-found__code">404</p>
    <h1>Страница не найдена</h1>
    <p>Запрошенный адрес отсутствует или был перемещён.</p>
    <RouterLink to="/">
      <AppButton>На главную</AppButton>
    </RouterLink>
  </div>
</template>

<style scoped>
.not-found {
  padding-block: var(--space-16);
  text-align: center;
}

.not-found__code {
  font-size: clamp(3rem, 8vw, 5rem);
  font-weight: 700;
  color: var(--color-border-strong);
  margin: 0 0 var(--space-4);
  line-height: 1;
}

.not-found h1 {
  margin-bottom: var(--space-3);
}

.not-found p {
  margin: 0 auto var(--space-6);
  color: var(--color-muted);
}

.not-found a {
  text-decoration: none;
}
</style>
