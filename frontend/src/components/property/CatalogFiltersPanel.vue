<script setup lang="ts">
import { computed } from 'vue'
import type { CatalogFilters } from '@/types/property'
import type { Facets } from '@/types/facets'
import AppButton from '@/components/ui/AppButton.vue'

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
  <form class="filters" @submit.prevent="emit('apply')">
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

    <div class="field">
      <label class="field__label" for="filter-type">Тип помещения</label>
      <select id="filter-type" v-model="filters.property_type" class="field__input">
        <option value="">Все типы</option>
        <option v-for="t in facets?.property_types ?? []" :key="t" :value="t">
          {{ t }}
        </option>
      </select>
    </div>

    <fieldset class="field field--range">
      <legend class="field__label">Площадь, м²</legend>
      <div class="field__range-inputs">
        <input
          v-model.number="filters.area_min"
          type="number"
          class="field__input"
          :min="areaMinBound"
          :max="areaMaxBound"
          placeholder="от"
        />
        <span aria-hidden="true">—</span>
        <input
          v-model.number="filters.area_max"
          type="number"
          class="field__input"
          :min="areaMinBound"
          :max="areaMaxBound"
          placeholder="до"
        />
      </div>
      <input
        v-model.number="filters.area_min"
        type="range"
        class="field__slider"
        :min="areaMinBound"
        :max="areaMaxBound"
        step="10"
      />
      <input
        v-model.number="filters.area_max"
        type="range"
        class="field__slider"
        :min="areaMinBound"
        :max="areaMaxBound"
        step="10"
      />
    </fieldset>

    <fieldset class="field field--range">
      <legend class="field__label">Аренда, ₽/мес.</legend>
      <div class="field__range-inputs">
        <input
          v-model.number="filters.rent_min"
          type="number"
          class="field__input"
          :min="rentMinBound"
          :max="rentMaxBound"
          placeholder="от"
        />
        <span aria-hidden="true">—</span>
        <input
          v-model.number="filters.rent_max"
          type="number"
          class="field__input"
          :min="rentMinBound"
          :max="rentMaxBound"
          placeholder="до"
        />
      </div>
    </fieldset>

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
  border-radius: var(--radius-md);
  font: inherit;
  background: var(--color-bg);
  color: var(--color-ink);
}

.field__input:focus {
  border-color: var(--color-primary);
  outline: none;
  box-shadow: var(--focus-ring);
}

.field__range-inputs {
  display: grid;
  grid-template-columns: 1fr auto 1fr;
  gap: var(--space-2);
  align-items: center;
  margin-bottom: var(--space-2);
}

.field__slider {
  width: 100%;
  margin-top: var(--space-2);
  accent-color: var(--color-primary);
}
</style>
