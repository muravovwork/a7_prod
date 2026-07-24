import { onMounted, ref } from 'vue'
import { fetchPage } from '@/api'
import { parseContactsFromHtml } from '@/utils/contacts'

const phone = ref<string | null>(null)
const email = ref<string | null>(null)
let loaded = false
let loading: Promise<void> | null = null

export function useSiteContacts() {
  async function load() {
    if (loaded) return
    if (loading) return loading
    loading = (async () => {
      try {
        const res = await fetchPage('contacts')
        const parsed = parseContactsFromHtml(res.data.content)
        phone.value = parsed.phones[0] ?? null
        email.value = parsed.emails[0] ?? null
      } catch {
        /* optional */
      } finally {
        loaded = true
        loading = null
      }
    })()
    return loading
  }

  onMounted(() => {
    void load()
  })

  return { phone, email, load }
}
