import { fileURLToPath, URL } from 'node:url'
import { readFileSync } from 'node:fs'
import vue from '@vitejs/plugin-vue'
import ui from '@nuxt/ui/vite'
import { defineConfig } from 'vite'
import { VitePWA } from 'vite-plugin-pwa'

export default defineConfig(({ command }) => ({
  plugins: [
    vue(),
    ui(),
    VitePWA({
      registerType: 'autoUpdate',
      includeAssets: ['logo.svg', 'favicon.ico', 'apple-touch-icon-180x180.png'],
      manifest: {
        name: 'Cortex — система управления',
        short_name: 'Cortex',
        description: 'Рабочая система Cortex',
        lang: 'ru',
        display: 'standalone',
        start_url: '/',
        scope: '/',
        background_color: '#f4f6f5',
        theme_color: '#1c2925',
        icons: [
          { src: '/pwa-192x192.png', sizes: '192x192', type: 'image/png' },
          { src: '/pwa-512x512.png', sizes: '512x512', type: 'image/png' },
          { src: '/maskable-icon-512x512.png', sizes: '512x512', type: 'image/png', purpose: 'maskable' }
        ]
      },
      workbox: {
        navigateFallback: '/index.html',
        navigateFallbackDenylist: [/^\/api(?:\/|$)/]
      }
    })
  ],
  resolve: {
    alias: {
      '@': fileURLToPath(new URL('./src', import.meta.url))
    }
  },
  server: command === 'serve' ? {
    host: 'cortex.local',
    port: 3000,
    strictPort: true,
    https: {
      cert: readFileSync(fileURLToPath(new URL('../infra/traefik/certs/cortex.local.pem', import.meta.url))),
      key: readFileSync(fileURLToPath(new URL('../infra/traefik/certs/cortex.local-key.pem', import.meta.url)))
    }
  } : undefined
}))
