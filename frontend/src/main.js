
import { createApp } from 'vue'
import App from './App.vue'
import router from './router'

import Lenis from 'lenis'
import 'lenis/dist/lenis.css'

const lenis = new Lenis({
  duration: 1.2,
  smoothWheel: true,
  autoRaf: true
})

const app = createApp(App)

app.use(router)
app.mount('#app')
