<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { fetchNews } from '@/api'
import AppPagination from '@/components/ui/AppPagination.vue'
import AppSkeleton from '@/components/ui/AppSkeleton.vue'
import EmptyState from '@/components/ui/EmptyState.vue'
import ErrorState from '@/components/ui/ErrorState.vue'
import { usePageSeo } from '@/composables/usePageSeo'
import type { NewsListItem } from '@/types/news'
import { formatDate } from '@/utils/format'
import { mediaUrl, placeholderImage } from '@/utils/media'

usePageSeo({
  title: 'Новости',
  description: 'Новости компании и обновления каталога коммерческой недвижимости.',
  path: '/news',
})

const loading = ref(true)
const error = ref<string | null>(null)
const items = ref<NewsListItem[]>([])
const page = ref(1)
const totalPages = ref(1)

async function load(p = 1) {
  loading.value = true
  error.value = null
  try {
    const res = await fetchNews(p)
    items.value = res.data
    page.value = res.meta?.page ?? p
    totalPages.value = res.meta?.total_pages ?? 1
  } catch (e) {
    error.value = e instanceof Error ? e.message : 'Не удалось загрузить новости'
  } finally {
    loading.value = false
  }
}

onMounted(() => load(1))
</script>

<template>
  <div class="page">
    <header class="container page__intro">
      <p>Журнал А7</p>
      <h1>Новости</h1>
    </header>
    <div class="container">

      <ErrorState v-if="error" :message="error" @retry="() => load(page)" />

      <div v-else-if="loading" class="news-list">
        <AppSkeleton v-for="n in 4" :key="n" height="8rem" rounded="lg" />
      </div>

      <EmptyState v-else-if="!items.length" title="Новостей пока нет" />

      <ul v-else class="news-list">
        <li v-for="item in items" :key="item.id" class="news-item card-hover">
          <RouterLink :to="`/news/${item.slug}`" class="news-item__link">
            <img
              :src="mediaUrl(item.cover_path) ?? placeholderImage()"
              :alt="item.title"
              width="160"
              height="100"
              loading="lazy"
            />
            <div>
              <time v-if="item.published_at" :datetime="item.published_at">
                {{ formatDate(item.published_at) }}
              </time>
              <h2>{{ item.title }}</h2>
              <p v-if="item.excerpt">{{ item.excerpt }}</p>
            </div>
          </RouterLink>
        </li>
      </ul>

      <AppPagination
        v-if="!loading && totalPages > 1"
        :page="page"
        :total-pages="totalPages"
        @update:page="load"
      />
    </div>
  </div>
</template>

<style scoped>
.page {
  padding-bottom: var(--space-16);
}

.page__intro {
  padding-block: var(--space-16) var(--space-10);
  border-bottom: 1px solid var(--color-border);
}

.page__intro p {
  margin: 0 0 var(--space-3);
  color: var(--color-primary);
  font-family: var(--font-mono);
  font-size: var(--text-xs);
  letter-spacing: 0.05em;
  text-transform: uppercase;
}

.page h1 {
  font-size: var(--text-display);
  letter-spacing: -0.055em;
  line-height: 0.96;
}

.page > .container:not(.page__intro) {
  padding-top: var(--space-10);
}

.news-list {
  display: flex;
  flex-direction: column;
  gap: var(--space-4);
  list-style: none;
  margin: 0;
  padding: 0;
}

.news-item {
  border-bottom: 1px solid var(--color-border);
}

.news-item__link {
  display: grid;
  grid-template-columns: minmax(9rem, 15rem) 1fr;
  gap: var(--space-6);
  padding-block: var(--space-5);
  text-decoration: none;
  color: inherit;
}

.news-item img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  border-radius: 0;
}

.news-item time {
  display: block;
  font-family: var(--font-mono);
  font-size: 0.6875rem;
  color: var(--color-muted);
  margin-bottom: var(--space-2);
}

.news-item h2 {
  font-size: var(--text-xl);
  margin-bottom: var(--space-2);
}

.news-item p {
  margin: 0;
  font-size: var(--text-sm);
  color: var(--color-ink-secondary);
}

@media (max-width: 560px) {
  .news-item__link {
    grid-template-columns: 1fr;
  }
}
</style>
