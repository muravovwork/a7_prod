<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { fetchPage } from '@/api'
import { parseContactsFromHtml } from '@/utils/contacts'

const phones = ref<string[]>([])
const emails = ref<string[]>([])
const year = new Date().getFullYear()

onMounted(async () => {
  try {
    const res = await fetchPage('contacts')
    const parsed = parseContactsFromHtml(res.data.content)
    phones.value = parsed.phones
    emails.value = parsed.emails
  } catch {
    /* footer works without contacts */
  }
})
</script>

<template>
  <footer class="footer">
    <div class="container footer__grid">
      <div class="footer__brand">
        <RouterLink to="/" class="footer__logo">
          <img src="/brand/a7-logo-light.png" alt="А7" width="300" height="234" />
        </RouterLink>
        <p class="footer__tagline">Аренда коммерческой недвижимости</p>
      </div>

      <nav class="footer__nav" aria-label="Навигация в подвале">
        <RouterLink to="/catalog">Каталог</RouterLink>
        <RouterLink to="/news">Новости</RouterLink>
        <RouterLink to="/about">О компании</RouterLink>
        <RouterLink to="/contacts">Контакты</RouterLink>
        <RouterLink to="/privacy">Политика конфиденциальности</RouterLink>
      </nav>

      <div class="footer__contacts">
        <p v-if="phones.length" class="footer__line">
          <span class="footer__label">Телефон</span>
          <a v-for="phone in phones" :key="phone" :href="`tel:${phone.replace(/\s/g, '')}`">
            {{ phone }}
          </a>
        </p>
        <p v-if="emails.length" class="footer__line">
          <span class="footer__label">E-mail</span>
          <a v-for="email in emails" :key="email" :href="`mailto:${email}`">{{ email }}</a>
        </p>
      </div>
    </div>
    <div class="container footer__bottom">
      <small>© {{ year }} A7. Все права защищены.</small>
    </div>
  </footer>
</template>

<style scoped>
.footer {
  margin-top: auto;
  padding-top: var(--space-12);
  background: var(--color-ink);
  border-top: 0;
  color: oklch(0.9 0.006 250);
}

.footer__grid {
  display: grid;
  gap: var(--space-8);
  padding-bottom: var(--space-8);
}

.footer__logo {
  display: block;
  width: 3rem;
  height: 3rem;
  text-decoration: none;
}

.footer__logo img {
  width: 100%;
  height: 100%;
  object-fit: contain;
}

.footer__tagline {
  margin-top: var(--space-2);
  font-size: var(--text-sm);
  color: oklch(0.7 0.012 250);
}

.footer__nav {
  display: flex;
  flex-direction: column;
  gap: var(--space-2);
}

.footer__nav a {
  text-decoration: none;
  color: oklch(0.9 0.006 250);
  font-size: var(--text-sm);
}

.footer__nav a:hover {
  color: var(--color-accent);
}

.footer__contacts {
  display: flex;
  flex-direction: column;
  gap: var(--space-3);
}

.footer__line {
  display: flex;
  flex-direction: column;
  gap: var(--space-1);
  margin: 0;
  font-size: var(--text-sm);
}

.footer__label {
  font-size: var(--text-xs);
  text-transform: uppercase;
  letter-spacing: 0.06em;
  color: oklch(0.64 0.014 250);
}

.footer__bottom {
  padding-block: var(--space-4);
  border-top: 1px solid oklch(1 0 0 / 0.16);
  color: oklch(0.64 0.014 250);
  font-size: var(--text-sm);
}

@media (min-width: 768px) {
  .footer__grid {
    grid-template-columns: 1.2fr 1fr 1fr;
    align-items: start;
  }
}
</style>
