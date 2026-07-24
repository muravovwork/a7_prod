<script setup lang="ts">
import { provide, ref } from 'vue'
import AppFooter from './AppFooter.vue'
import AppHeader from './AppHeader.vue'
import ContactFab from '@/components/fab/ContactFab.vue'
import type { ContactWidget } from '@/types/main-page'

const contactWidget = ref<ContactWidget | null>(null)

provide('setContactWidget', (widget: ContactWidget | null) => {
  contactWidget.value = widget
})
</script>

<template>
  <div class="app-shell">
    <AppHeader />
    <main class="app-main">
      <slot />
    </main>
    <AppFooter />
    <ContactFab :widget="contactWidget" />
  </div>
</template>

<style scoped>
.app-shell {
  display: flex;
  flex-direction: column;
  min-height: 100dvh;
}

.app-main {
  flex: 1;
}
</style>
