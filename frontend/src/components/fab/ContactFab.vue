<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import type { ContactWidget } from '@/types/main-page'
import { mediaUrl } from '@/utils/media'

const props = defineProps<{
  widget: ContactWidget | null
}>()

const open = ref(false)
const rootRef = ref<HTMLElement | null>(null)

const visible = computed(
  () => Boolean(props.widget?.photo_path && props.widget?.name),
)

const photo = computed(() => mediaUrl(props.widget?.photo_path ?? null))

const message = computed(
  () =>
    props.widget?.message?.trim() ||
    'Получить консультацию от эксперта компании',
)

const phoneHref = computed(() => {
  const phone = props.widget?.phone?.trim()
  if (!phone) return null
  const digits = phone.replace(/[^\d+]/g, '')
  return digits ? `tel:${digits}` : null
})

const hasChannels = computed(
  () =>
    Boolean(props.widget?.whatsapp_url) ||
    Boolean(props.widget?.telegram_url) ||
    Boolean(phoneHref.value),
)

function toggle() {
  open.value = !open.value
}

function close() {
  open.value = false
}

function onDocClick(event: MouseEvent) {
  if (!open.value || !rootRef.value) return
  if (!rootRef.value.contains(event.target as Node)) {
    close()
  }
}

function onKeydown(event: KeyboardEvent) {
  if (event.key === 'Escape') close()
}

watch(open, (isOpen) => {
  if (isOpen) {
    document.addEventListener('click', onDocClick)
    document.addEventListener('keydown', onKeydown)
  } else {
    document.removeEventListener('click', onDocClick)
    document.removeEventListener('keydown', onKeydown)
  }
})

onMounted(() => {
  // noop — listeners managed by watch
})

onBeforeUnmount(() => {
  document.removeEventListener('click', onDocClick)
  document.removeEventListener('keydown', onKeydown)
})
</script>

<template>
  <div v-if="visible && widget" ref="rootRef" class="fab-root">
    <Transition name="fab-card">
      <div
        v-if="open"
        class="fab-card"
        role="dialog"
        aria-modal="true"
        :aria-label="`Контакт: ${widget.name}`"
      >
        <button type="button" class="fab-card__close" aria-label="Закрыть" @click="close">
          ×
        </button>

        <div class="fab-card__avatar">
          <img v-if="photo" :src="photo" :alt="widget.name" width="72" height="72" />
        </div>

        <p class="fab-card__name">{{ widget.name }}</p>
        <p v-if="widget.subtitle" class="fab-card__role">{{ widget.subtitle }}</p>
        <p class="fab-card__message">{{ message }}</p>

        <div v-if="hasChannels" class="fab-card__channels">
          <a
            v-if="widget.whatsapp_url"
            class="fab-channel fab-channel--wa"
            :href="widget.whatsapp_url"
            target="_blank"
            rel="noopener noreferrer"
            aria-label="WhatsApp"
          >
            <svg viewBox="0 0 24 24" aria-hidden="true">
              <path
                fill="currentColor"
                d="M17.47 14.38c-.3-.15-1.77-.87-2.04-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.95 1.17-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.62-.92-2.22-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.8.37-.27.3-1.05 1.02-1.05 2.5s1.08 2.9 1.23 3.1c.15.2 2.12 3.24 5.14 4.54.72.31 1.28.5 1.72.64.72.23 1.38.2 1.9.12.58-.09 1.77-.72 2.02-1.42.25-.7.25-1.3.17-1.42-.07-.12-.27-.2-.57-.35Z"
              />
              <path
                fill="currentColor"
                d="M12.04 2C6.5 2 2.02 6.48 2.02 12c0 1.77.46 3.45 1.28 4.91L2 22l5.23-1.37A9.96 9.96 0 0 0 12.04 22C17.56 22 22 17.52 22 12S17.56 2 12.04 2Zm0 18.15c-1.6 0-3.09-.43-4.38-1.18l-.31-.18-3.1.81.83-3.02-.2-.33a8.12 8.12 0 0 1-1.24-4.25c0-4.5 3.66-8.15 8.16-8.15 4.5 0 8.15 3.65 8.15 8.15 0 4.49-3.65 8.15-8.15 8.15Z"
              />
            </svg>
          </a>

          <a
            v-if="widget.telegram_url"
            class="fab-channel fab-channel--tg"
            :href="widget.telegram_url"
            target="_blank"
            rel="noopener noreferrer"
            aria-label="Telegram"
          >
            <svg viewBox="0 0 24 24" aria-hidden="true">
              <path
                fill="currentColor"
                d="M21.9 4.5 2.7 11.9c-1.3.5-1.3 1.2-.2 1.5l4.9 1.5 1.9 5.8c.2.7.4.9 1 .9.6 0 .9-.3 1.2-.6l2.9-2.8 5.9 4.4c1.1.6 1.9.3 2.2-1l3.9-18.4c.4-1.6-.6-2.3-1.7-1.8ZM8.7 14.7l9.9-6.2c.5-.3 1-.1.6.2l-8 7.2-.3 3.4-1.7-4.6Z"
              />
            </svg>
          </a>

          <a
            v-if="phoneHref"
            class="fab-channel fab-channel--phone"
            :href="phoneHref"
            aria-label="Позвонить"
          >
            <svg viewBox="0 0 24 24" aria-hidden="true">
              <path
                fill="currentColor"
                d="M6.6 10.8c1.4 2.8 3.8 5.1 6.6 6.6l2.2-2.2c.3-.3.7-.4 1.1-.2 1.2.4 2.5.6 3.8.6.6 0 1 .4 1 1V20c0 .6-.4 1-1 1C10.6 21 3 13.4 3 4c0-.6.4-1 1-1h3.5c.6 0 1 .4 1 1 0 1.3.2 2.6.6 3.8.1.4 0 .8-.3 1.1l-2.2 2.2Z"
              />
            </svg>
          </a>
        </div>
      </div>
    </Transition>

    <button
      type="button"
      class="fab"
      :aria-expanded="open"
      aria-label="Связаться с консультантом"
      @click.stop="toggle"
    >
      <img v-if="photo" :src="photo" :alt="widget.name" width="88" height="88" />
    </button>
  </div>
