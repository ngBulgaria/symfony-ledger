import react from '@vitejs/plugin-react'
import { defineConfig } from 'vite'

// https://vite.dev/config/
export default defineConfig({
  plugins: [react()],
  server: {
    // Fail if 5173 is taken: compose.yaml publishes exactly this port.
    strictPort: true,
    proxy: {
      // The browser only talks to Vite, so there is one origin: session cookies work without CORS.
      // "php" is the Compose service name.
      '/api': { target: 'http://php:8080' },
    },
  },
})
