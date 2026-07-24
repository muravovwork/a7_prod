<script setup lang="ts">
withDefaults(
  defineProps<{
    width?: string
    height?: string
    rounded?: 'sm' | 'md' | 'lg'
  }>(),
  {
    width: '100%',
    height: '1rem',
    rounded: 'md',
  },
)
</script>

<template>
  <div
    class="skeleton"
    :class="`skeleton--${rounded}`"
    :style="{ width, height }"
    aria-hidden="true"
  />
</template>

<style scoped>
.skeleton {
  background: linear-gradient(
    90deg,
    var(--color-surface) 0%,
    oklch(0.94 0.006 250) 50%,
    var(--color-surface) 100%
  );
  background-size: 200% 100%;
  animation: shimmer 1.2s ease-in-out infinite;
}

.skeleton--sm {
  border-radius: var(--radius-sm);
}
.skeleton--md {
  border-radius: var(--radius-md);
}
.skeleton--lg {
  border-radius: var(--radius-lg);
}

@keyframes shimmer {
  0% {
    background-position: 100% 0;
  }
  100% {
    background-position: -100% 0;
  }
}

@media (prefers-reduced-motion: reduce) {
  .skeleton {
    animation: none;
    background: var(--color-surface);
  }
}
</style>
