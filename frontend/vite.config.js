import { fileURLToPath, URL } from 'node:url'
import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'

export default defineConfig({
  plugins: [
    vue(),
  ],
  resolve: {
    alias: {
      '@': fileURLToPath(new URL('./src', import.meta.url))
    },
  },
  server: {
    proxy: {
      '/api': {
        target: 'http://localhost/IPPL_STROKE',
        changeOrigin: true,
      },
      '/IPPL_STROKE': {
        target: 'http://localhost',
        changeOrigin: true,
      },
    },
  },
})