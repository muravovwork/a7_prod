<script setup lang="ts">
import { computed, ref } from 'vue'
import { RouterLink } from 'vue-router'
import AppModal from '@/components/ui/AppModal.vue'
import type { PropertyDetail } from '@/types/property'
import { catalogFiltersToRouteQuery } from '@/utils/catalogQuery'
import { formatArea, formatMoney } from '@/utils/format'
import { mediaUrl } from '@/utils/media'

const props = defineProps<{
  property: PropertyDetail
}>()

const planOpen = ref(false)

const floorPlanUrl = computed(() => mediaUrl(props.property.floor_plan_path))
const presentationUrl = computed(() => mediaUrl(props.property.presentation_path))

const visible = computed(() => Boolean(floorPlanUrl.value) || Boolean(presentationUrl.value))

const cityCatalogTo = computed(() => ({
  path: '/catalog',
  query: catalogFiltersToRouteQuery({ city: props.property.city }),
}))

const districtCatalogTo = computed(() => ({
  path: '/catalog',
  query: catalogFiltersToRouteQuery({
    city: props.property.city,
    district: props.property.district,
  }),
}))

function openPresentation() {
  if (!presentationUrl.value) return
  window.open(presentationUrl.value, '_blank', 'noopener,noreferrer')
}
</script>

<template>
  <div v-if="visible" class="docs-actions">
    <button
      v-if="floorPlanUrl"
      type="button"
      class="docs-actions__btn docs-actions__btn--solid"
      @click="planOpen = true"
    >
      Планировка
    </button>

    <button
      v-if="presentationUrl"
      type="button"
      class="docs-actions__btn docs-actions__btn--outline"
      @click="openPresentation"
    >
      Презентация PDF
    </button>

    <AppModal v-model:open="planOpen" title="Планировка" size="xl" labelled-by="floor-plan-title">
      <p class="plan-address">
        <RouterLink class="plan-loc" :to="cityCatalogTo">{{ property.city }}</RouterLink>
        <template v-if="property.district">
          ,
          <RouterLink class="plan-loc" :to="districtCatalogTo">{{ property.district }}</RouterLink>
        </template>
        · {{ property.address_line }}
      </p>
      <div class="plan-figure">
        <img
          v-if="floorPlanUrl"
          :src="floorPlanUrl"
          :alt="`Планировка: ${property.title}`"
          class="plan-image"
        />
      </div>
      <dl class="plan-stats">
        <div>
          <dt>Площадь</dt>
          <dd>{{ formatArea(property.area_m2) }}</dd>
        </div>
        <div>
          <dt>МАП</dt>
          <dd>{{ formatMoney(property.rent_monthly) }}</dd>
        </div>
      </dl>
    </AppModal>
  </div>
</template>

<style scoped>
.docs-actions {
  display: flex;
  flex-wrap: wrap;
  gap: var(--space-3);
}

.docs-actions__btn {
  min-height: 2.75rem;
  padding: 0.65rem 1.25rem;
  border-radius: var(--radius-md);
  font-size: var(--text-sm);
  font-weight: 600;
  letter-spacing: 0.02em;
  text-transform: uppercase;
  cursor: pointer;
  transition: background 0.15s ease, color 0.15s ease, border-color 0.15s ease;
}

.docs-actions__btn--solid {
  border: 1px solid var(--color-primary);
  background: var(--color-primary);
  color: var(--color-on-primary);
}

.docs-actions__btn--solid:hover {
  filter: brightness(0.92);
}

.docs-actions__btn--outline {
  border: 1.5px solid var(--color-primary);
  background: transparent;
  color: var(--color-primary);
}

.docs-actions__btn--outline:hover {
  background: var(--color-primary);
  color: var(--color-on-primary);
}

.plan-address {
  margin: 0 0 var(--space-5);
  font-size: var(--text-lg);
  font-weight: 600;
}

.plan-loc {
  color: inherit;
  text-decoration: underline;
  text-underline-offset: 0.18em;
  text-decoration-thickness: 1px;
  text-decoration-color: transparent;
}

.plan-loc:hover {
  text-decoration-color: currentColor;
}

.plan-figure {
  display: flex;
  align-items: center;
  justify-content: center;
  min-height: 12rem;
  margin-bottom: var(--space-5);
  padding: var(--space-4);
  border: 1px solid var(--color-border);
  border-radius: var(--radius-md);
  background: var(--color-surface, #f7f7f5);
}

.plan-image {
  max-width: 100%;
  max-height: min(52dvh, 520px);
  object-fit: contain;
}

.plan-stats {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: var(--space-4);
  margin: 0;
  padding: var(--space-4);
  border: 1px solid var(--color-border);
  border-radius: var(--radius-md);
}

.plan-stats dt {
  margin-bottom: var(--space-1);
  font-family: var(--font-mono);
  font-size: 0.6875rem;
  letter-spacing: 0.04em;
  text-transform: uppercase;
  color: var(--color-muted);
}

.plan-stats dd {
  margin: 0;
  font-size: var(--text-base);
  font-weight: 600;
}
</style>
