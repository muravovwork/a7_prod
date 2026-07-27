<script setup lang="ts">
import { onMounted, onUnmounted } from 'vue'

const open = defineModel<boolean>('open', { default: false })

withDefaults(
  defineProps<{
    title: string
    labelledBy?: string
    size?: 'md' | 'lg' | 'xl'
  }>(),
  { size: 'md' },
)

function onBackdrop(e: MouseEvent) {
  if (e.target === e.currentTarget) {
    open.value = false
  }
}

function onKeydown(e: KeyboardEvent) {
  if (e.key === 'Escape') {
    open.value = false
  }
}

onMounted(() => document.addEventListener('keydown', onKeydown))
onUnmounted(() => document.removeEventListener('keydown', onKeydown))
</script>

<template>
  <Teleport to="body">
    <Transition name="modal">
      <div
        v-if="open"
        class="modal-backdrop"
        role="presentation"
        @click="onBackdrop"
      >
        <div
          class="modal-panel"
          :class="`modal-panel--${size}`"
          role="dialog"
          aria-modal="true"
          :aria-labelledby="labelledBy ?? 'modal-title'"
        >
          <header class="modal-header">
            <h2 :id="labelledBy ?? 'modal-title'" class="modal-title">
              {{ title }}
            </h2>
            <button
              type="button"
              class="modal-close"
              aria-label="Закрыть"
              @click="open = false"
            >
              ×
            </button>
          </header>
          <div class="modal-body">
            <slot />
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<style scoped>
.modal-backdrop {
  position: fixed;
  inset: 0;
  z-index: var(--z-modal-backdrop);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: var(--space-4);
  background: oklch(0.15 0.02 250 / 0.45);
}

.modal-panel {
  position: relative;
  z-index: var(--z-modal);
  width: min(28rem, 100%);
  max-height: min(90dvh, 720px);
  overflow: auto;
  background: var(--color-bg);
  border-radius: var(--radius-lg);
  box-shadow: var(--shadow-md);
}

.modal-panel--lg {
  width: min(48rem, 100%);
  max-height: min(92dvh, 900px);
}

.modal-panel--xl {
  width: min(64rem, 100%);
  max-height: min(94dvh, 960px);
}

.modal-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: var(--space-4);
  padding: var(--space-5) var(--space-5) 0;
}

.modal-title {
  font-size: var(--text-xl);
}

.modal-close {
  flex-shrink: 0;
  width: 2rem;
  height: 2rem;
  border: none;
  border-radius: var(--radius-sm);
  background: var(--color-surface);
  color: var(--color-ink);
  font-size: 1.25rem;
  line-height: 1;
  cursor: pointer;
}

.modal-close:hover {
  background: var(--color-border);
}

.modal-body {
  padding: var(--space-5);
}

@media (max-width: 640px) {
  .modal-backdrop {
    align-items: flex-end;
    padding: 0;
  }

  .modal-panel {
    width: 100%;
    max-height: min(86dvh, 48rem);
    border-radius: var(--radius-lg) var(--radius-lg) 0 0;
  }
}
</style>
