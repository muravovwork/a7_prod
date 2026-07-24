<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { fetchProperty } from '@/api'
import AppSkeleton from '@/components/ui/AppSkeleton.vue'
import ErrorState from '@/components/ui/ErrorState.vue'
import LeadForm from '@/components/forms/LeadForm.vue'
import PropertyCard from '@/components/property/PropertyCard.vue'
import PropertyGallery from '@/components/property/PropertyGallery.vue'
import YandexMap from '@/components/maps/YandexMap.vue'
import { usePageSeo } from '@/composables/usePageSeo'
import type { PropertyDetail } from '@/types/property'
import { formatArea, formatRent } from '@/utils/format'

const route = useRoute()
const loading = ref(true)
const error = ref<string | null>(null)
const property = ref<PropertyDetail | null>(null)

const slug = computed(() => String(route.params.slug))

const characteristics = computed(() => {
  const raw = property.value?.characteristics
  if (!raw) return []
  if (Array.isArray(raw)) {
    return raw.map((line, i) => ({ key: String(i), value: line }))
  }
  return Object.entries(raw).map(([key, value]) => ({ key, value }))
})

const hasMap = computed(
  () =>
    property.value?.latitude != null &&
    property.value?.longitude != null,
)

usePageSeo({
  title: computed(() => property.value?.meta_title ?? property.value?.title ?? 'Объект'),
  description: computed(
    () => property.value?.meta_description ?? property.value?.address_line ?? undefined,
  ),
  path: computed(() => `/property/${slug.value}`),
})

async function load() {
  loading.value = true
  error.value = null
  property.value = null
  try {
    const res = await fetchProperty(slug.value)
    property.value = res.data
  } catch (e) {
    error.value = e instanceof Error ? e.message : 'Объект не найден'
  } finally {
    loading.value = false
  }
}

onMounted(load)
watch(slug, load)
</script>

<template>
  <div class="property-page">
    <div class="container">
      <template v-if="loading">
        <AppSkeleton height="20rem" rounded="lg" />
        <AppSkeleton height="2rem" width="60%" class="mt" />
      </template>

      <ErrorState v-else-if="error" :message="error" @retry="load" />

      <template v-else-if="property">
        <PropertyGallery :images="property.images" :title="property.title" />

        <header class="property-head">
          <p class="property-head__type">{{ property.property_type }}</p>
          <h1>{{ property.title }}</h1>
          <p class="property-head__address">{{ property.address_line }}</p>
          <dl class="property-head__stats">
            <div>
              <dt>Площадь</dt>
              <dd>{{ formatArea(property.area_m2) }}</dd>
            </div>
            <div>
              <dt>Аренда</dt>
              <dd>{{ formatRent(property.rent_monthly) }}</dd>
            </div>
            <div v-if="property.rent_terms">
              <dt>Условия</dt>
              <dd>{{ property.rent_terms }}</dd>
            </div>
          </dl>
        </header>

        <div class="property-layout">
          <div class="property-main">
            <section v-if="property.description" class="block">
              <h2>Описание</h2>
              <div class="prose" v-html="property.description" />
            </section>

            <section v-if="characteristics.length" class="block">
              <h2>Характеристики</h2>
              <dl class="specs">
                <div v-for="item in characteristics" :key="item.key">
                  <dt>{{ item.key }}</dt>
                  <dd>{{ item.value }}</dd>
                </div>
              </dl>
            </section>

            <section v-if="hasMap" class="block">
              <h2>На карте</h2>
              <YandexMap
                :latitude="property.latitude!"
                :longitude="property.longitude!"
                :title="property.title"
              />
            </section>

            <section v-if="property.similar?.length" class="block">
              <h2>Похожие объекты</h2>
              <div class="cards-grid">
                <PropertyCard
                  v-for="item in property.similar"
                  :key="item.id"
                  :property="item"
                />
              </div>
            </section>
          </div>

          <aside id="property-request" class="property-aside card">
            <h2>Интерес к объекту</h2>
            <LeadForm source="property" :property-id="property.id" />
          </aside>
        </div>
        <a href="#property-request" class="property-mobile-cta">Оставить заявку</a>
      </template>
    </div>
  </div>
</template>

<style scoped>
.property-page {
  padding-block: 0 var(--space-16);
}

.property-head {
  margin-top: var(--space-10);
  padding-bottom: var(--space-8);
  border-bottom: 1px solid var(--color-border);
}

.property-head__type {
  font-family: var(--font-mono);
  font-size: var(--text-xs);
  font-weight: 500;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  color: var(--color-primary);
  margin-bottom: var(--space-2);
}

.property-head h1 {
  max-width: 14ch;
  font-size: var(--text-display);
  letter-spacing: -0.055em;
  line-height: 0.96;
  margin-bottom: var(--space-3);
}

.property-head__address {
  color: var(--color-muted);
  margin-bottom: var(--space-5);
}

.property-head__stats {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: var(--space-4);
  margin: 0;
}

.property-head__stats dt {
  font-family: var(--font-mono);
  font-size: 0.6875rem;
  color: var(--color-muted);
  margin-bottom: var(--space-1);
}

.property-head__stats dd {
  margin: 0;
  font-size: var(--text-lg);
  font-weight: 600;
}

.property-layout {
  display: grid;
  gap: var(--space-8);
  margin-top: var(--space-8);
}

.block {
  margin-bottom: var(--space-10);
}

.block h2 {
  font-size: var(--text-xl);
  margin-bottom: var(--space-4);
}

.specs {
  display: grid;
  gap: 0;
  margin: 0;
}

.specs > div {
  display: grid;
  grid-template-columns: 1fr 1.2fr;
  gap: var(--space-4);
  padding-block: var(--space-3);
  border-bottom: 1px solid var(--color-border);
}

.specs dt {
  color: var(--color-muted);
  font-size: var(--text-sm);
}

.specs dd {
  margin: 0;
  font-weight: 500;
}

.property-aside {
  padding: var(--space-6) 0 0;
  border-radius: 0;
  border-inline: 0;
  border-bottom: 0;
  height: fit-content;
}

.property-aside h2 {
  font-size: var(--text-lg);
  margin-bottom: var(--space-4);
}

.property-mobile-cta {
  position: fixed;
  right: var(--space-4);
  bottom: var(--space-4);
  left: var(--space-4);
  z-index: var(--z-fab);
  display: block;
  min-height: 3rem;
  padding: 0.8rem var(--space-4);
  border-radius: var(--radius-md);
  background: var(--color-primary);
  box-shadow: var(--shadow-md);
  color: var(--color-on-primary);
  font-weight: 600;
  text-align: center;
  text-decoration: none;
}

.cards-grid {
  display: grid;
  gap: var(--space-5);
  grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
}

@media (min-width: 960px) {
  .property-head__stats {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }

  .property-layout {
    grid-template-columns: 1fr 22rem;
    align-items: start;
  }

  .property-aside {
    position: sticky;
    top: calc(var(--header-h) + var(--space-4));
  }

  .property-mobile-cta {
    display: none;
  }
}
</style>
