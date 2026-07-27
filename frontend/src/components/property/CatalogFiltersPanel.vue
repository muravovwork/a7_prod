<script setup lang="ts">
import { computed } from 'vue'
import type { CatalogFilters } from '@/types/property'
import type { Facets } from '@/types/facets'
import AppButton from '@/components/ui/AppButton.vue'
import RangeFilterField from '@/components/ui/RangeFilterField.vue'

const filters = defineModel<CatalogFilters>({ required: true })

const props = defineProps<{
  facets: Facets | null
  showStreet?: boolean
}>()

const emit = defineEmits<{ apply: [] }>()

const areaMinBound = computed(() => props.facets?.area.min ?? 0)
const areaMaxBound = computed(() => props.facets?.area.max ?? 5000)
const rentMinBound = computed(() => props.facets?.rent.min ?? 0)
const rentMaxBound = computed(() => props.facets?.rent.max ?? 10000000)

const districtsForCity = computed(() => {
  if (!props.facets) return []
  return props.facets.districts
})
</script>

<template>
  <form class="filters" novalidate @submit.prevent="emit('apply')">
    <div v-if="showStreet" class="field">
      <label class="field__label" for="filter-street">Улица</label>
      <input
        id="filter-street"
        v-model="filters.street"
        type="text"
        class="field__input"
        placeholder="Название улицы"
        autocomplete="street-address"
      />
    </div>

    <div class="field">
      <label class="field__label" for="filter-city">Город</label>
      <select id="filter-city" v-model="filters.city" class="field__input">
        <option value="">Все города</option>
        <option v-for="city in facets?.cities ?? []" :key="city" :value="city">
          {{ city }}
        </option>
      </select>
    </div>

    <div class="field">
      <label class="field__label" for="filter-district">Район</label>
      <select id="filter-district" v-model="filters.district" class="field__input">
        <option value="">Все районы</option>
        <option v-for="d in districtsForCity" :key="d" :value="d">{{ d }}</option>
      </select>
    </div>

    <RangeFilterField
      v-model:min="filters.area_min"
      v-model:max="filters.area_max"
      label="Площадь, м²"
      :bound-min="areaMinBound"
      :bound-max="areaMaxBound"
      :step="10"
    />

    <RangeFilterField
      v-model:min="filters.rent_min"
      v-model:max="filters.rent_max"
      label="Цена, ₽/мес."
      :bound-min="rentMinBound"
      :bound-max="rentMaxBound"
      :step="1000"
    />

    <AppButton type="submit" block>Применить</AppButton>
  </form>
</template>

<style scoped>
.filters {
  display: flex;
  flex-direction: column;
  gap: var(--space-4);
}

.field {
  border: none;
  margin: 0;
  padding: 0;
}

.field__label {
  display: block;
  margin-bottom: var(--space-2);
  font-size: var(--text-sm);
  font-weight: 600;
  color: var(--color-ink);
}

.field__input {
  width: 100%;
  min-height: 2.75rem;
  padding: var(--space-2) var(--space-3);
  border: 1px solid var(--color-border-strong);
  border-radius: 0;
  font: inherit;
  background: var(--color-bg);
  color: var(--color-ink);
}

.field__input:focus {
  border-color: var(--color-ink);
  outline: none;
  box-shadow: var(--focus-ring);
}
</style>
