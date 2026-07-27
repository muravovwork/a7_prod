<script setup lang="ts">
import { computed, inject, onMounted, ref } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import { fetchFacets, fetchMainPage, fetchNews } from '@/api'
import HeroFiltersBar from '@/components/home/HeroFiltersBar.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppSkeleton from '@/components/ui/AppSkeleton.vue'
import ErrorState from '@/components/ui/ErrorState.vue'
import LeadForm from '@/components/forms/LeadForm.vue'
import PropertyCard from '@/components/property/PropertyCard.vue'
import { usePageSeo } from '@/composables/usePageSeo'
import { useSiteContacts } from '@/composables/useSiteContacts'
import type { Facets } from '@/types/facets'
import type { MainPageData } from '@/types/main-page'
import type { NewsListItem } from '@/types/news'
import type { CatalogFilters } from '@/types/property'
import { catalogFiltersToRouteQuery } from '@/utils/catalogQuery'
import { formatDate } from '@/utils/format'
import { mediaUrl, placeholderImage } from '@/utils/media'

const router = useRouter()
const setContactWidget = inject<(w: MainPageData['contact_widget']) => void>('setContactWidget')
const { phone, email } = useSiteContacts()

const loading = ref(true)
const error = ref<string | null>(null)
const main = ref<MainPageData | null>(null)
const facets = ref<Facets | null>(null)
const latestNews = ref<NewsListItem[]>([])
const partnerTrack = computed(() => {
  const partners = main.value?.partners ?? []
  return [...partners, ...partners]
})

const heroFilters = ref<CatalogFilters>({
  street: '',
  city: '',
  district: '',
  area_min: undefined,
  area_max: undefined,
  rent_min: undefined,
  rent_max: undefined,
})

const contactSectionId = 'contact-cta'

usePageSeo({
  title: 'Аренда коммерческой недвижимости',
  description:
    'Каталог торговых площадей в аренду. Подбор по локации и площади, сопровождение сделки.',
  path: '/',
})

async function load() {
  loading.value = true
  error.value = null
  try {
    const [mainRes, facetsRes, newsRes] = await Promise.all([
      fetchMainPage(),
      fetchFacets(),
      fetchNews(1).catch(() => ({ data: [] as NewsListItem[] })),
    ])
    main.value = mainRes.data
    facets.value = facetsRes.data
    latestNews.value = newsRes.data.slice(0, 3)
    setContactWidget?.(mainRes.data.contact_widget)
    if (facetsRes.data.area.min != null) {
      heroFilters.value.area_min = facetsRes.data.area.min
    }
    if (facetsRes.data.area.max != null) {
      heroFilters.value.area_max = facetsRes.data.area.max
    }
    if (facetsRes.data.rent.min != null) {
      heroFilters.value.rent_min = facetsRes.data.rent.min
    }
    if (facetsRes.data.rent.max != null) {
      heroFilters.value.rent_max = facetsRes.data.rent.max
    }
  } catch (e) {
    error.value = e instanceof Error ? e.message : 'Не удалось загрузить главную'
    setContactWidget?.(null)
  } finally {
    loading.value = false
  }
}

function applyHeroFilters() {
  router.push({
    path: '/catalog',
    query: catalogFiltersToRouteQuery({ ...heroFilters.value, page: 1 }),
  })
}

function scrollToContact() {
  document.getElementById(contactSectionId)?.scrollIntoView({ behavior: 'smooth' })
}

onMounted(load)
</script>

