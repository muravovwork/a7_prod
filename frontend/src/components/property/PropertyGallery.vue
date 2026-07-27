<script setup lang="ts">
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import type { PropertyImage } from '@/types/property'
import { mediaUrl, placeholderImage } from '@/utils/media'

const props = defineProps<{
  images: PropertyImage[]
  title: string
}>()

const active = ref(0)
const fullscreen = ref(false)
const thumbsRef = ref<HTMLElement | null>(null)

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

const multi = computed(() => slides.value.length > 1)

function select(index: number) {
  if (!slides.value.length) return
  active.value = ((index % slides.value.length) + slides.value.length) % slides.value.length
}

function next() {
  select(active.value + 1)
}

function prev() {
  select(active.value - 1)
}

function openFullscreen() {
  fullscreen.value = true
}

function closeFullscreen() {
  fullscreen.value = false
}

function preloadNext(index: number) {
  const nextSlide = slides.value[(index + 1) % slides.value.length]
  if (!nextSlide || nextSlide.src.startsWith('data:')) return

  const image = new Image()
  image.src = nextSlide.src
}

function scrollThumbIntoView(index: number) {
  const root = thumbsRef.value
  if (!root) return
  const thumb = root.children[index] as HTMLElement | undefined
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches
  thumb?.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', inline: 'nearest', block: 'nearest' })
}

function onGalleryKeydown(event: KeyboardEvent) {
  if (event.key === 'Enter' || event.key === ' ') {
    event.preventDefault()
    openFullscreen()
    return
  }
  if (!multi.value) return
  if (event.key === 'ArrowRight') {
    event.preventDefault()
    next()
  } else if (event.key === 'ArrowLeft') {
    event.preventDefault()
    prev()
  }
}

function onFullscreenKeydown(event: KeyboardEvent) {
  if (event.key === 'Escape') {
    event.preventDefault()
    closeFullscreen()
    return
  }
  if (!multi.value) return
  if (event.key === 'ArrowRight') {
    event.preventDefault()
    next()
  } else if (event.key === 'ArrowLeft') {
    event.preventDefault()
    prev()
  }
}

watch(active, (index) => {
  preloadNext(index)
  scrollThumbIntoView(index)
}, { immediate: true })

watch(fullscreen, (open) => {
  document.body.style.overflow = open ? 'hidden' : ''
  if (open) {
    document.addEventListener('keydown', onFullscreenKeydown)
  } else {
    document.removeEventListener('keydown', onFullscreenKeydown)
  }
})

onBeforeUnmount(() => {
  document.body.style.overflow = ''
  document.removeEventListener('keydown', onFullscreenKeydown)
})
</script>

