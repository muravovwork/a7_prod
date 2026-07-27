<script setup lang="ts">
import { computed } from 'vue'
import AppButton from '@/components/ui/AppButton.vue'
import RangeFilterField from '@/components/ui/RangeFilterField.vue'
import type { CatalogFilters } from '@/types/property'
import type { Facets } from '@/types/facets'

const filters = defineModel<CatalogFilters>({ required: true })

const props = defineProps<{
  facets: Facets | null
}>()

const emit = defineEmits<{ apply: [] }>()

const areaMinBound = computed(() => props.facets?.area.min ?? 0)
const areaMaxBound = computed(() => props.facets?.area.max ?? 10000)
const rentMinBound = computed(() => props.facets?.rent.min ?? 0)
const rentMaxBound = computed(() => props.facets?.rent.max ?? 10000000)

const invalidAreaRange = computed(
  () =>
    filters.value.area_min != null &&
    filters.value.area_max != null &&
    filters.value.area_min > filters.value.area_max,
)

const invalidRentRange = computed(
  () =>
    filters.value.rent_min != null &&
    filters.value.rent_max != null &&
    filters.value.rent_min > filters.value.rent_max,
)

const invalidRange = computed(() => invalidAreaRange.value || invalidRentRange.value)

function apply() {
  if (!invalidRange.value) {
    emit('apply')
  }
}
</script>

<template>
  <form class="search-bar" novalidate @submit.prevent="apply">
    <div class="search-bar__row search-bar__row--main">
      <label class="search-field search-field--grow">
        <span class="search-field__label">Улица</span>
        <input
          v-model="filters.street"
          type="text"
          class="search-field__input"
          placeholder="Название улицы"
          autocomplete="street-address"
        />
      </label>
      <label class="search-field">
        <span class="search-field__label">Город</span>
        <select v-model="filters.city" class="search-field__input">
          <option value="">Все</option>
          <option v-for="c in facets?.cities ?? []" :key="c" :value="c">{{ c }}</option>
        </select>
      </label>
      <label class="search-field">
        <span class="search-field__label">Район</span>
        <select v-model="filters.district" class="search-field__input">
          <option value="">Все</option>
          <option v-for="d in facets?.districts ?? []" :key="d" :value="d">{{ d }}</option>
        </select>
      </label>
    </div>

    <div class="search-bar__row search-bar__row--ranges">
      <RangeFilterField
        v-model:min="filters.area_min"
        v-model:max="filters.area_max"
        label="Площадь, м²"
        :bound-min="areaMinBound"
        :bound-max="areaMaxBound"
        :step="10"
        :invalid="invalidAreaRange"
      />
      <RangeFilterField
        v-model:min="filters.rent_min"
        v-model:max="filters.rent_max"
        label="Цена, ₽/мес."
        :bound-min="rentMinBound"
        :bound-max="rentMaxBound"
        :step="1000"
        :invalid="invalidRentRange"
      />
      <p v-if="invalidRange" id="range-error" class="search-bar__error">
        Значение «от» не может быть больше значения «до».
      </p>
      <div class="search-bar__submit">
        <AppButton type="submit" block :disabled="invalidRange">Показать объекты</AppButton>
      </div>
    </div>
  </form>
</template>

<style scoped>
.search-bar {
  display: flex;
  flex-direction: column;
  gap: var(--space-4);
}

.search-bar__row {
  display: grid;
  gap: var(--space-3);
}

.search-bar__row--main {
  grid-template-columns: 1fr;
}

.search-bar__row--ranges {
  grid-template-columns: 1fr;
  align-items: end;
}

.search-field {
  display: flex;
  flex-direction: column;
  gap: var(--space-1);
  min-width: 0;
}

.search-field--grow {
  grid-column: 1 / -1;
}

.search-field__label {
  color: var(--color-ink-secondary);
  font-family: var(--font-mono);
  font-size: 0.6875rem;
  font-weight: 500;
  text-transform: uppercase;
  letter-spacing: 0.04em;
}

.search-field__input {
  width: 100%;
  min-height: 2.75rem;
  padding: var(--space-2) var(--space-3);
  border: 1px solid var(--color-border-strong);
  border-radius: 0;
  font: inherit;
  font-size: var(--text-sm);
  background: var(--color-bg);
  color: var(--color-ink);
}

.search-field__input:focus {
  outline: none;
  border-color: var(--color-ink);
  box-shadow: var(--focus-ring);
}

.search-bar__error {
  grid-column: 1 / -1;
  margin: 0;
  color: var(--color-error);
  font-size: var(--text-sm);
}

.search-bar__submit {
  grid-column: 1 / -1;
}

@media (min-width: 768px) {
  .search-bar__row--main {
    grid-template-columns: 1.6fr repeat(2, minmax(8rem, 1fr));
  }

  .search-field--grow {
    grid-column: auto;
  }

  .search-bar__row--ranges {
    grid-template-columns: 1fr 1fr minmax(11rem, 13rem);
  }

  .search-bar__submit {
    grid-column: auto;
    align-self: end;
  }
}
</style>
