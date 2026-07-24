<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { fetchNewsItem } from '@/api'
import AppSkeleton from '@/components/ui/AppSkeleton.vue'
import ErrorState from '@/components/ui/ErrorState.vue'
import { usePageSeo } from '@/composables/usePageSeo'
import type { NewsDetail } from '@/types/news'
import { formatDate } from '@/utils/format'
import { mediaUrl, placeholderImage } from '@/utils/media'

const route = useRoute()
const loading = ref(true)
const error = ref<string | null>(null)
const article = ref<NewsDetail | null>(null)

const slug = computed(() => String(route.params.slug))

usePageSeo({
  title: computed(() => article.value?.meta_title ?? article.value?.title ?? 'Новость'),
  description: computed(
    () => article.value?.meta_description ?? article.value?.excerpt ?? undefined,
  ),
  path: computed(() => `/news/${slug.value}`),
})

async function load() {
  loading.value = true
  error.value = null
  try {
    const res = await fetchNewsItem(slug.value)
    article.value = res.data
  } catch (e) {
    error.value = e instanceof Error ? e.message : 'Новость не найдена'
  } finally {
    loading.value = false
  }
}

onMounted(load)
watch(slug, load)
</script>

<template>
  <article class="page">
    <div class="container article">
      <template v-if="loading">
        <AppSkeleton height="16rem" rounded="lg" />
        <AppSkeleton height="2rem" width="70%" class="mt" />
      </template>

      <ErrorState v-else-if="error" :message="error" @retry="load" />

      <template v-else-if="article">
        <img
          class="article__cover"
          :src="mediaUrl(article.cover_path) ?? placeholderImage()"
          :alt="article.title"
          width="960"
          height="400"
        />
        <time v-if="article.published_at" :datetime="article.published_at">
          {{ formatDate(article.published_at) }}
        </time>
        <h1>{{ article.title }}</h1>
        <div v-if="article.body" class="prose" v-html="article.body" />
      </template>
    </div>
  </article>
</template>

<style scoped>
.page {
  padding-block: var(--space-8) var(--space-12);
}

.article__cover {
  width: 100%;
  max-height: 24rem;
  object-fit: cover;
  border-radius: var(--radius-lg);
  margin-bottom: var(--space-5);
}

.article time {
  display: block;
  font-size: var(--text-sm);
  color: var(--color-muted);
  margin-bottom: var(--space-3);
}

.article h1 {
  font-size: var(--text-3xl);
  margin-bottom: var(--space-6);
}
</style>