<template>
  <div class="landing">
    <section class="landing-hero">
      <div class="container--wide landing-hero__inner">
        <div class="landing-hero__copy">
          <p class="landing-hero__kicker">Аренда коммерческой недвижимости</p>

          <template v-if="loading">
            <AppSkeleton height="3rem" width="90%" />
            <AppSkeleton height="1.25rem" width="75%" class="landing-hero__sk" />
          </template>
          <template v-else-if="main">
            <h1 class="landing-hero__title">{{ main.hero.title }}</h1>
            <p class="landing-hero__lead">{{ main.hero.subtitle }}</p>
          </template>
          <ErrorState v-else-if="error" :message="error" @retry="load" />

          <div v-if="!error" class="landing-hero__actions">
            <AppButton type="button" @click="router.push('/catalog')">Смотреть каталог</AppButton>
            <AppButton variant="secondary" type="button" @click="scrollToContact">
              Обратная связь
            </AppButton>
          </div>

        </div>

        <div class="landing-hero__visual">
          <img
            src="/images/editorial/office-hero.webp"
            alt="Современное коммерческое помещение с панорамными окнами"
            width="1024"
            height="768"
            fetchpriority="high"
            decoding="async"
          />
        </div>

        <div class="landing-search-wrap">
          <div class="landing-search">
            <p class="landing-search__title">Подберите площадь под задачу</p>
            <HeroFiltersBar
              v-model="heroFilters"
              :facets="facets"
              @apply="applyHeroFilters"
            />
          </div>
        </div>
      </div>
    </section>

    <!-- Featured catalog -->
    <section class="landing-section">
      <div class="container">
        <div class="landing-section__head">
          <div>
            <h2 class="landing-section__title">Актуальные предложения</h2>
            <p class="landing-section__desc">
              Объекты в аренду с проверенными характеристиками и актуальными условиями.
            </p>
          </div>
          <RouterLink to="/catalog" class="landing-section__link">Весь каталог</RouterLink>
        </div>

        <div v-if="loading" class="cards-grid">
          <AppSkeleton v-for="n in 3" :key="n" height="18rem" rounded="lg" />
        </div>
        <div v-else-if="main?.featured_properties?.length" class="cards-grid cards-grid--featured">
          <PropertyCard
            v-for="item in main.featured_properties"
            :key="item.id"
            :property="item"
          />
        </div>
        <p v-else class="landing-empty">Скоро появятся новые объекты. Оставьте заявку на подбор.</p>
      </div>
    </section>

    <!-- Advantages -->
    <section v-if="main?.advantages?.length" class="landing-section landing-section--dark">
      <div class="container">
        <h2 class="landing-section__title landing-section__title--light">
          Преимущества работы с A7
        </h2>
        <ul class="advantages-grid">
          <li
            v-for="(item, idx) in main.advantages"
            :key="idx"
            class="advantages-grid__item"
          >
            <div class="advantages-grid__top">
              <span class="advantages-grid__icon" aria-hidden="true">
                <svg v-if="idx === 0" viewBox="0 0 24 24" fill="none">
                  <path d="M12 3 19 6v5c0 4.4-3 8.4-7 10-4-1.6-7-5.6-7-10V6l7-3Z" />
                  <path d="m9 12 2 2 4-4" />
                </svg>
                <svg v-else-if="idx === 1" viewBox="0 0 24 24" fill="none">
                  <path d="M4 12h4l2 2 4-4 2 2h4" />
                  <path d="M4 8h4l2 2 4-4 2 2h4" />
                  <path d="M6 16h12" />
                </svg>
                <svg v-else viewBox="0 0 24 24" fill="none">
                  <circle cx="12" cy="12" r="7" />
                  <circle cx="12" cy="12" r="2" />
                  <path d="M12 2v3M22 12h-3M12 22v-3M2 12h3" />
                </svg>
              </span>
              <span class="advantages-grid__index">{{ String(idx + 1).padStart(2, '0') }}</span>
            </div>
            <h3>{{ item.title ?? 'Преимущество' }}</h3>
            <p>{{ item.text }}</p>
          </li>
        </ul>
      </div>
    </section>

    <!-- News -->
    <section v-if="latestNews.length" class="landing-section landing-section--muted">
      <div class="container">
        <div class="landing-section__head">
          <h2 class="landing-section__title">Новости</h2>
          <RouterLink to="/news" class="landing-section__link">Все новости</RouterLink>
        </div>
        <ul class="news-teaser">
          <li v-for="item in latestNews" :key="item.id" class="news-teaser__item card-hover">
            <RouterLink :to="`/news/${item.slug}`" class="news-teaser__link">
              <img
                :src="mediaUrl(item.cover_path) ?? placeholderImage()"
                :alt="item.title"
                width="120"
                height="80"
                loading="lazy"
                decoding="async"
              />
              <div class="news-teaser__body">
                <time v-if="item.published_at" :datetime="item.published_at">
                  {{ formatDate(item.published_at) }}
                </time>
                <h3>{{ item.title }}</h3>
                <p v-if="item.excerpt">{{ item.excerpt }}</p>
              </div>
            </RouterLink>
          </li>
        </ul>
      </div>
    </section>

    <!-- Partners -->
    <section v-if="main?.partners?.length" class="landing-section">
      <div class="container">
        <h2 class="landing-section__title">Наши партнёры</h2>
        <div class="partners-strip">
          <div class="partners-strip__track" role="list">
          <a
            v-for="(partner, index) in partnerTrack"
            :key="`${partner.id}-${index}`"
            role="listitem"
            class="partners-strip__item"
            :href="partner.url ?? undefined"
            :target="partner.url ? '_blank' : undefined"
            :rel="partner.url ? 'noopener noreferrer' : undefined"
            :aria-hidden="index >= main.partners.length || undefined"
            :tabindex="index >= main.partners.length ? -1 : undefined"
          >
            <img
              v-if="partner.logo_path"
              :src="mediaUrl(partner.logo_path) ?? undefined"
              :alt="partner.name"
              loading="lazy"
              decoding="async"
            />
            <span v-else>{{ partner.name }}</span>
          </a>
          </div>
        </div>
      </div>
    </section>

    <!-- CTA -->
    <section :id="contactSectionId" class="landing-section landing-cta">
      <div class="container landing-cta__grid">
        <div class="landing-cta__copy">
          <h2 class="landing-section__title landing-section__title--light">
            Подберём площадь под ваш бизнес
          </h2>
          <p>
            Опишите задачу: локация, метраж, формат точки. Менеджер свяжется с вами и предложит
            варианты из каталога.
          </p>
          <ul class="landing-cta__contacts">
            <li v-if="phone">
              <span>Телефон</span>
              <a :href="`tel:${phone.replace(/\s/g, '')}`">{{ phone }}</a>
            </li>
            <li v-if="email">
              <span>E-mail</span>
              <a :href="`mailto:${email}`">{{ email }}</a>
            </li>
          </ul>
          <RouterLink to="/about" class="landing-cta__about">О компании</RouterLink>
        </div>
        <div class="landing-cta__form">
          <h3 class="landing-cta__form-title">Оставить заявку</h3>
          <LeadForm source="home" />
        </div>
      </div>
    </section>
  </div>
