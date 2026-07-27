<script setup lang="ts">
import { computed, ref } from 'vue'

const min = defineModel<number | undefined>('min', { required: true })
const max = defineModel<number | undefined>('max', { required: true })

const props = withDefaults(
  defineProps<{
    label: string
    boundMin: number
    boundMax: number
    step?: number
    invalid?: boolean
  }>(),
  {
    step: 1,
    invalid: false,
  },
)

const activeThumb = ref<'min' | 'max' | null>(null)

const span = computed(() => Math.max(props.boundMax - props.boundMin, props.step))

const currentMin = computed(() => min.value ?? props.boundMin)
const currentMax = computed(() => max.value ?? props.boundMax)

const minPercent = computed(() => ((currentMin.value - props.boundMin) / span.value) * 100)
const maxPercent = computed(() => ((currentMax.value - props.boundMin) / span.value) * 100)

const trackStyle = computed(() => ({
  '--range-min': String(minPercent.value / 100),
  '--range-span': String(Math.max(maxPercent.value - minPercent.value, 0) / 100),
}))

function snap(value: number) {
  const stepped = Math.round((value - props.boundMin) / props.step) * props.step + props.boundMin
  return clamp(stepped, props.boundMin, props.boundMax)
}

function clamp(value: number, lo: number, hi: number) {
  return Math.min(hi, Math.max(lo, value))
}

function setMin(value: number, fromSlider = false) {
  let next = clamp(value, props.boundMin, currentMax.value)
  if (fromSlider) {
    next = clamp(snap(next), props.boundMin, currentMax.value)
  }
  min.value = next
}

function setMax(value: number, fromSlider = false) {
  let next = clamp(value, currentMin.value, props.boundMax)
  if (fromSlider) {
    next = clamp(snap(next), currentMin.value, props.boundMax)
  }
  max.value = next
}

function onMinSlider(event: Event) {
  setMin(Number((event.target as HTMLInputElement).value), true)
}

function onMaxSlider(event: Event) {
  setMax(Number((event.target as HTMLInputElement).value), true)
}

function onMinInput(event: Event) {
  const raw = (event.target as HTMLInputElement).value
  if (raw === '') {
    min.value = undefined
    return
  }
  setMin(Number(raw.replace(',', '.')))
}

function onMaxInput(event: Event) {
  const raw = (event.target as HTMLInputElement).value
  if (raw === '') {
    max.value = undefined
    return
  }
  setMax(Number(raw.replace(',', '.')))
}
</script>

<template>
  <fieldset
    class="range-filter"
    :class="{ 'range-filter--invalid': invalid }"
    :style="trackStyle"
  >
    <legend class="range-filter__legend">{{ label }}</legend>

    <div class="range-filter__values">
      <input
        :value="min ?? ''"
        type="number"
        class="range-filter__value"
        :min="boundMin"
        :max="boundMax"
        step="any"
        placeholder="от"
        :aria-invalid="invalid || undefined"
        :aria-label="`${label}: от`"
        @input="onMinInput"
      />
      <span class="range-filter__divider" aria-hidden="true" />
      <input
        :value="max ?? ''"
        type="number"
        class="range-filter__value"
        :min="boundMin"
        :max="boundMax"
        step="any"
        placeholder="до"
        :aria-invalid="invalid || undefined"
        :aria-label="`${label}: до`"
        @input="onMaxInput"
      />
    </div>

    <div class="range-filter__slider">
      <div class="range-filter__rail" aria-hidden="true" />
      <div class="range-filter__fill" aria-hidden="true" />
      <input
        type="range"
        class="range-filter__thumb"
        :class="{ 'range-filter__thumb--active': activeThumb === 'min' }"
        :value="currentMin"
        :min="boundMin"
        :max="boundMax"
        step="any"
        :aria-label="`${label}: от`"
        @input="onMinSlider"
        @pointerdown="activeThumb = 'min'"
        @pointerup="activeThumb = null"
      />
      <input
        type="range"
        class="range-filter__thumb"
        :class="{ 'range-filter__thumb--active': activeThumb === 'max' }"
        :value="currentMax"
        :min="boundMin"
        :max="boundMax"
        step="any"
        :aria-label="`${label}: до`"
        @input="onMaxSlider"
        @pointerdown="activeThumb = 'max'"
        @pointerup="activeThumb = null"
      />
    </div>
  </fieldset>
