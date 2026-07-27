<script setup lang="ts">
import { onMounted, provide, ref } from 'vue'
import AppFooter from './AppFooter.vue'
import AppHeader from './AppHeader.vue'
import ContactFab from '@/components/fab/ContactFab.vue'
import { fetchMainPage } from '@/api'
import type { ContactWidget } from '@/types/main-page'

const contactWidget = ref<ContactWidget | null>(null)

provide('setContactWidget', (widget: ContactWidget | null) => {
  contactWidget.value = widget
})

onMounted(async () => {
  if (contactWidget.value) return
  try {
    const res = await fetchMainPage()
    contactWidget.value = res.data.contact_widget
  } catch {
    // FAB is optional; keep page usable without widget.
  }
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
