import { createApp } from 'vue'
import App from './App.vue'
import router from './router'
import '@/styles/base.css'
import '@/styles/motion.css'

if ('scrollRestoration' in history) {
  history.scrollRestoration = 'manual'
}

window.scrollTo({ top: 0, left: 0, behavior: 'auto' })

const app = createApp(App)

app.use(router)
app.mount('#app')

router.isReady().then(() => {
  window.scrollTo({ top: 0, left: 0, behavior: 'auto' })
})

window.addEventListener(
  'load',
  () => {
    window.scrollTo({ top: 0, left: 0, behavior: 'auto' })
  },
  { once: true },
)

if ('serviceWorker' in navigator && import.meta.env.PROD) {
  window.addEventListener('load', () => {
    navigator.serviceWorker
      .register('/sw.js')
      .then((reg) => reg.update())
      .catch(() => undefined)
  })
}
