<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import { onClickOutside } from '@vueuse/core'
import { useSiteContacts } from '@/composables/useSiteContacts'

const route = useRoute()
const menuOpen = ref(false)
const scrolled = ref(false)
const navRef = ref<HTMLElement | null>(null)
const { phone } = useSiteContacts()
const isHome = computed(() => route.name === 'home')
const isOverHero = computed(() => isHome.value && !scrolled.value)

onClickOutside(navRef, () => {
  menuOpen.value = false
})

const links = [
  { to: '/catalog', label: 'Каталог' },
  { to: '/news', label: 'Новости' },
  { to: '/about', label: 'О компании' },
  { to: '/contacts', label: 'Контакты' },
]

function isActive(path: string) {
  if (path === '/catalog') {
    return route.path === '/catalog' || route.name === 'property'
  }
  return route.path === path || route.path.startsWith(`${path}/`)
}

function closeMenu() {
  menuOpen.value = false
}

function updateScrolledState() {
  scrolled.value = window.scrollY > 24
}

onMounted(() => {
  updateScrolledState()
  window.addEventListener('scroll', updateScrolledState, { passive: true })
})

onBeforeUnmount(() => {
  window.removeEventListener('scroll', updateScrolledState)
})

watch(menuOpen, (open) => {
  document.body.classList.toggle('menu-open', open)
})

watch(
  () => route.fullPath,
  () => {
    closeMenu()
    updateScrolledState()
  },
)
</script>

<template>
  <header
    class="header"
    :class="{
      'header--home': isHome,
      'header--over-hero': isOverHero,
      'header--scrolled': isHome && scrolled,
    }"
  >
    <div class="container header__inner">
      <RouterLink to="/" class="header__logo" @click="closeMenu">
        <img
          class="header__logo-mark"
          src="/brand/a7-logo-dark.png"
          alt="А7"
          width="300"
          height="300"
        />
        <span class="header__logo-text">Коммерческая аренда</span>
      </RouterLink>

      <a
        v-if="phone"
        :href="`tel:${phone.replace(/\s/g, '')}`"
        class="header__phone"
      >
        {{ phone }}
      </a>

      <button
        type="button"
        class="header__burger"
        :aria-expanded="menuOpen"
        aria-controls="main-nav"
        aria-label="Открыть меню"
        @click="menuOpen = !menuOpen"
      >
        <span class="sr-only">Меню</span>
        <span class="header__burger-bar" />
        <span class="header__burger-bar" />
      </button>

      <nav
        id="main-nav"
        ref="navRef"
        class="header__nav"
        :class="{ 'header__nav--open': menuOpen }"
      >
        <RouterLink
          v-for="link in links"
          :key="link.to"
          :to="link.to"
          class="header__link"
          :class="{ 'header__link--active': isActive(link.to) }"
          @click="closeMenu"
        >
          {{ link.label }}
        </RouterLink>
        <RouterLink to="/contacts" class="header__cta" @click="closeMenu">
          Обратная связь
        </RouterLink>
      </nav>
    </div>
  </header>
</template>

<style scoped>
.header {
  position: sticky;
  top: 0;
  z-index: var(--z-sticky);
  height: var(--header-h);
  background: var(--color-bg);
  backdrop-filter: none;
  border-bottom: 1px solid var(--color-border);
  transition:
    background-color var(--duration-normal) var(--ease-out),
    border-color var(--duration-normal) var(--ease-out),
    box-shadow var(--duration-normal) var(--ease-out);
}

.header--home {
  position: fixed;
  width: 100%;
}

.header--over-hero {
  background: transparent;
  border-bottom-color: transparent;
}

.header--scrolled {
  box-shadow: var(--shadow-sm);
}

.header--over-hero .header__logo-mark {
  filter: invert(1);
}

.header--over-hero .header__logo-text,
.header--over-hero .header__phone,
.header--over-hero .header__link {
  color: var(--color-on-primary);
}

.header--over-hero .header__link--active,
.header--over-hero .header__link:hover {
  background: oklch(1 0 0 / 0.12);
  color: var(--color-on-primary);
}

.header--over-hero .header__cta {
  border: 1px solid oklch(1 0 0 / 0.6);
  background: transparent;
}

.header--over-hero .header__burger {
  border-color: oklch(1 0 0 / 0.5);
  background: transparent;
}

.header--over-hero .header__burger-bar {
  background: var(--color-on-primary);
}

.header__inner {
  display: flex;
  align-items: center;
  justify-content: space-between;
  height: 100%;
  gap: var(--space-3);
}

.header__logo {
  display: flex;
  align-items: center;
  gap: var(--space-3);
  text-decoration: none;
  color: inherit;
  flex-shrink: 0;
}

.header__logo-mark {
  width: 2.25rem;
  height: 2.25rem;
  object-fit: contain;
}

.header__logo-text {
  font-size: var(--text-xs);
  font-weight: 600;
  letter-spacing: 0.04em;
  text-transform: uppercase;
  color: var(--color-ink);
  line-height: 1.2;
}

.header__phone {
  display: none;
  font-weight: 600;
  font-size: var(--text-sm);
  color: var(--color-ink);
  text-decoration: none;
  white-space: nowrap;
}

.header__phone:hover {
  color: var(--color-primary);
}

.header__burger {
  display: flex;
  flex-direction: column;
  justify-content: center;
  gap: 5px;
  width: 2.75rem;
  height: 2.75rem;
  padding: 0;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-sm);
  background: var(--color-bg);
  cursor: pointer;
  margin-left: auto;
}

.header__burger-bar {
  display: block;
  width: 1.1rem;
  height: 2px;
  margin-inline: auto;
  background: var(--color-ink);
}

.header__nav {
  display: none;
  flex-direction: column;
  gap: var(--space-2);
  position: absolute;
  top: calc(var(--header-h) - 1px);
  left: 0;
  right: 0;
  padding: var(--space-4);
  background: var(--color-bg);
  border-bottom: 1px solid var(--color-border);
  box-shadow: var(--shadow-md);
}

.header__nav--open {
  display: flex;
}

.header__link {
  padding: var(--space-3) var(--space-4);
  border-radius: var(--radius-sm);
  text-decoration: none;
  font-weight: 500;
  color: var(--color-ink-secondary);
}

.header__link--active,
.header__link:hover {
  color: var(--color-primary);
  background: var(--color-surface);
}

.header__cta {
  margin-top: var(--space-2);
  padding: var(--space-3) var(--space-4);
  border-radius: 0;
  background: var(--color-ink);
  color: var(--color-on-primary);
  text-align: center;
  text-decoration: none;
  font-weight: 600;
  font-size: var(--text-sm);
}

@media (min-width: 768px) {
  .header__burger {
    display: none;
  }

  .header__phone {
    display: block;
    margin-left: auto;
  }

  .header__nav {
    display: flex;
    flex-direction: row;
    align-items: center;
    position: static;
    padding: 0;
    background: transparent;
    border: none;
    box-shadow: none;
    gap: var(--space-1);
    margin-left: var(--space-4);
  }

  .header__link {
    padding: var(--space-2) var(--space-3);
  }

  .header__cta {
    margin-top: 0;
    margin-left: var(--space-2);
  }

  .header__logo-text {
    display: inline;
  }
}

@media (max-width: 480px) {
  .header__logo-text,
  .header__phone {
    display: none;
  }
}

@media (max-width: 767px) {
  .header--over-hero .header__nav {
    background: var(--color-ink);
    border-bottom-color: oklch(1 0 0 / 0.18);
  }
}
</style>
