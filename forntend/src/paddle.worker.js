import * as ort from 'onnxruntime-web/wasm'
import wasm from 'onnxruntime-web/ort-wasm-simd-threaded.wasm?url'
import mjs from 'onnxruntime-web/ort-wasm-simd-threaded.mjs?url'
import { readLines } from './paddleLines'

ort.env.wasm.numThreads = 1
ort.env.wasm.wasmPaths = {
  wasm: new URL(wasm, self.location.origin).href,
  mjs: new URL(mjs, self.location.origin).href,
}

async function models() {
  const base = '/scanjo/paddle/'
  const response = await fetch(base + 'dict.txt')
  if (!response.ok) throw Error('Missing dictionary')
  const chars = ['', ...(await response.text()).trimEnd().split(/\r?\n/), ' ']
  const detector = await ort.InferenceSession.create(base + 'det.onnx')
  const reader = await ort.InferenceSession.create(base + 'rec.onnx')
  return { ort, detector, reader, chars, canvas: (w,h) => new OffscreenCanvas(w,h) }
}

let loaded
self.onmessage = async ({ data: bitmap }) => {
  try {
    loaded ??= models()
    const lines = await readLines(bitmap, await loaded)
    self.postMessage({ text: lines.map(({text, confidence}) =>
      Array.from(text, (char,i) => confidence[i] >= 0.7 ? char : '?').join('')
    ).join('\n') })
  } catch {
    self.postMessage({ error: true })
  } finally {
    bitmap.close()
  }
}
