import { copyFileSync, mkdirSync } from 'node:fs'
import react from '@vitejs/plugin-react'
import { defineConfig, loadEnv } from 'vite'
import { resolve } from 'node:path'
import process from 'node:process'
import { fileURLToPath } from 'node:url'

const frontendDirectory = fileURLToPath(new URL('.', import.meta.url))
export default defineConfig(({ mode }) => {
  // Tesseract requests both trained models from a single same-origin directory.
  const models = resolve(frontendDirectory, 'public/scanjo/ocr')
  mkdirSync(models, { recursive: true })
  for (const code of ['eng', 'ara']) {
    const file = code + '.traineddata.gz'
    copyFileSync(resolve(frontendDirectory, 'node_modules/@tesseract.js-data', code, '4.0.0_best_int', file), resolve(models, file))
  }
  const env = loadEnv(mode, frontendDirectory, '')
  const backendUrl = env.LARAVEL_API_URL || process.env.LARAVEL_API_URL || 'http://127.0.0.1:8000'

  return {
    base: '/',
    plugins: [react()],
    optimizeDeps: { include: ['tesseract.js', 'pdfjs-dist'] },
    worker: { format: 'es' },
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
