<script setup lang="ts">
import { computed } from 'vue'

const props = defineProps<{
  page: number
  totalPages: number
}>()

const emit = defineEmits<{ 'update:page': [number] }>()

const pages = computed(() => {
  const total = Math.max(1, props.totalPages)
  const current = Math.min(Math.max(1, props.page), total)
  const items: (number | 'gap')[] = []
  const add = (n: number) => {
    if (!items.includes(n)) items.push(n)
  }
  add(1)
  if (current > 3) items.push('gap')
  for (let i = current - 1; i <= current + 1; i++) {
    if (i > 1 && i < total) add(i)
  }
  if (current < total - 2) items.push('gap')
  if (total > 1) add(total)
  return items
})

function goTo(page: number) {
  const next = Math.min(Math.max(1, page), props.totalPages)
  if (next !== props.page) emit('update:page', next)
}
</script>

<template>
  <nav v-if="totalPages > 1" class="pagination" aria-label="Пагинация">
    <button
      type="button"
      class="pagination__btn"
      :disabled="page <= 1"
      @click="goTo(page - 1)"
    >
      Назад
    </button>
    <template v-for="(item, idx) in pages" :key="`${item}-${idx}`">
      <span v-if="item === 'gap'" class="pagination__gap">…</span>
      <button
        v-else
        type="button"
        class="pagination__btn"
        :class="{ 'pagination__btn--active': item === page }"
        :aria-current="item === page ? 'page' : undefined"
        @click="goTo(item)"
      >
        {{ item }}
      </button>
    </template>
    <button
      type="button"
      class="pagination__btn"
      :disabled="page >= totalPages"
      @click="goTo(page + 1)"
    >
      Вперёд
    </button>
  </nav>
</template>

<style scoped>
.pagination {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: center;
  gap: var(--space-2);
}

.pagination__btn {
  min-width: 2.5rem;
  height: 2.5rem;
  padding: 0 var(--space-3);
  border: 1px solid var(--color-border);
  border-radius: var(--radius-sm);
  background: var(--color-bg);
  font: inherit;
  font-size: var(--text-sm);
  cursor: pointer;
}

.pagination__btn:hover:not(:disabled) {
  border-color: var(--color-primary);
  color: var(--color-primary);
}

.pagination__btn--active {
  background: var(--color-primary);
  border-color: var(--color-primary);
  color: var(--color-on-primary);
}

.pagination__btn:disabled {
  opacity: 0.45;
  cursor: not-allowed;
}

.pagination__gap {
  padding: 0 var(--space-1);
  color: var(--color-muted);
}
</style>
