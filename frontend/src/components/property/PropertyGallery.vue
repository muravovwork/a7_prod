<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import type { PropertyImage } from '@/types/property'
import { mediaUrl, placeholderImage } from '@/utils/media'

const props = defineProps<{
  images: PropertyImage[]
  title: string
}>()

const active = ref(0)

const sorted = computed(() =>
  [...props.images].sort((a, b) => a.sort_order - b.sort_order),
)

const slides = computed(() => {
  if (!sorted.value.length) {
    return [{ src: placeholderImage(props.title), alt: props.title }]
  }
  return sorted.value.map((img) => ({
    src: mediaUrl(img.file_path) ?? placeholderImage(),
    alt: img.alt ?? props.title,
  }))
})

function select(index: number) {
  active.value = index
}

function preloadNext(index: number) {
  const next = slides.value[(index + 1) % slides.value.length]
  if (!next || next.src.startsWith('data:')) return

  const image = new Image()
  image.src = next.src
}

watch(active, preloadNext, { immediate: true })
</script>

<template>
  <div class="gallery">
    <div class="gallery__main">
      <img
        :src="slides[active]?.src"
        :alt="slides[active]?.alt"
        width="960"
        height="540"
        fetchpriority="high"
        decoding="async"
      />
    </div>
    <div v-if="slides.length > 1" class="gallery__thumbs" role="tablist">
      <button
        v-for="(slide, index) in slides"
        :key="index"
        type="button"
        class="gallery__thumb"
        :class="{ 'gallery__thumb--active': index === active }"
        role="tab"
        :aria-selected="index === active"
        @click="select(index)"
      >
        <img :src="slide.src" :alt="''" loading="lazy" decoding="async" />
      </button>
    </div>
  </div>
</template>

<style scoped>
.gallery__main {
  border-radius: 0;
  overflow: hidden;
  background: var(--color-surface);
  aspect-ratio: 4 / 3;
}

.gallery__main img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.gallery__thumbs {
  display: flex;
  gap: var(--space-2);
  margin-top: var(--space-3);
  overflow-x: auto;
  padding-bottom: var(--space-1);
}

.gallery__thumb {
  flex: 0 0 5rem;
  padding: 0;
  border: 2px solid transparent;
  border-radius: 0;
  overflow: hidden;
  cursor: pointer;
  background: none;
}

.gallery__thumb--active {
  border-color: var(--color-ink);
}

.gallery__thumb img {
  width: 100%;
  height: 3.5rem;
  object-fit: cover;
}

@media (min-width: 768px) {
  .gallery__main {
    aspect-ratio: 16 / 8;
  }
}
</style>