</template>

<style scoped>
.landing { overflow: clip; }

.landing-hero {
  position: relative;
  display: flex;
  flex-direction: column;
  min-height: 100svh;
  overflow: hidden;
  background: var(--color-ink);
  color: var(--color-on-primary);
}

.landing-hero__inner {
  position: relative;
  display: grid;
  align-content: center;
  gap: var(--space-5);
  min-height: 100svh;
  padding-block: calc(var(--header-h) + var(--space-8)) var(--space-8);
}

.landing-hero__copy {
  position: relative;
  z-index: 1;
  width: min(74rem, calc(100% - 2rem));
  margin: 0 auto;
}

.landing-hero__kicker,
.landing-search__title {
  margin: 0 0 var(--space-3);
  color: oklch(0.82 0 0);
  font-family: var(--font-mono);
  font-size: 0.6875rem;
  font-weight: 500;
  letter-spacing: 0.05em;
  text-transform: uppercase;
}

.landing-hero__title {
  max-width: 11ch;
  margin: 0 0 var(--space-4);
  color: inherit;
  font-size: clamp(2.5rem, 4.8vw, 4.75rem);
  letter-spacing: -0.055em;
  line-height: 1;
}

.landing-hero__lead {
  max-width: 38ch;
  margin: 0 0 var(--space-5);
  color: oklch(0.9 0 0);
  font-size: var(--text-lg);
}

