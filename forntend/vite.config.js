import react from '@vitejs/plugin-react'
import { defineConfig } from 'vite'
import { resolve } from 'node:path'
import process from 'node:process'
import { fileURLToPath } from 'node:url'

const frontendDirectory = fileURLToPath(new URL('.', import.meta.url))
const backendUrl = process.env.LARAVEL_API_URL || 'http://127.0.0.1:8000'

export default defineConfig(({ command }) => ({
  base: command === 'build' ? '/scanjo-react/' : '/',
  plugins: [react()],
  server: {
    proxy: {
      '/api': { target: backendUrl },
      '/sanctum': { target: backendUrl },
      '/scanjo': { target: backendUrl },
    },
  },
  build: {
    outDir: resolve(frontendDirectory, '../backend/public/scanjo-react'),
    emptyOutDir: true,
    rollupOptions: {
      output: {
        entryFileNames: 'assets/app.js',
        assetFileNames: 'assets/[name][extname]',
      },
    },
  },
}))
