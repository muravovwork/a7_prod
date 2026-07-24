<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import { fetchFacets, fetchProperties } from '@/api'
import AppSkeleton from '@/components/ui/AppSkeleton.vue'
import AppPagination from '@/components/ui/AppPagination.vue'
import EmptyState from '@/components/ui/EmptyState.vue'
import ErrorState from '@/components/ui/ErrorState.vue'
import AppModal from '@/components/ui/AppModal.vue'
import PropertyCard from '@/components/property/PropertyCard.vue'
import CatalogFiltersPanel from '@/components/property/CatalogFiltersPanel.vue'
import { usePageSeo } from '@/composables/usePageSeo'
import type { Facets } from '@/types/facets'
import type { CatalogFilters, PropertyListItem } from '@/types/property'
import {
  catalogFiltersToRouteQuery,
  filterByStreet,
  parseCatalogFilters,
} from '@/utils/catalogQuery'

const route = useRoute()
const router = useRouter()

const loading = ref(true)
const error = ref<string | null>(null)
const facets = ref<Facets | null>(null)
const items = ref<PropertyListItem[]>([])
const total = ref(0)
const totalPages = ref(1)
const mobileFiltersOpen = ref(false)

const filters = ref<CatalogFilters>(parseCatalogFilters(route.query))
const draftFilters = ref<CatalogFilters>({ ...filters.value })

usePageSeo({
  title: 'Каталог объектов',
  description: 'Актуальные предложения аренды коммерческой недвижимости с фильтрами по городу, району и площади.',
  path: '/catalog',
})

const sortOptions = [
  { value: 'published_at_desc', label: 'Сначала новые' },
  { value: 'area_asc', label: 'Площадь: по возрастанию' },
  { value: 'area_desc', label: 'Площадь: по убыванию' },
  { value: 'rent_asc', label: 'Аренда: по возрастанию' },
  { value: 'rent_desc', label: 'Аренда: по убыванию' },
] as const

const displayedItems = computed(() => filterByStreet(items.value, filters.value.street))

const resultLabel = computed(() => {
  const n = filters.value.street ? displayedItems.value.length : total.value
  return `Найдено: ${n}`
})

const activeFilters = computed(() =>
  [
    filters.value.city,
    filters.value.district,
    filters.value.property_type,
    filters.value.area_min ? `от ${filters.value.area_min} м²` : '',
    filters.value.area_max ? `до ${filters.value.area_max} м²` : '',
    filters.value.rent_min ? `от ${filters.value.rent_min} ₽/мес.` : '',
    filters.value.rent_max ? `до ${filters.value.rent_max} ₽/мес.` : '',
    filters.value.street,
  ].filter(Boolean),
)

async function loadFacets() {
  const res = await fetchFacets()
  facets.value = res.data
}

async function loadList() {
  loading.value = true
  error.value = null
  try {
    const apiFilters = { ...filters.value }
    const street = apiFilters.street
    delete apiFilters.street
    const res = await fetchProperties(apiFilters)
    const list = res.data ?? []
    items.value = list
    total.value = res.meta?.total ?? list.length
    const perPage = res.meta?.per_page ?? 12
    totalPages.value = res.meta?.total_pages ?? Math.max(1, Math.ceil(total.value / perPage))
    if (street && (displayedItems.value?.length ?? 0) === 0 && list.length > 0) {
      /* street filter is client-side on current page */
    }
  } catch (e) {
    error.value = e instanceof Error ? e.message : 'Не удалось загрузить каталог'
  } finally {
    loading.value = false
  }
}

function applyFilters() {
  filters.value = { ...draftFilters.value, page: 1 }
  mobileFiltersOpen.value = false
  router.push({ path: '/catalog', query: catalogFiltersToRouteQuery(filters.value) })
}

function onSortChange(event: Event) {
  const value = (event.target as HTMLSelectElement).value
  filters.value = { ...filters.value, sort: value as CatalogFilters['sort'], page: 1 }
  router.push({ path: '/catalog', query: catalogFiltersToRouteQuery(filters.value) })
}

function onPageChange(page: number) {
  filters.value = { ...filters.value, page }
  router.push({ path: '/catalog', query: catalogFiltersToRouteQuery(filters.value) })
  window.scrollTo({ top: 0, behavior: 'smooth' })
}

function resetFilters() {
  mobileFiltersOpen.value = false
  router.push({ path: '/catalog' })
}

watch(
  () => route.query,
  async (query) => {
    filters.value = parseCatalogFilters(query)
    draftFilters.value = { ...filters.value }
    await loadList()
  },
  { immediate: true },
)

watch(
  () => route.fullPath,
  () => {
    if (!facets.value) {
      loadFacets().catch(() => undefined)
    }
  },
  { immediate: true },
)
</script>

