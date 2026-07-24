<script setup lang="ts">
defineProps<{
  variant?: 'error' | 'success' | 'info'
}>()
</script>

<template>
  <div class="alert" :class="`alert--${variant ?? 'info'}`" role="alert">
    <slot />
  </div>
</template>

<style scoped>
.alert {
  padding: var(--space-3) var(--space-4);
  border-radius: var(--radius-md);
  font-size: var(--text-sm);
  line-height: var(--leading-normal);
}

.alert--error {
  background: var(--color-error-bg);
  color: var(--color-error);
}

.alert--success {
  background: var(--color-success-bg);
  color: var(--color-success);
}

.alert--info {
  background: var(--color-accent-muted);
  color: var(--color-ink);
}
</style>
