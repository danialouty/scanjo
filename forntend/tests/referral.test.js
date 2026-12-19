import { test } from 'node:test'
import assert from 'node:assert/strict'
import { rankCenters, homeCity, centersInHomeCity, detectScans } from '../src/referral.js'

const centers = [
  { name: 'Near', latitude: 32, longitude: 36, city: 'A', offers: { 1: { price: 10 } } },
  { name: 'Both', latitude: 33, longitude: 36, city: 'B', offers: { 1: { price: 5 }, 2: { price: 7 } } },
  { name: 'Unknown', city: 'B', offers: { 2: { price: null } } },
]
const origin = { latitude: 32, longitude: 36 }
test('all procedures first, then home city and partial alternatives', () => {
  const matches = rankCenters(centers, [1, 2], 'A', null, 'price')
  assert.deepEqual(matches.map(c => c.name), ['Both', 'Near', 'Unknown'])
  assert.equal(matches[0].price, 12)
  assert.equal(matches[2].price, Infinity)
})
test('distance, price and city apply independently for equal coverage', () => {
  assert.equal(rankCenters(centers, [1], '', origin, 'distance')[0].name, 'Near')
  assert.equal(rankCenters(centers, [1], '', origin, 'price')[0].name, 'Both')
  assert.equal(rankCenters(centers, [1], 'A', null, 'price')[0].name, 'Near')
  assert.deepEqual(rankCenters(centers, [3], '', null, 'price'), [])
})

test('home addresses match across languages without guessing an unknown area', () => {
  assert.equal(homeCity('Jordan, Amman - Khalda'), 'عمّان')
  assert.equal(homeCity('عمان، الجبيهة'), 'عمّان')
  assert.equal(homeCity('السلط'), 'البلقاء')
  assert.equal(homeCity(''), '')
  assert.equal(homeCity('عمّان أو إربد'), '')
  const options = centers.slice(0,2).map((c,i) => ({ ...c, city: i ? 'Irbid' : 'عمّان' }))
  assert.equal(rankCenters(options,[1],homeCity('Amman'),null,'next')[0].name, 'Near')
})
test('extract printed modalities in Arabic and English and avoid PET duplication', () => {
  const catalog = [{ id: 1, name: 'MRI Scan' }, { id: 2, name: 'X-ray' }]
  assert.deepEqual(detectScans('MRI Lumbar Spine\nX-ray Left Knee', catalog), catalog)
  assert.deepEqual(detectScans('رنين مغناطيسي\nأشعة سينية', catalog), catalog)
  assert.equal(detectScans('PET-CT Scan', catalog).length, 1)
  assert.equal(detectScans('No MRI\nunclear', catalog).length, 0)
})

test('recommendations can omit every out-of-city center and require a known home area', () => {
  const options = [
    { city: 'Amman', offers: { 1: { price: 30 } } },
    { city: 'إربد', offers: { 1: { price: 10 }, 2: { price: 15 } } },
  ]
  const city = homeCity('عمّان، خلدا')
  assert.deepEqual(centersInHomeCity(options, city), [options[0]])
  assert.deepEqual(centersInHomeCity(options, ''), [])
  assert.deepEqual(rankCenters(centersInHomeCity(options, city), [2], city, null, 'next'), [])
})