<template>
  <div class="catalog">
    <div class="container page-intro">
      <p class="catalog__kicker">Подбор помещений</p>
      <h1>Каталог</h1>
      <p class="catalog__lead">Коммерческая недвижимость в аренду, {{ resultLabel.toLowerCase() }}</p>
    </div>

    <div class="container catalog__layout">
      <aside class="catalog__sidebar">
        <button
          type="button"
          class="catalog__filters-toggle"
          :aria-expanded="mobileFiltersOpen"
          aria-controls="catalog-filters"
          @click="mobileFiltersOpen = !mobileFiltersOpen"
        >
          Фильтры
        </button>
        <div id="catalog-filters" class="catalog__filters card">
          <CatalogFiltersPanel
            v-model="draftFilters"
            :facets="facets"
            show-street
            @apply="applyFilters"
          />
        </div>
      </aside>

      <div class="catalog__main">
        <div class="catalog__toolbar">
          <div>
            <p class="catalog__count">{{ resultLabel }}</p>
            <div v-if="activeFilters.length" class="catalog__chips" aria-label="Применённые фильтры">
              <span v-for="filter in activeFilters" :key="filter" class="catalog__chip">{{ filter }}</span>
              <button type="button" class="catalog__reset" @click="resetFilters">Сбросить</button>
            </div>
          </div>
          <label class="catalog__sort">
            <span class="sr-only">Сортировка</span>
            <select :value="filters.sort" @change="onSortChange">
              <option v-for="opt in sortOptions" :key="opt.value" :value="opt.value">
                {{ opt.label }}
              </option>
            </select>
          </label>
        </div>

        <p v-if="filters.street" class="catalog__hint">
          Фильтр по улице применяется к объектам на текущей странице выдачи.
        </p>

        <ErrorState v-if="error" :message="error" @retry="loadList" />

        <div v-else-if="loading" class="cards-grid">
          <AppSkeleton v-for="n in 6" :key="n" height="18rem" rounded="lg" />
        </div>

        <EmptyState
          v-else-if="!(displayedItems?.length)"
          title="Объекты не найдены"
          message="Измените параметры фильтра или посмотрите весь каталог."
        >
          <RouterLink to="/catalog">Сбросить фильтры</RouterLink>
        </EmptyState>

        <div v-else class="cards-grid">
          <PropertyCard v-for="item in displayedItems" :key="item.id" :property="item" />
        </div>

        <AppPagination
          v-if="!loading && !error && totalPages > 1 && !filters.street"
          :page="filters.page ?? 1"
          :total-pages="totalPages"
          @update:page="onPageChange"
        />
      </div>
    </div>

    <AppModal v-model:open="mobileFiltersOpen" title="Фильтры каталога">
      <CatalogFiltersPanel
        v-model="draftFilters"
        :facets="facets"
        show-street
        @apply="applyFilters"
      />
    </AppModal>
  </div>
</template>

<style scoped>
.catalog {
  padding-bottom: var(--space-16);
}

.page-intro {
  position: relative;
  width: min(100%, 100rem);
  min-height: 16rem;
  padding-top: var(--space-16);
  padding-bottom: var(--space-12);
  background: var(--color-ink);
  color: var(--color-on-primary);
}

.page-intro::before {
  content: '';
  position: absolute;
  top: 0;
  right: 0;
  width: min(44%, 34rem);
  height: 100%;
  background: url('/images/editorial/office-hero.webp') center / cover;
  opacity: 0.42;
}

.page-intro h1,
.page-intro p {
  position: relative;
  z-index: 1;
}

.page-intro h1 {
  color: inherit;
  font-size: var(--text-display);
  letter-spacing: -0.055em;
  line-height: 0.96;
}

.catalog__kicker {
  margin-bottom: var(--space-4);
  color: oklch(0.78 0.02 250);
  font-family: var(--font-mono);
  font-size: var(--text-xs);
  letter-spacing: 0.06em;
  text-transform: uppercase;
}

.catalog__lead {
  color: oklch(0.84 0.012 250);
  margin: 0;
}

.catalog__layout {
  display: grid;
  gap: var(--space-6);
  margin-top: var(--space-6);
}

.catalog__filters-toggle {
  display: inline-flex;
  margin-bottom: var(--space-3);
  padding: var(--space-2) var(--space-4);
  border: 1px solid var(--color-border-strong);
  border-radius: 0;
  background: var(--color-ink);
  color: var(--color-on-primary);
  font: inherit;
  cursor: pointer;
}

.catalog__filters {
  display: none;
  padding: var(--space-5);
}

.catalog__toolbar {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: var(--space-4);
  margin-bottom: var(--space-8);
  padding-bottom: var(--space-4);
  border-bottom: 1px solid var(--color-border);
}

.catalog__count {
  margin: 0;
  font-family: var(--font-mono);
  font-size: var(--text-sm);
  font-weight: 500;
}

.catalog__chips {
  display: flex;
  flex-wrap: wrap;
  gap: var(--space-2);
  margin-top: var(--space-2);
}

.catalog__chip {
  padding: 0.3rem var(--space-3);
  border-radius: var(--radius-pill);
  background: var(--color-accent-muted);
  color: var(--color-ink-secondary);
  font-size: var(--text-xs);
}

.catalog__reset {
  min-height: 2rem;
  padding: 0 var(--space-2);
  border: 0;
  background: transparent;
  color: var(--color-primary);
  font-size: var(--text-sm);
  font-weight: 600;
  cursor: pointer;
}

.catalog__sort select {
  min-height: 2.5rem;
  padding: var(--space-2) var(--space-3);
  border: 1px solid var(--color-border-strong);
  border-radius: 0;
  font: inherit;
  background: var(--color-bg);
}

.catalog__hint {
  margin: 0 0 var(--space-4);
  font-size: var(--text-sm);
  color: var(--color-muted);
}

.cards-grid {
  display: grid;
  gap: var(--space-5);
  grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
}

@media (min-width: 900px) {
  .catalog__layout {
    grid-template-columns: 18rem 1fr;
    align-items: start;
  }

  .catalog__filters-toggle {
    display: none;
  }

  .catalog__filters {
    display: block;
    position: sticky;
    top: calc(var(--header-h) + var(--space-4));
  }
}
</style>