</template>

<style scoped>
.range-filter {
  --range-min: 0;
  --range-span: 1;
  --thumb-size: 1rem;
  --track-h: 2px;

  position: relative;
  margin: 0;
  min-width: 0;
  padding: var(--space-3) var(--space-3) 0;
  border: 1px solid var(--color-border-strong);
  background: var(--color-bg);
}

.range-filter--invalid {
  border-color: var(--color-error);
}

.range-filter__legend {
  float: unset;
  width: auto;
  margin: 0;
  padding: 0 var(--space-1);
  font-size: var(--text-sm);
  font-weight: 600;
  color: var(--color-ink-secondary);
}

.range-filter__values {
  display: grid;
  grid-template-columns: 1fr auto 1fr;
  align-items: center;
  gap: var(--space-2);
  min-height: 2.5rem;
}

.range-filter__value {
  width: 100%;
  min-width: 0;
  border: 0;
  padding: var(--space-1) 0;
  background: transparent;
  font: inherit;
  font-size: var(--text-base);
  font-variant-numeric: tabular-nums;
  color: var(--color-ink);
  appearance: textfield;
}

.range-filter__value::-webkit-outer-spin-button,
.range-filter__value::-webkit-inner-spin-button {
  appearance: none;
  margin: 0;
}

.range-filter__value:focus {
  outline: none;
}

.range-filter__value::placeholder {
  color: var(--color-muted);
}

.range-filter__divider {
  width: 1px;
  height: 1.5rem;
  background: var(--color-border);
}

.range-filter__slider {
  position: relative;
  height: calc(var(--thumb-size) + var(--space-3));
  margin-inline: 0;
}

.range-filter__rail,
.range-filter__fill {
  position: absolute;
  top: 50%;
  height: var(--track-h);
  transform: translateY(-50%);
  pointer-events: none;
}

.range-filter__rail {
  left: calc(var(--thumb-size) / 2);
  right: calc(var(--thumb-size) / 2);
  background: var(--color-border);
}

.range-filter__fill {
  left: calc(var(--thumb-size) / 2 + (100% - var(--thumb-size)) * var(--range-min));
  width: calc((100% - var(--thumb-size)) * var(--range-span));
  background: var(--color-ink);
}

.range-filter__thumb {
  position: absolute;
  inset: 0;
  width: 100%;
  margin: 0;
  background: transparent;
  pointer-events: none;
  appearance: none;
  z-index: 1;
}

.range-filter__thumb--active {
  z-index: 2;
}

.range-filter__thumb::-webkit-slider-runnable-track {
  height: var(--track-h);
  background: transparent;
}

.range-filter__thumb::-moz-range-track {
  height: var(--track-h);
  background: transparent;
  border: 0;
}

.range-filter__thumb::-webkit-slider-thumb {
  appearance: none;
  width: var(--thumb-size);
  height: var(--thumb-size);
  margin-top: calc((var(--track-h) - var(--thumb-size)) / 2);
  border: 2px solid var(--color-ink);
  border-radius: 50%;
  background: var(--color-bg);
  box-shadow: none;
  pointer-events: auto;
  cursor: grab;
  transition: transform var(--duration-fast) var(--ease-out);
}

.range-filter__thumb::-moz-range-thumb {
  width: var(--thumb-size);
  height: var(--thumb-size);
  border: 2px solid var(--color-ink);
  border-radius: 50%;
  background: var(--color-bg);
  box-shadow: none;
  pointer-events: auto;
  cursor: grab;
}

.range-filter__thumb:active::-webkit-slider-thumb,
.range-filter__thumb:focus-visible::-webkit-slider-thumb {
  transform: scale(1.08);
  cursor: grabbing;
  box-shadow: var(--focus-ring);
}

.range-filter__thumb:active::-moz-range-thumb,
.range-filter__thumb:focus-visible::-moz-range-thumb {
  cursor: grabbing;
  box-shadow: var(--focus-ring);
}

.range-filter__thumb:focus {
  outline: none;
}
</style>
