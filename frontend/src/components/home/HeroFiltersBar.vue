<script setup lang="ts">
import { computed } from 'vue'
import AppButton from '@/components/ui/AppButton.vue'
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

function apply() {
  if (!invalidAreaRange.value) {
    emit('apply')
  }
}
</script>

<template>
  <form class="search-bar" @submit.prevent="apply">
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
      <label class="search-field">
        <span class="search-field__label">Тип</span>
        <select v-model="filters.property_type" class="search-field__input">
          <option value="">Все</option>
          <option v-for="t in facets?.property_types ?? []" :key="t" :value="t">{{ t }}</option>
        </select>
      </label>
    </div>

    <div class="search-bar__row search-bar__row--bottom">
      <label class="search-field">
        <span class="search-field__label">Площадь от, м²</span>
        <input
          v-model.number="filters.area_min"
          type="number"
          class="search-field__input"
          :min="areaMinBound"
          :max="areaMaxBound"
          placeholder="от"
          :aria-invalid="invalidAreaRange || undefined"
          aria-describedby="area-range-error"
        />
      </label>
      <label class="search-field">
        <span class="search-field__label">до, м²</span>
        <input
          v-model.number="filters.area_max"
          type="number"
          class="search-field__input"
          :min="areaMinBound"
          :max="areaMaxBound"
          placeholder="до"
          :aria-invalid="invalidAreaRange || undefined"
          aria-describedby="area-range-error"
        />
      </label>
      <label class="search-field">
        <span class="search-field__label">Аренда от, ₽/мес.</span>
        <input
          v-model.number="filters.rent_min"
          type="number"
          class="search-field__input"
          :min="rentMinBound"
          :max="rentMaxBound"
          placeholder="от"
        />
      </label>
      <label class="search-field">
        <span class="search-field__label">до, ₽/мес.</span>
        <input
          v-model.number="filters.rent_max"
          type="number"
          class="search-field__input"
          :min="rentMinBound"
          :max="rentMaxBound"
          placeholder="до"
        />
      </label>
      <p v-if="invalidAreaRange" id="area-range-error" class="search-bar__error">
        Значение «от» не может быть больше значения «до».
      </p>
      <div class="search-bar__submit">
        <AppButton type="submit" block :disabled="invalidAreaRange">Показать объекты</AppButton>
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

.search-bar__row--bottom {
  grid-template-columns: 1fr 1fr;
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

.search-field__input[aria-invalid='true'] {
  border-color: var(--color-error);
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
    grid-template-columns: 1.4fr repeat(3, minmax(7rem, 1fr));
  }

  .search-field--grow {
    grid-column: auto;
  }

  .search-bar__row--bottom {
    grid-template-columns: repeat(4, minmax(6rem, 8rem)) minmax(11rem, 13rem);
  }

  .search-bar__submit {
    grid-column: auto;
  }
}
</style>
