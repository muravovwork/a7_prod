<script setup lang="ts">
import AppButton from './AppButton.vue'

defineProps<{
  message: string
}>()

const emit = defineEmits<{ retry: [] }>()
</script>

<template>
  <div class="error-state" role="alert">
    <p class="error-state__message">{{ message }}</p>
    <AppButton variant="secondary" @click="emit('retry')">Повторить</AppButton>
  </div>
</template>

<style scoped>
.error-state {
  padding: var(--space-8);
  text-align: center;
  background: var(--color-error-bg);
  border-radius: var(--radius-lg);
}

.error-state__message {
  margin: 0 auto var(--space-4);
  color: var(--color-error);
  max-width: 42ch;
}
</style>
