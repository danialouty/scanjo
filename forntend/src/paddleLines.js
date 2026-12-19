// Connected components of Paddle's text probability map, expanded to include ascenders.
export function lineBoxes(scores, width, height, threshold = 0.3) {
  const seen = new Uint8Array(scores.length)
  const queue = new Int32Array(scores.length)
  const boxes = []
  for (let i = 0; i < scores.length; i++) {
    if (seen[i] || scores[i] < threshold) continue
    let left = width, right = 0, top = height, bottom = 0, count = 1, sum = 0
    queue[0] = i
    seen[i] = 1
    for (let j = 0; j < count; j++) {
      const pos = queue[j], x = pos % width, y = Math.floor(pos / width)
      sum += scores[pos]
      left = Math.min(left, x)
      right = Math.max(right, x)
      top = Math.min(top, y)
      bottom = Math.max(bottom, y)
      for (const next of [pos-1, pos+1, pos-width, pos+width]) {
        if (next < 0 || next >= scores.length || seen[next] || scores[next] < threshold) continue
        if (Math.abs(next % width - x) > 1) continue
        queue[count++] = next
        seen[next] = 1
      }
    }
    const w = right-left+1, h = bottom-top+1
    if (count < 18 || sum/count < 0.48 || w < 8 || h < 3 || w < h) continue
    const pad = Math.round(0.85 * w*h/(w+h))
    const x = Math.max(0,left-pad), y = Math.max(0,top-pad)
    boxes.push({ x, y, w: Math.min(width,right+pad+1)-x, h: Math.min(height,bottom+pad+1)-y, area: count })
  }
  return boxes.sort((a,b) => b.area-a.area).slice(0,80)
}

export function decode(output, chars) {
  const n = output.dims.at(-1)
  let last = -1, text = ''
  const confidence = []
  for (let i=0; i<output.data.length; i+=n) {
    const row = output.data.subarray(i,i+n)
    const score = Math.max(...row)
    const index = row.indexOf(score)
    if (index && index !== last) {
      text += chars[index] ?? ' '
      confidence.push(score)
    }
    last = index
  }
  return { text, confidence }
}

export async function readLines(image, { ort, detector, reader, chars, canvas }) {
  const scale = Math.min(2, 960/Math.max(image.width,image.height))
  const dim = size => Math.max(32,Math.round(size*scale/32)*32)
  const width = dim(image.width), height = dim(image.height)
  function pixels(w,h,x,y,sw,sh) {
    const ctx = canvas(w,h).getContext('2d', {willReadFrequently:true})
    ctx.fillStyle = 'white'
    ctx.fillRect(0,0,w,h)
    ctx.drawImage(image,x,y,sw,sh,0,0,w,h)
    return ctx.getImageData(0,0,w,h).data
  }
  async function run(model, data, w,h) {
    const input = new ort.Tensor('float32', data, [1,3,h,w])
    const out = await model.run({[model.inputNames[0]]:input})
    return out[model.outputNames[0]]
  }
  const rgb = pixels(width,height,0,0,image.width,image.height)
  const size = width*height, input = new Float32Array(size*3)
  for (let c=0;c<3;c++) {
    const mean = [0.485,0.456,0.406][c], std = [0.229,0.224,0.225][c]
    for (let i=0;i<size;i++) input[c*size+i]=(rgb[4*i+2-c]/255-mean)/std
  }
  const map = await run(detector,input,width,height)
  const [, , mh, mw] = map.dims
  const lines = []
  for (const box of lineBoxes(map.data,mw,mh)) {
    const sx = image.width/mw, sy = image.height/mh
    const w = Math.min(1024,Math.round(48*box.w*sx/(box.h*sy)))
    const rgba = pixels(w,48,box.x*sx,box.y*sy,box.w*sx,box.h*sy)
    const channel = new Float32Array(w*48*3)
    let min = 255, max = 0
    for(let i=0;i<w*48;i++) {
      const gray = (rgba[i*4]+2*rgba[i*4+1]+rgba[i*4+2])/4
      min = Math.min(min,gray)
      max = Math.max(max,gray)
      channel[i]=gray
    }
    if (max-min<20) continue
    for(let i=0;i<w*48;i++) channel[i]=2*(channel[i]-min)/(max-min)-1
    channel.copyWithin(w*48,0,w*48)
    channel.copyWithin(w*96,0,w*48)
    const output = await run(reader,channel,w,48)
    lines.push({...decode(output,chars),box})
  }
  return lines
}
