<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { fetchPage } from '@/api'
import AppSkeleton from '@/components/ui/AppSkeleton.vue'
import ErrorState from '@/components/ui/ErrorState.vue'
import LeadForm from '@/components/forms/LeadForm.vue'
import { usePageSeo } from '@/composables/usePageSeo'
import type { CmsPage, StaticPageSlug } from '@/types/page'

const props = defineProps<{
  slug: StaticPageSlug
  showLeadForm?: boolean
  leadSource?: 'contacts' | 'home'
}>()

const loading = ref(true)
const error = ref<string | null>(null)
const page = ref<CmsPage | null>(null)

const path = computed(() => `/${props.slug}`)

usePageSeo({
  title: computed(() => page.value?.seo_title ?? page.value?.title ?? props.slug),
  description: computed(() => page.value?.seo_description ?? undefined),
  path,
})

async function load() {
  loading.value = true
  error.value = null
  try {
    const res = await fetchPage(props.slug)
    page.value = res.data
  } catch (e) {
    error.value = e instanceof Error ? e.message : 'Страница недоступна'
  } finally {
    loading.value = false
  }
}

onMounted(load)
</script>

<template>
  <div class="page">
    <div class="container" :class="{ 'page-grid': showLeadForm }">
      <template v-if="loading">
        <AppSkeleton height="2rem" width="50%" />
        <AppSkeleton height="12rem" class="mt" />
      </template>

      <ErrorState v-else-if="error" :message="error" @retry="load" />

      <template v-else-if="page">
        <div>
          <h1>{{ page.title }}</h1>
          <div v-if="page.content" class="prose" v-html="page.content" />
        </div>

        <aside v-if="showLeadForm" class="aside card">
          <h2>Написать нам</h2>
          <LeadForm :source="leadSource ?? 'contacts'" />
        </aside>
      </template>
    </div>
  </div>
</template>

<style scoped>
.page {
  padding-block: var(--space-16) var(--space-20);
}

.page h1 {
  max-width: 15ch;
  font-size: var(--text-display);
  letter-spacing: -0.055em;
  line-height: 0.96;
  margin-bottom: var(--space-8);
}

.page-grid {
  display: grid;
  gap: var(--space-8);
}

.aside {
  padding: var(--space-6) 0 0;
  background: transparent;
  border: 0;
  border-top: 1px solid var(--color-border);
  border-radius: 0;
  height: fit-content;
}

.aside h2 {
  font-size: var(--text-lg);
  margin-bottom: var(--space-4);
}

@media (min-width: 900px) {
  .page-grid {
    grid-template-columns: 1fr 22rem;
    align-items: start;
  }

  .aside {
    position: sticky;
    top: calc(var(--header-h) + var(--space-4));
  }
}
</style>
