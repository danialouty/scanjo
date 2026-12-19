import react from '@vitejs/plugin-react'
import { defineConfig, loadEnv } from 'vite'
import { resolve } from 'node:path'
import process from 'node:process'
import { fileURLToPath } from 'node:url'

const frontendDirectory = fileURLToPath(new URL('.', import.meta.url))
export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, frontendDirectory, '')
  const backendUrl = env.LARAVEL_API_URL || process.env.LARAVEL_API_URL || 'http://127.0.0.1:8000'

  return {
    base: '/',
    plugins: [react()],
    server: {
      host: 'localhost',
      port: 5173,
      strictPort: true,
      proxy: {
        '/api': { target: backendUrl },
        '/sanctum': { target: backendUrl },
        '/dashboard': { target: backendUrl },
        '/forgot-password': { target: backendUrl },
        '/reset-password': { target: backendUrl },
      },
    },
    build: {
      outDir: resolve(frontendDirectory, 'dist'),
      emptyOutDir: true,
    },
  }
})
