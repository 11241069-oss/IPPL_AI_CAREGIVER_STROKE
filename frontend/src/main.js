import { createApp } from 'vue'
import App from './App.vue'
import router from './router'

import Lenis from 'lenis'
import 'lenis/dist/lenis.css'

// Pastikan semua request API di seluruh halaman mengirim cookie sesi di Safari iOS
const originalFetch = window.fetch
window.fetch = function (resource, init = {}) {
  const url = typeof resource === 'string' ? resource : (resource && resource.url) || ''
  if (url.startsWith('/') || url.startsWith(window.location.origin)) {
    init = { credentials: 'same-origin', ...init }
  }
  return originalFetch.call(this, resource, init)
}

const lenis = new Lenis({
  duration: 1.2,
  smoothWheel: true,
  autoRaf: true
})

const app = createApp(App)

app.use(router)
app.mount('#app')