<script setup lang="ts">
defineProps<{
  title: string
  message?: string
}>()
</script>

<template>
  <div class="empty">
    <h3 class="empty__title">{{ title }}</h3>
    <p v-if="message" class="empty__message">{{ message }}</p>
    <slot />
  </div>
</template>

<style scoped>
.empty {
  padding: var(--space-10) var(--space-4);
  text-align: center;
  background: var(--color-surface);
  border-radius: var(--radius-lg);
  border: 1px dashed var(--color-border-strong);
}

.empty__title {
  font-size: var(--text-lg);
  margin-bottom: var(--space-2);
}

.empty__message {
  margin: 0 auto var(--space-4);
  color: var(--color-muted);
  max-width: 40ch;
}
</style>