.landing-hero__actions {
  display: flex;
  flex-wrap: wrap;
  gap: var(--space-3);
}

.landing-hero__actions :deep(.btn--primary) {
  background: var(--color-on-primary);
  color: var(--color-ink);
}

.landing-hero__actions :deep(.btn--primary:hover:not(:disabled)) {
  background: var(--color-primary-hover);
  color: var(--color-on-primary);
}

.landing-hero__actions :deep(.btn--secondary) {
  border-color: oklch(1 0 0 / 0.62);
  color: var(--color-on-primary);
}

.landing-hero__visual {
  position: absolute;
  inset: 0;
  width: 100%;
  min-height: 0;
}

.landing-hero__visual::after {
  content: '';
  position: absolute;
  inset: 0;
  background:
    linear-gradient(90deg, oklch(0.12 0.01 250 / 0.94) 0%, oklch(0.12 0.01 250 / 0.72) 44%, oklch(0.12 0.01 250 / 0.18) 100%),
    linear-gradient(0deg, oklch(0.12 0.01 250 / 0.68), transparent 38%);
}

.landing-hero__visual img {
  width: 100%;
  height: 100%;
  min-height: 100%;
  object-fit: cover;
  object-position: center;
}

.landing-search-wrap {
  position: relative;
  z-index: 2;
  width: min(74rem, calc(100% - 2rem));
  margin: var(--space-2) auto 0;
}

.landing-search {
  padding: var(--space-4) var(--space-5);
  border: 1px solid var(--color-border-strong);
  background: var(--color-surface-raised);
  box-shadow: var(--shadow-md);
}

.landing-search__title { color: var(--color-ink-secondary); }

.landing-section {
  padding-block: var(--space-20);
}

.landing-section--muted { background: var(--color-surface); }
.landing-section--dark,
.landing-cta { background: var(--color-ink); color: var(--color-on-primary); }

.landing-section__head {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: var(--space-5);
  margin-bottom: var(--space-8);
}

.landing-section__head > div {
  min-width: 0;
}

.landing-section__title {
  margin: 0;
  font-size: var(--text-3xl);
  letter-spacing: -0.04em;
  overflow-wrap: anywhere;
}

.landing-section__title--light { color: inherit; }

.landing-section__desc {
  margin: var(--space-2) 0 0;
  color: var(--color-ink-secondary);
}

.landing-section__link,
.landing-cta__about {
  padding-bottom: 0.2rem;
  border-bottom: 1px solid currentColor;
  color: inherit;
  font-family: var(--font-mono);
  font-size: var(--text-xs);
  font-weight: 500;
  letter-spacing: 0.03em;
  text-decoration: none;
  text-transform: uppercase;
}

.cards-grid {
  display: grid;
  gap: var(--space-8) var(--space-5);
  grid-template-columns: 1fr;
}

.landing-empty {
  margin: 0;
  padding: var(--space-6) 0;
  border-top: 1px solid var(--color-border);
  color: var(--color-muted);
}

.advantages-grid {
  display: grid;
  gap: 0;
  margin: var(--space-8) 0 0;
  padding: 0;
  border-block: 1px solid oklch(1 0 0 / 0.18);
  list-style: none;
}

.advantages-grid__item {
  padding: var(--space-6) 0;
}

.advantages-grid__item:not(:last-child) { border-bottom: 1px solid oklch(1 0 0 / 0.18); }
.advantages-grid__top { display: flex; align-items: center; justify-content: space-between; }
.advantages-grid__icon { display: grid; width: 2.25rem; height: 2.25rem; place-items: center; border: 1px solid oklch(1 0 0 / 0.32); color: oklch(0.92 0 0); }
.advantages-grid__icon svg { width: 1.25rem; height: 1.25rem; stroke: currentColor; stroke-linecap: round; stroke-linejoin: round; stroke-width: 1.5; }
.advantages-grid__index { color: oklch(0.72 0 0); font-family: var(--font-mono); font-size: var(--text-xs); }
.advantages-grid__item h3 { margin: var(--space-4) 0 var(--space-2); color: inherit; font-size: var(--text-xl); }
.advantages-grid__item p { margin: 0; color: oklch(0.8 0 0); }

