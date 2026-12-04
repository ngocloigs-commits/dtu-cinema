import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'

// https://vitejs.dev/config/
export default defineConfig({
  plugins: [vue()],
  base: '/',
  optimizeDeps: {
    // Legacy menu assets use the local window.jQuery loaded by each layout.
    exclude: ['jquery']
  },
  build: {
    reportCompressedSize: false,
    chunkSizeWarningLimit: 5000
  }
})