</template>

<style scoped>
.fab-root {
  position: fixed;
  right: 3.25rem;
  bottom: 3.75rem;
  z-index: var(--z-fab);
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: var(--space-4);
}

.fab {
  width: 5.5rem;
  height: 5.5rem;
  padding: 0;
  border: 1.5px solid var(--color-primary);
  border-radius: 50%;
  overflow: hidden;
  cursor: pointer;
  background: var(--color-surface-raised);
  box-shadow: 0 0 0 0 oklch(0.16 0.01 250 / 0.22);
  animation: fab-pulse 2.4s var(--ease-out) infinite;
  transition: transform var(--duration-normal) var(--ease-spring);
}

.fab img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
}

.fab-root:has(.fab-card) .fab {
  transform: scale(0.92);
  animation: none;
  box-shadow: var(--shadow-sm);
}

@media (hover: hover) and (pointer: fine) {
  .fab:hover {
    transform: scale(1.05);
  }

  .fab-root:has(.fab-card) .fab:hover {
    transform: scale(0.96);
  }
}

.fab:active {
  transform: scale(0.97);
}

.fab-card {
  position: relative;
  width: min(18.5rem, calc(100vw - 2.5rem));
  padding: var(--space-5);
  padding-top: 3.25rem;
  background: var(--color-surface-raised);
  border: 1px solid var(--color-border);
  box-shadow: var(--shadow-md);
  text-align: center;
  transform-origin: bottom right;
  will-change: transform, opacity;
}

.fab-card__avatar {
  position: absolute;
  top: -1.5rem;
  left: var(--space-5);
  width: 4.25rem;
  height: 4.25rem;
  border: 1.5px solid var(--color-primary);
  border-radius: 50%;
  overflow: hidden;
  background: var(--color-surface);
  box-shadow: var(--shadow-sm);
}

.fab-card__close {
  position: absolute;
  top: var(--space-2);
  right: var(--space-2);
  z-index: 1;
  width: 2rem;
  height: 2rem;
  border: none;
  background: transparent;
  color: var(--color-ink);
  font-size: 1.35rem;
  line-height: 1;
  cursor: pointer;
}

.fab-card__avatar img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
}

