import { computed, onUnmounted, watch, toValue, type MaybeRefOrGetter } from 'vue'

const siteUrl = () => (import.meta.env.VITE_SITE_URL ?? 'http://localhost:15173').replace(/\/$/, '')

function upsertMeta(name: string, content: string) {
  let el = document.querySelector<HTMLMetaElement>(`meta[name="${name}"]`)
  if (!el) {
    el = document.createElement('meta')
    el.setAttribute('name', name)
    document.head.appendChild(el)
  }
  el.setAttribute('content', content)
}

function upsertCanonical(href: string) {
  let el = document.querySelector<HTMLLinkElement>('link[rel="canonical"]')
  if (!el) {
    el = document.createElement('link')
    el.setAttribute('rel', 'canonical')
    document.head.appendChild(el)
  }
  el.setAttribute('href', href)
}

function removeCanonical() {
  document.querySelector('link[rel="canonical"]')?.remove()
}

export function usePageSeo(options: {
  title: MaybeRefOrGetter<string>
  description?: MaybeRefOrGetter<string | undefined>
  path?: MaybeRefOrGetter<string>
}) {
  const fullTitle = computed(() => {
    const t = toValue(options.title)
    return t.includes('A7') ? t : `${t} | A7`
  })

  const stop = watch(
    () => ({
      title: fullTitle.value,
      description: toValue(options.description),
      path: toValue(options.path),
    }),
    ({ title, description, path }) => {
      document.title = title
      if (description) {
        upsertMeta('description', description)
      }
      if (path) {
        upsertCanonical(`${siteUrl()}${path}`)
      } else {
        removeCanonical()
      }
    },
    { immediate: true },
  )

  onUnmounted(() => {
    stop()
  })
}