<template>
  <div class="gallery">
    <div
      class="gallery__main"
      role="region"
      :aria-roledescription="multi ? 'карусель' : undefined"
      :aria-label="`Фото: ${title}`"
      tabindex="0"
      @keydown="onGalleryKeydown"
    >
      <button
        type="button"
        class="gallery__open"
        :aria-label="`Открыть фото на весь экран: ${slides[active]?.alt ?? title}`"
        @click="openFullscreen"
      >
        <img
          :src="slides[active]?.src"
          :alt="slides[active]?.alt"
          width="960"
          height="540"
          fetchpriority="high"
          decoding="async"
        />
      </button>

      <template v-if="multi">
        <button
          type="button"
          class="gallery__nav gallery__nav--prev"
          aria-label="Предыдущее фото"
          @click.stop="prev"
        >
          <span aria-hidden="true">‹</span>
        </button>
        <button
          type="button"
          class="gallery__nav gallery__nav--next"
          aria-label="Следующее фото"
          @click.stop="next"
        >
          <span aria-hidden="true">›</span>
        </button>
      </template>

      <p v-if="multi" class="gallery__counter" aria-live="polite">
        {{ active + 1 }} / {{ slides.length }}
      </p>
      <span class="gallery__hint" aria-hidden="true">На весь экран</span>
    </div>

    <div
      v-if="multi"
      ref="thumbsRef"
      class="gallery__thumbs"
      role="tablist"
      aria-label="Миниатюры галереи"
    >
      <button
        v-for="(slide, index) in slides"
        :key="index"
        type="button"
        class="gallery__thumb"
        :class="{ 'gallery__thumb--active': index === active }"
        role="tab"
        :aria-selected="index === active"
        :aria-label="`Фото ${index + 1}`"
        @click="select(index)"
      >
        <img :src="slide.src" alt="" loading="lazy" decoding="async" />
      </button>
    </div>

    <Teleport to="body">
      <Transition name="lightbox">
        <div
          v-if="fullscreen"
          class="lightbox"
          role="dialog"
          aria-modal="true"
          :aria-label="`Просмотр фото: ${title}`"
          @click="closeFullscreen"
        >
          <button
            type="button"
            class="lightbox__close"
            aria-label="Закрыть"
            @click.stop="closeFullscreen"
          >
            ×
          </button>

          <div class="lightbox__stage" @click.stop>
            <img
              class="lightbox__image"
              :src="slides[active]?.src"
              :alt="slides[active]?.alt"
              decoding="async"
            />

            <template v-if="multi">
              <button
                type="button"
                class="lightbox__nav lightbox__nav--prev"
                aria-label="Предыдущее фото"
                @click="prev"
              >
                <span aria-hidden="true">‹</span>
              </button>
              <button
                type="button"
                class="lightbox__nav lightbox__nav--next"
                aria-label="Следующее фото"
                @click="next"
              >
                <span aria-hidden="true">›</span>
              </button>
              <p class="lightbox__counter" aria-live="polite">
                {{ active + 1 }} / {{ slides.length }}
              </p>
            </template>
          </div>
        </div>
      </Transition>
    </Teleport>
  </div>
</template>

<style scoped>
.gallery__main {
  position: relative;
  border-radius: 0;
  overflow: hidden;
  background: var(--color-surface);
  aspect-ratio: 4 / 3;
}

.gallery__open {
  display: block;
  width: 100%;
  height: 100%;
  padding: 0;
  border: none;
  background: none;
  cursor: zoom-in;
}

.gallery__open img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
  pointer-events: none;
}

.gallery__nav {
  position: absolute;
  top: 0;
  bottom: 0;
  z-index: 1;
  display: grid;
  place-items: center;
  width: 42%;
  max-width: 16rem;
  padding: 0;
  border: none;
  background: oklch(0.16 0.01 250 / 0.06);
  color: oklch(1 0 0 / 0.55);
  font-size: 2.5rem;
  line-height: 1;
  cursor: pointer;
  transition:
    background-color var(--duration-fast) var(--ease-out),
    color var(--duration-fast) var(--ease-out);
}

.gallery__nav:hover {
  background: oklch(0.16 0.01 250 / 0.14);
  color: oklch(1 0 0 / 0.9);
}

.gallery__nav:active {
  background: oklch(0.16 0.01 250 / 0.2);
}

.gallery__nav:focus-visible {
  outline: none;
  box-shadow: inset 0 0 0 2px var(--color-ink);
  color: oklch(1 0 0 / 0.95);
}

.gallery__nav--prev {
  left: 0;
  justify-items: start;
  padding-left: var(--space-4);
}

.gallery__nav--next {
  right: 0;
  justify-items: end;
  padding-right: var(--space-4);
}

.gallery__counter {
  position: absolute;
  right: var(--space-3);
  bottom: var(--space-3);
  z-index: 2;
  margin: 0;
  padding: var(--space-1) var(--space-2);
  background: oklch(0.16 0.01 250 / 0.72);
  color: var(--color-on-primary);
  font-family: var(--font-mono);
  font-size: var(--text-2xs);
  letter-spacing: 0.04em;
  pointer-events: none;
}

