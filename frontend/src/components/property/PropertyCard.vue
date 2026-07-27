<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import type { PropertyListItem } from '@/types/property'
import { formatArea, formatPropertyType, formatRent } from '@/utils/format'
import { mediaUrl, placeholderImage } from '@/utils/media'

const props = defineProps<{
  property: PropertyListItem
}>()

const imageSrc = computed(
  () => mediaUrl(props.property.cover_image) ?? placeholderImage(),
)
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
          width="400"
          height="260"
        />
        <span class="property-card__type">{{ formatPropertyType(property.property_type) }}</span>
      </div>
      <div class="property-card__body">
        <h3 class="property-card__title">{{ property.title }}</h3>
        <p class="property-card__address">{{ property.address_line }}</p>
        <dl class="property-card__meta">
          <div>
            <dt>Площадь</dt>
            <dd>{{ formatArea(property.area_m2) }}</dd>
          </div>
          <div>
            <dt>Аренда</dt>
            <dd>{{ formatRent(property.rent_monthly) }}</dd>
          </div>
        </dl>
      </div>
    </RouterLink>
  </article>
</template>

<style scoped>
.property-card {
  background: var(--color-surface-raised);
  border: 1px solid transparent;
  border-radius: 0;
  overflow: hidden;
}

.property-card__link {
  display: block;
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
  transition: transform var(--duration-slow) var(--ease-out);
}

@media (hover: hover) and (pointer: fine) {
  .property-card:hover .property-card__media img {
    transform: scale(1.025);
  }
}

.property-card__type {
  position: absolute;
  top: var(--space-3);
  right: var(--space-3);
  padding: var(--space-1) var(--space-2);
  border-radius: 0;
  background: var(--color-ink);
  font-size: var(--text-xs);
  font-family: var(--font-mono);
  font-weight: 500;
  letter-spacing: 0.04em;
  text-transform: uppercase;
  color: var(--color-on-primary);
}

.property-card__body {
  padding: var(--space-5);
}

.property-card__title {
  font-size: var(--text-xl);
  margin-bottom: var(--space-2);
  line-height: 1.12;
}

.property-card__address {
  margin: 0 0 var(--space-4);
  font-size: var(--text-sm);
  color: var(--color-muted);
}

.property-card__meta {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: var(--space-4);
  margin: 0;
  padding-top: var(--space-4);
  border-top: 1px solid var(--color-border);
}

.property-card__meta dt {
  font-family: var(--font-mono);
  font-size: 0.6875rem;
  color: var(--color-muted);
  margin-bottom: var(--space-1);
}

.property-card__meta dd {
  margin: 0;
  font-weight: 600;
  font-size: var(--text-base);
}

.property-card__meta > div:last-child dd {
  color: var(--color-primary);
  font-size: var(--text-lg);
}
</style>
