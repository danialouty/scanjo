import { test } from 'node:test'
import assert from 'node:assert/strict'
import { lineBoxes, decode } from '../src/paddleLines.js'

test('separate rows, ignore noise and keep automatic crops inside the page', () => {
  const map = new Float32Array(64*32)
  for (let y=0;y<5;y++) {
    map.fill(0.95,y*64,y*64+24)
    map.fill(0.8,(27+y)*64+40,(28+y)*64)
  }
  map[14*64+32] = 1
  const boxes = lineBoxes(map,64,32)
  assert.equal(boxes.length,2)
  assert.equal(boxes[0].x,0)
  assert.equal(boxes[1].x+boxes[1].w,64)
  assert.equal(boxes[1].y+boxes[1].h,32)
  assert.deepEqual(lineBoxes(new Float32Array(64*32),64,32),[])
})

test('CTC decoding merges repeats and removes blank tokens', () => {
  const data = new Float32Array(4*7)
  ;[0,1,1,2,0,3,3].forEach((id,index) => { data[index*4+id] = 1 })
  const result = decode({data,dims:[1,7,4]},['','M','R','I'])
  assert.equal(result.text,'MRI')
  assert.deepEqual(result.confidence,[1,1,1])
})