.gallery__hint {
  position: absolute;
  left: var(--space-3);
  bottom: var(--space-3);
  z-index: 2;
  padding: var(--space-1) var(--space-2);
  background: oklch(0.16 0.01 250 / 0.55);
  color: oklch(1 0 0 / 0.9);
  font-family: var(--font-mono);
  font-size: var(--text-2xs);
  letter-spacing: 0.04em;
  text-transform: uppercase;
  pointer-events: none;
  opacity: 0;
  transition: opacity var(--duration-fast) var(--ease-out);
}

.gallery__main:hover .gallery__hint,
.gallery__main:focus-within .gallery__hint {
  opacity: 1;
}

.gallery__thumbs {
  display: flex;
  gap: var(--space-2);
  margin-top: var(--space-3);
  overflow-x: auto;
  padding-bottom: var(--space-1);
  scroll-behavior: smooth;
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
  display: block;
}

.lightbox {
  position: fixed;
  inset: 0;
  z-index: calc(var(--z-modal) + 20);
  display: grid;
  place-items: center;
  padding: var(--space-6);
  background: oklch(0.12 0.01 250 / 0.92);
  cursor: zoom-out;
}

.lightbox__stage {
  position: relative;
  max-width: min(100%, 1400px);
  max-height: min(92dvh, 100%);
  cursor: default;
  line-height: 0;
}

.lightbox__image {
  display: block;
  max-width: 100%;
  max-height: min(92dvh, 100%);
  width: auto;
  height: auto;
  object-fit: contain;
  box-shadow: var(--shadow-md);
}

.lightbox__close {
  position: absolute;
  top: var(--space-4);
  right: var(--space-4);
  z-index: 2;
  width: 2.75rem;
  height: 2.75rem;
  border: none;
  border-radius: var(--radius-sm);
  background: oklch(1 0 0 / 0.12);
  color: oklch(1 0 0 / 0.95);
  font-size: 1.75rem;
  line-height: 1;
  cursor: pointer;
}

.lightbox__close:hover {
  background: oklch(1 0 0 / 0.22);
}

.lightbox__nav {
  position: absolute;
  top: 0;
  bottom: 0;
  z-index: 1;
  display: grid;
  place-items: center;
  width: 34%;
  max-width: 10rem;
  border: none;
  background: oklch(0 0 0 / 0.08);
  color: oklch(1 0 0 / 0.7);
  font-size: 2.75rem;
  line-height: 1;
  cursor: pointer;
  transition:
    background-color var(--duration-fast) var(--ease-out),
    color var(--duration-fast) var(--ease-out);
}

.lightbox__nav:hover {
  background: oklch(0 0 0 / 0.22);
  color: oklch(1 0 0 / 0.98);
}

.lightbox__nav--prev {
  left: 0;
  justify-items: start;
  padding-left: var(--space-3);
}

.lightbox__nav--next {
  right: 0;
  justify-items: end;
  padding-right: var(--space-3);
}

.lightbox__counter {
  position: absolute;
  left: 50%;
  bottom: var(--space-3);
  z-index: 2;
  margin: 0;
  padding: var(--space-1) var(--space-3);
  border-radius: var(--radius-sm);
  background: oklch(0 0 0 / 0.5);
  color: oklch(1 0 0 / 0.95);
  font-family: var(--font-mono);
  font-size: var(--text-sm);
  letter-spacing: 0.04em;
  line-height: 1.4;
  transform: translateX(-50%);
  pointer-events: none;
}

.lightbox-enter-active,
.lightbox-leave-active {
  transition: opacity 0.18s var(--ease-out);
}

.lightbox-enter-from,
.lightbox-leave-to {
  opacity: 0;
}

@media (min-width: 768px) {
  .gallery__main {
    aspect-ratio: 16 / 8;
  }

  .gallery__nav {
    width: 36%;
    max-width: 20rem;
    font-size: 3rem;
  }
}

@media (prefers-reduced-motion: reduce) {
  .gallery__nav,
  .gallery__thumbs,
  .gallery__hint,
  .lightbox-enter-active,
  .lightbox-leave-active {
    transition: none;
    scroll-behavior: auto;
  }
}
</style>
