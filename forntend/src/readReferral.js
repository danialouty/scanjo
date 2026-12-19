import { createWorker, PSM } from 'tesseract.js'
import workerPath from 'tesseract.js/dist/worker.min.js?url'
import core from 'tesseract.js-core/tesseract-core-lstm.wasm.js?url'

function startReader() {
  return new Promise((resolve, reject) => {
    const timer = setTimeout(() => reject(Error('Reader timeout')), 45000)
    createWorker('eng+ara', 1, {
      workerPath, corePath: core.split('?')[0], langPath: '/scanjo/ocr',
      cacheMethod: 'none', errorHandler: reject,
    }).then(resolve, reject).finally(() => clearTimeout(timer))
  })
}
export async function readReferral(file) {
  let worker, paddle
  async function scanLines(image) {
    paddle ??= new Worker(new URL('./paddle.worker.js', import.meta.url), { type: 'module' })
    const bitmap = await createImageBitmap(image)
    return new Promise((resolve, reject) => {
      const timer = setTimeout(() => reject(Error('Line reader timeout')), 60000)
      paddle.onerror = () => {
        clearTimeout(timer)
        reject(Error('Line reader unavailable'))
      }
      paddle.onmessage = ({ data }) => {
        clearTimeout(timer)
        if (data.error) reject(Error('Line reader unavailable'))
        else resolve(data.text)
      }
      paddle.postMessage(bitmap, [bitmap])
    })
  }
  async function recognize(image) {
    let lines = ''
    try {
      lines = await scanLines(image)
    } catch {
      paddle?.terminate()
      paddle = null
    }
    // Retain the bilingual reader for printed Arabic and English.
    try {
      if (!worker) {
        worker = await startReader()
        await worker.setParameters({ tessedit_pageseg_mode: PSM.SPARSE_TEXT })
      }
      const { data } = await worker.recognize(image)
      if (data.confidence >= 60) return lines + '\n' + data.text
    } catch {
      if (!lines) throw Error('Reader unavailable')
    }
    if (!lines.trim()) throw Error('Unclear')
    return lines
  }
  try {
    if (file.type !== 'application/pdf' && !/\.pdf$/i.test(file.name)) return await recognize(file)
    return (await renderPages(file, recognize)).join('\n')
  } finally {
    paddle?.terminate()
    await worker?.terminate()
  }
}

async function renderPages(file, processPage) {
  let pdf
  try {
    const pdfjs = await import('pdfjs-dist')
    pdfjs.GlobalWorkerOptions.workerSrc = (await import('pdfjs-dist/build/pdf.worker.min.mjs?url')).default
    pdf = await pdfjs.getDocument({ data: await file.arrayBuffer(), isEvalSupported: false }).promise
    if (pdf.numPages > 5) throw Error('Too many pages')
    const pages = []
    for (let i = 1; i <= pdf.numPages; i++) {
      const page = await pdf.getPage(i)
      const bounds = page.getViewport({ scale: 1 })
      const viewport = page.getViewport({ scale: 2200 / Math.max(bounds.width, bounds.height) })
      const canvas = document.createElement('canvas')
      canvas.width = viewport.width
      canvas.height = viewport.height
      await page.render({ canvasContext: canvas.getContext('2d'), viewport }).promise
      pages.push(await processPage(canvas))
    }
    return pages
  } finally {

    await pdf?.destroy()
  }
}
