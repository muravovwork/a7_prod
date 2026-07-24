<script setup lang="ts">
import { onMounted, onUnmounted, ref, watch } from 'vue'

const props = defineProps<{
  latitude: number
  longitude: number
  title?: string
}>()

const container = ref<HTMLElement | null>(null)
const unavailable = ref(false)
const apiKey = import.meta.env.VITE_YANDEX_MAPS_API_KEY as string | undefined

let mapInstance: { destroy: () => void } | null = null

declare global {
  interface Window {
    ymaps?: {
      ready: (cb: () => void) => void
      Map: new (
        el: HTMLElement,
        opts: { center: number[]; zoom: number; controls?: string[] },
      ) => { geoObjects: { add: (obj: unknown) => void }; destroy: () => void }
      Placemark: new (
        coords: number[],
        props: { balloonContent?: string },
        opts: { preset?: string },
      ) => unknown
    }
  }
}

function loadScript(): Promise<void> {
  if (window.ymaps) return Promise.resolve()
  if (!apiKey) {
    unavailable.value = true
    return Promise.reject(new Error('no key'))
  }

  return new Promise((resolve, reject) => {
    const existing = document.querySelector('script[data-yandex-maps]')
    if (existing) {
      existing.addEventListener('load', () => resolve())
      return
    }
    const script = document.createElement('script')
    script.src = `https://api-maps.yandex.ru/2.1/?apikey=${apiKey}&lang=ru_RU`
    script.async = true
    script.dataset.yandexMaps = 'true'
    script.onload = () => resolve()
    script.onerror = () => reject(new Error('load failed'))
    document.head.appendChild(script)
  })
}

function renderMap() {
  if (!container.value || !window.ymaps) return
  mapInstance?.destroy()
  const center = [props.latitude, props.longitude]
  window.ymaps.ready(() => {
    if (!container.value || !window.ymaps) return
    const map = new window.ymaps.Map(container.value, {
      center,
      zoom: 15,
      controls: ['zoomControl'],
    })
    const placemark = new window.ymaps.Placemark(
      center,
      { balloonContent: props.title ?? '' },
      { preset: 'islands#blueDotIcon' },
    )
    map.geoObjects.add(placemark)
    mapInstance = map
  })
}

onMounted(async () => {
  if (!apiKey) {
    unavailable.value = true
    return
  }
  try {
    await loadScript()
    renderMap()
  } catch {
    unavailable.value = true
  }
})

watch(
  () => [props.latitude, props.longitude],
  () => renderMap(),
)

onUnmounted(() => {
  mapInstance?.destroy()
})
</script>

<template>
  <div class="yandex-map">
    <div v-if="unavailable" class="yandex-map__placeholder" role="img" aria-label="Карта недоступна">
      <p>Карта временно недоступна</p>
      <p class="yandex-map__coords">
        {{ latitude.toFixed(5) }}, {{ longitude.toFixed(5) }}
      </p>
      <a
        class="yandex-map__link"
        :href="`https://yandex.ru/maps/?pt=${longitude},${latitude}&z=16&l=map`"
        target="_blank"
        rel="noopener noreferrer"
      >
        Открыть в Яндекс.Картах
      </a>
    </div>
    <div v-else ref="container" class="yandex-map__canvas" />
  </div>
</template>

<style scoped>
.yandex-map {
  border-radius: var(--radius-lg);
  overflow: hidden;
  border: 1px solid var(--color-border);
  background: var(--color-surface);
}

.yandex-map__canvas,
.yandex-map__placeholder {
  width: 100%;
  min-height: 280px;
}

.yandex-map__placeholder {
  display: grid;
  place-content: center;
  gap: var(--space-2);
  padding: var(--space-6);
  text-align: center;
  color: var(--color-muted);
  font-size: var(--text-sm);
}

.yandex-map__coords {
  font-family: var(--font-mono);
  font-size: var(--text-xs);
}

.yandex-map__link {
  font-weight: 600;
}
</style>