.fab-card__name {
  margin: 0;
  font-size: var(--text-2xl);
  font-weight: 600;
  letter-spacing: -0.03em;
  line-height: 1.1;
}

.fab-card__role {
  margin: var(--space-1) 0 0;
  color: var(--color-muted);
  font-size: var(--text-sm);
}

.fab-card__message {
  margin: var(--space-4) 0 0;
  color: var(--color-ink-secondary);
  font-size: var(--text-sm);
  line-height: 1.45;
}

.fab-card__channels {
  display: flex;
  justify-content: center;
  gap: var(--space-3);
  margin-top: var(--space-5);
}

.fab-channel {
  display: grid;
  place-items: center;
  width: 3rem;
  height: 3rem;
  border-radius: var(--radius-sm);
  color: #fff;
  text-decoration: none;
  transition:
    filter var(--duration-fast) var(--ease-out),
    transform var(--duration-fast) var(--ease-out);
}

.fab-channel svg {
  width: 1.35rem;
  height: 1.35rem;
}

.fab-channel:hover {
  filter: brightness(0.92);
  transform: translateY(-2px);
}

.fab-channel--wa {
  background: #25d366;
}

.fab-channel--tg {
  background: #2aabee;
}

.fab-channel--phone {
  background: var(--color-primary);
}

/* Open / close */
.fab-card-enter-active {
  transition:
    opacity 0.28s var(--ease-out),
    transform 0.38s var(--ease-spring);
}

.fab-card-leave-active {
  transition:
    opacity 0.18s var(--ease-out),
    transform 0.22s var(--ease-out);
}

.fab-card-enter-from {
  opacity: 0;
  transform: translateY(1rem) scale(0.84);
}

.fab-card-leave-to {
  opacity: 0;
  transform: translateY(0.65rem) scale(0.92);
}

.fab-card-enter-active .fab-card__avatar,
.fab-card-enter-active .fab-card__name,
.fab-card-enter-active .fab-card__role,
.fab-card-enter-active .fab-card__message,
.fab-card-enter-active .fab-channel {
  animation: fab-rise 0.42s var(--ease-spring) both;
}

.fab-card-enter-active .fab-card__avatar {
  animation-delay: 0.04s;
}

.fab-card-enter-active .fab-card__name {
  animation-delay: 0.1s;
}

.fab-card-enter-active .fab-card__role {
  animation-delay: 0.14s;
}

.fab-card-enter-active .fab-card__message {
  animation-delay: 0.18s;
}

.fab-card-enter-active .fab-channel:nth-child(1) {
  animation-delay: 0.24s;
}

.fab-card-enter-active .fab-channel:nth-child(2) {
  animation-delay: 0.3s;
}

.fab-card-enter-active .fab-channel:nth-child(3) {
  animation-delay: 0.36s;
}

@keyframes fab-rise {
  from {
    opacity: 0;
    transform: translateY(10px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

@keyframes fab-pulse {
  0% {
    box-shadow:
      0 4px 14px oklch(0.16 0.01 250 / 0.12),
      0 0 0 0 oklch(0.16 0.01 250 / 0.2);
  }
  55% {
    box-shadow:
      0 4px 14px oklch(0.16 0.01 250 / 0.12),
      0 0 0 10px oklch(0.16 0.01 250 / 0);
  }
  100% {
    box-shadow:
      0 4px 14px oklch(0.16 0.01 250 / 0.12),
      0 0 0 0 oklch(0.16 0.01 250 / 0);
  }
}

@media (max-width: 959px) {
  .fab-root {
    bottom: 5.25rem;
    right: 2.5rem;
  }

  .fab {
    width: 5rem;
    height: 5rem;
  }
}

@media (min-width: 960px) {
  .fab-root {
    bottom: 3.5rem;
    right: 3.5rem;
  }
}

@media (prefers-reduced-motion: reduce) {
  .fab,
  .fab-card-enter-active,
  .fab-card-leave-active,
  .fab-card-enter-active .fab-card__avatar,
  .fab-card-enter-active .fab-card__name,
  .fab-card-enter-active .fab-card__role,
  .fab-card-enter-active .fab-card__message,
  .fab-card-enter-active .fab-channel {
    transition: none;
    animation: none;
  }

  .fab {
    box-shadow: var(--shadow-sm);
  }
}
</style>
