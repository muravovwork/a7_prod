<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import type { PropertyListItem } from '@/types/property'
import { formatArea, formatRent } from '@/utils/format'
import { mediaUrl, placeholderImage } from '@/utils/media'

const props = defineProps<{
  property: PropertyListItem
}>()

const imageSrc = computed(
  () => mediaUrl(props.property.cover_image) ?? placeholderImage(),
)

const locationLine = computed(() => {
  const parts = [props.property.city, props.property.district].filter(Boolean)
  return parts.join(' · ')
})
</script>

<template>
  <article class="property-card card-hover">
    <RouterLink :to="`/property/${property.slug}`" class="property-card__link">
      <div class="property-card__media">
        <img
          :src="imageSrc"
          :alt="property.title"
          loading="lazy"
          decoding="async"
          sizes="(min-width: 1024px) 33vw, (min-width: 768px) 50vw, 100vw"
          width="640"
          height="480"
        />
        <div class="property-card__media-shade" aria-hidden="true" />
        <span v-if="property.featured_on_home" class="property-card__badge">На главной</span>
        <span class="property-card__area-chip">{{ formatArea(property.area_m2) }}</span>
      </div>

      <div class="property-card__body">
        <p v-if="locationLine" class="property-card__location">{{ locationLine }}</p>
        <h3 class="property-card__title">{{ property.title }}</h3>
        <p class="property-card__address">{{ property.address_line }}</p>

        <dl class="property-card__meta">
          <div>
            <dt>Площадь</dt>
            <dd>{{ formatArea(property.area_m2) }}</dd>
          </div>
          <div>
            <dt>МАП</dt>
            <dd>{{ formatRent(property.rent_monthly) }}</dd>
          </div>
        </dl>

        <span class="property-card__cta">Смотреть объект</span>
      </div>
    </RouterLink>
  </article>
</template>

<style scoped>
.property-card {
  background: var(--color-surface-raised);
  border: 1px solid var(--color-border);
  border-radius: 0;
  overflow: hidden;
  height: 100%;
  transition:
    border-color var(--duration-fast) var(--ease-out),
    box-shadow var(--duration-normal) var(--ease-out);
}

@media (hover: hover) and (pointer: fine) {
  .property-card:hover {
    border-color: var(--color-border-strong);
    box-shadow: var(--shadow-card);
  }
}

.property-card__link {
  display: flex;
  flex-direction: column;
  height: 100%;
  text-decoration: none;
  color: inherit;
}

.property-card__media {
  position: relative;
  aspect-ratio: 4 / 3;
  background: var(--color-surface);
  overflow: hidden;
}

.property-card__media img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
  transition: transform var(--duration-slow) var(--ease-out);
}

.property-card__media-shade {
  position: absolute;
  inset: auto 0 0;
  height: 42%;
  background: linear-gradient(to top, oklch(0.12 0.01 250 / 0.45), transparent);
  pointer-events: none;
}

.property-card__badge {
  position: absolute;
  top: var(--space-3);
  left: var(--space-3);
  z-index: 1;
  padding: 0.35rem 0.55rem;
  background: var(--color-primary);
  color: var(--color-on-primary);
  font-family: var(--font-mono);
  font-size: var(--text-2xs);
  letter-spacing: 0.04em;
  text-transform: uppercase;
}

.property-card__area-chip {
  position: absolute;
  right: var(--space-3);
  bottom: var(--space-3);
  z-index: 1;
  padding: 0.35rem 0.55rem;
  background: oklch(1 0 0 / 0.92);
  color: var(--color-ink);
  font-family: var(--font-mono);
  font-size: var(--text-2xs);
  letter-spacing: 0.03em;
}

@media (hover: hover) and (pointer: fine) {
  .property-card:hover .property-card__media img {
    transform: scale(1.04);
  }
}

.property-card__body {
  display: flex;
  flex-direction: column;
  flex: 1;
  padding: var(--space-5);
}

.property-card__location {
  margin: 0 0 var(--space-2);
  font-family: var(--font-mono);
  font-size: var(--text-2xs);
  letter-spacing: 0.04em;
  text-transform: uppercase;
  color: var(--color-muted);
}

.property-card__title {
  font-size: var(--text-xl);
  margin: 0 0 var(--space-2);
  line-height: 1.15;
  letter-spacing: -0.02em;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.property-card__address {
  margin: 0 0 var(--space-4);
  font-size: var(--text-sm);
  color: var(--color-muted);
  line-height: 1.4;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.property-card__meta {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: var(--space-4);
  margin: auto 0 0;
  padding-top: var(--space-4);
  border-top: 1px solid var(--color-border);
}

.property-card__meta dt {
  font-family: var(--font-mono);
  font-size: 0.6875rem;
  color: var(--color-muted);
  margin-bottom: var(--space-1);
  letter-spacing: 0.03em;
  text-transform: uppercase;
}

.property-card__meta dd {
  margin: 0;
  font-weight: 600;
  font-size: var(--text-base);
}

.property-card__meta > div:last-child dd {
  color: var(--color-ink);
  font-size: var(--text-lg);
  letter-spacing: -0.02em;
}

.property-card__cta {
  display: inline-flex;
  margin-top: var(--space-4);
  font-size: var(--text-sm);
  font-weight: 600;
  color: var(--color-ink);
  text-decoration: underline;
  text-underline-offset: 0.2em;
  text-decoration-thickness: 1px;
  text-decoration-color: var(--color-border-strong);
  transition: text-decoration-color var(--duration-fast) var(--ease-out);
}

@media (hover: hover) and (pointer: fine) {
  .property-card:hover .property-card__cta {
    text-decoration-color: var(--color-ink);
  }
}
</style>
