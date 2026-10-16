import { createPinia } from 'pinia'
import { createApp } from 'vue'
import ui from '@nuxt/ui/vue-plugin'
import { registerSW } from 'virtual:pwa-register'
import App from './App.vue'
import { createAppRouter } from './app/router'
import { client } from './shared/api/bootstrap'
import { provideApiClient } from '@/shared/api'
import { log } from './shared/lib/devLogger'
import './shared/styles/tailwind.css'
import './shared/styles/main.scss'

const app = createApp(App)
const pinia = createPinia()
const router = createAppRouter(pinia, client)

app.use(pinia)
provideApiClient(app, client)
app.use(router)
app.use(ui)
app.mount('#app')

registerSW({ immediate: true })
log.info('Интерфейс Cortex запущен')