.news-teaser {
  display: grid;
  gap: var(--space-4);
  margin: 0;
  padding: 0;
  list-style: none;
}

.news-teaser__item { background: var(--color-surface-raised); overflow: hidden; }
.news-teaser__link { display: grid; grid-template-columns: 7rem 1fr; gap: 0; color: inherit; text-decoration: none; }
.news-teaser__link img { width: 100%; height: 100%; min-height: 7rem; object-fit: cover; }
.news-teaser__body { padding: var(--space-4); }
.news-teaser__link time { display: block; margin-bottom: var(--space-2); color: var(--color-muted); font-family: var(--font-mono); font-size: var(--text-2xs); }
.news-teaser__link h3 { margin: 0 0 var(--space-2); font-size: var(--text-lg); }
.news-teaser__link p { margin: 0; color: var(--color-ink-secondary); font-size: var(--text-sm); }

.partners-strip { overflow: hidden; padding-block: var(--space-6); border-block: 1px solid var(--color-border); }
.partners-strip__track { display: flex; width: max-content; align-items: center; gap: var(--space-10); animation: partner-marquee 38s linear infinite; }
.partners-strip__item { display: grid; flex: 0 0 11rem; min-height: 4.5rem; place-items: center; color: var(--color-ink); text-decoration: none; }
.partners-strip img { width: 100%; max-width: 10rem; max-height: 3.5rem; object-fit: contain; }
.partners-strip__item > span { font-size: var(--text-lg); font-weight: 600; }
.partners-strip:hover .partners-strip__track { animation-play-state: paused; }

@keyframes partner-marquee {
  from { transform: translateX(-50%); }
  to { transform: translateX(0); }
}

.landing-cta__grid { display: grid; gap: var(--space-10); }
.landing-cta__copy p { color: oklch(0.82 0 0); }
.landing-cta__contacts { display: grid; gap: var(--space-3); margin: var(--space-6) 0; padding: 0; list-style: none; }
.landing-cta__contacts span { display: block; color: oklch(0.65 0 0); font-family: var(--font-mono); font-size: var(--text-xs); text-transform: uppercase; }
.landing-cta__contacts a { color: inherit; font-size: var(--text-lg); text-decoration: none; }
.landing-cta__form { padding: var(--space-5); background: var(--color-surface-raised); color: var(--color-ink); }
.landing-cta__form-title { margin: 0 0 var(--space-4); font-size: var(--text-xl); }

@media (min-width: 768px) {
  .landing-search { padding: var(--space-5) var(--space-6); }
  .advantages-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
  .advantages-grid__item { padding-right: var(--space-6); }
  .advantages-grid__item:not(:last-child) { border-bottom: 0; }
  .advantages-grid__item:not(:first-child) { padding-left: var(--space-6); border-left: 1px solid oklch(1 0 0 / 0.18); }
  .news-teaser { grid-template-columns: repeat(3, minmax(0, 1fr)); gap: var(--space-5); }
  .news-teaser__link { grid-template-columns: 1fr; }
  .news-teaser__link img { height: 11rem; min-height: 0; }
  .news-teaser__body { padding: var(--space-5); }
  .landing-cta__grid { grid-template-columns: minmax(0, 1fr) minmax(20rem, 26rem); align-items: start; }
}

@media (min-width: 900px) {
  .cards-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}

@media (min-width: 1280px) {
  .cards-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
}

@media (max-width: 767px) {
  .landing-hero { min-height: auto; }
  .landing-hero__inner { min-height: 0; padding-block: calc(var(--header-h) + var(--space-8)) var(--space-6); }
  .landing-hero__actions :deep(.btn) { width: 100%; }
  .landing-search { padding: var(--space-4); }
  .landing-section { padding-block: var(--space-16); }
  .landing-section__head { align-items: flex-start; flex-direction: column; margin-bottom: var(--space-6); }
}

@media (prefers-reduced-motion: reduce) {
  .partners-strip__track { animation: none; }
}
</style>
