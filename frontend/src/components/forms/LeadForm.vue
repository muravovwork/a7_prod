<script setup lang="ts">
import { watch } from 'vue'
import { RouterLink } from 'vue-router'
import AppAlert from '@/components/ui/AppAlert.vue'
import AppButton from '@/components/ui/AppButton.vue'
import { useLeadForm } from '@/composables/useLeadForm'
import type { LeadSource } from '@/types/lead'

const props = withDefaults(
  defineProps<{
    source: LeadSource
    propertyId?: number
    compact?: boolean
    submitLabel?: string
  }>(),
  {
    compact: false,
    submitLabel: 'Отправить заявку',
  },
)

const { values, fieldErrors, globalError, success, submitting, submit } = useLeadForm(
  props.source,
)

watch(
  () => props.propertyId,
  () => {
    success.value = false
  },
)

async function onSubmit() {
  await submit({
    property_id: props.propertyId,
    page_url: typeof window !== 'undefined' ? window.location.pathname : undefined,
  })
}
</script>

<template>
  <form class="lead-form" :class="{ 'lead-form--compact': compact }" @submit.prevent="onSubmit">
    <AppAlert v-if="success" variant="success">
      Заявка отправлена. Мы свяжемся с вами в ближайшее время.
    </AppAlert>
    <AppAlert v-else-if="globalError" variant="error">{{ globalError }}</AppAlert>

    <template v-if="!success">
      <div class="field">
        <label class="field__label" for="lead-name">Имя</label>
        <input
          id="lead-name"
          v-model="values.name"
          type="text"
          class="field__input"
          :class="{ 'field__input--error': fieldErrors.name }"
          autocomplete="name"
          required
        />
        <p v-if="fieldErrors.name" class="field__error">{{ fieldErrors.name }}</p>
      </div>

      <div class="field">
        <label class="field__label" for="lead-phone">Телефон</label>
        <input
          id="lead-phone"
          v-model="values.phone"
          type="tel"
          class="field__input"
          :class="{ 'field__input--error': fieldErrors.phone }"
          autocomplete="tel"
          required
        />
        <p v-if="fieldErrors.phone" class="field__error">{{ fieldErrors.phone }}</p>
      </div>

      <div v-if="!compact" class="field">
        <label class="field__label" for="lead-email">E-mail</label>
        <input
          id="lead-email"
          v-model="values.email"
          type="email"
          class="field__input"
          :class="{ 'field__input--error': fieldErrors.email }"
          autocomplete="email"
        />
        <p v-if="fieldErrors.email" class="field__error">{{ fieldErrors.email }}</p>
      </div>

      <div class="field">
        <label class="field__label" for="lead-comment">Комментарий</label>
        <textarea
          id="lead-comment"
          v-model="values.comment"
          class="field__input field__textarea"
          rows="3"
        />
      </div>

      <label class="consent">
        <input v-model="values.consent" type="checkbox" class="consent__check" />
        <span>
          Согласен с
          <RouterLink to="/privacy" target="_blank">политикой конфиденциальности</RouterLink>
        </span>
      </label>
      <p v-if="fieldErrors.consent" class="field__error">{{ fieldErrors.consent }}</p>

      <AppButton type="submit" block :disabled="submitting">
        {{ submitting ? 'Отправка…' : submitLabel }}
      </AppButton>
    </template>
  </form>
</template>

<style scoped>
.lead-form {
  display: flex;
  flex-direction: column;
  gap: var(--space-4);
}

.field__label {
  display: block;
  margin-bottom: var(--space-2);
  color: var(--color-ink-secondary);
  font-family: var(--font-mono);
  font-size: var(--text-xs);
  font-weight: 500;
  letter-spacing: 0.04em;
  text-transform: uppercase;
}

.field__input {
  width: 100%;
  min-height: 2.75rem;
  padding: var(--space-2) var(--space-3);
  border: 1px solid var(--color-border-strong);
  border-radius: 0;
  font: inherit;
  background: var(--color-bg);
  color: var(--color-ink);
}

.field__input:focus {
  outline: none;
  border-color: var(--color-primary);
  box-shadow: var(--focus-ring);
}

.field__input--error {
  border-color: var(--color-error);
}

.field__textarea {
  min-height: 5rem;
  resize: vertical;
}

.field__error {
  margin: var(--space-1) 0 0;
  font-size: var(--text-sm);
  color: var(--color-error);
}

.consent {
  display: flex;
  gap: var(--space-3);
  align-items: flex-start;
  font-size: var(--text-xs);
  color: var(--color-ink-secondary);
  cursor: pointer;
}

.consent__check {
  margin-top: 0.2rem;
  width: 1rem;
  height: 1rem;
  accent-color: var(--color-primary);
}
</style>
