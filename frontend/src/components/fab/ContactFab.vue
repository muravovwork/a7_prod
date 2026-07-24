<script setup lang="ts">
import { computed, ref } from 'vue'
import AppModal from '@/components/ui/AppModal.vue'
import LeadForm from '@/components/forms/LeadForm.vue'
import type { ContactWidget } from '@/types/main-page'
import { mediaUrl } from '@/utils/media'

const props = defineProps<{
  widget: ContactWidget | null
}>()

const open = ref(false)

const visible = computed(
  () => Boolean(props.widget?.photo_path && props.widget?.name),
)

const photo = computed(() => mediaUrl(props.widget?.photo_path ?? null))
</script>

<template>
  <template v-if="visible && widget">
    <button
      type="button"
      class="fab"
      aria-label="Связаться с консультантом"
      @click="open = true"
    >
      <img v-if="photo" :src="photo" :alt="widget.name" width="56" height="56" />
    </button>

    <AppModal v-model:open="open" :title="widget.name">
      <p v-if="widget.subtitle" class="fab-modal__subtitle">{{ widget.subtitle }}</p>
      <LeadForm source="fab" compact />
    </AppModal>
  </template>
</template>

<style scoped>
.fab {
  position: fixed;
  right: var(--space-4);
  bottom: var(--space-4);
  z-index: var(--z-fab);
  width: 3.5rem;
  height: 3.5rem;
  padding: 0;
  border: 1px solid var(--color-on-primary);
  border-radius: 0;
  overflow: hidden;
  cursor: pointer;
  box-shadow: var(--shadow-md);
  transition: transform var(--duration-normal) var(--ease-spring);
}

.fab img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

@media (hover: hover) and (pointer: fine) {
  .fab:hover {
    transform: scale(1.05);
  }
}

.fab:active {
  transform: scale(0.97);
}

.fab-modal__subtitle {
  margin: 0 0 var(--space-4);
  color: var(--color-muted);
  font-size: var(--text-sm);
}

@media (prefers-reduced-motion: reduce) {
  .fab {
    transition: none;
  }
}
</style>
