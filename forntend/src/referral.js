function distance(center, origin) {
  if (!origin || center.latitude == null || center.longitude == null) return Infinity
  const rad = Math.PI / 180
  const a = Math.sin((center.latitude - origin.latitude) * rad / 2) ** 2
    + Math.cos(origin.latitude * rad) * Math.cos(center.latitude * rad)
    * Math.sin((center.longitude - origin.longitude) * rad / 2) ** 2
  return 12742 * Math.asin(Math.sqrt(Math.min(1, a)))
}

export function rankCenters(centers, ids, city, origin, sort) {
  const results = centers.map(center => {
    const matches = ids.filter(id => center.offers[id])
    const offers = matches.map(id => center.offers[id])
    return {
      ...center, matches,
      local: Boolean(city && centerCityMatches(center, city)),
      distance: distance(center, origin),
      price: offers.reduce((total, item) => total + (Number(item.price) || Infinity), 0),
      next: Math.max(...offers.map(item => item.next ? Date.parse(item.next) : Infinity)),
    }
  }).filter(center => center.matches.length)
  return results.sort((a, b) => b.matches.length - a.matches.length
    || Number(b.local) - Number(a.local)
    || a[sort] - b[sort] || a.next - b.next || a.price - b.price || a.name.localeCompare(b.name))
}

export function centersInHomeCity(centers, city) {
  if (!city) return []
  return centers.filter(center => centerCityMatches(center, city))
}

function centerCityMatches(center, city) {
  const area = Object.hasOwn(center, 'booking_city') ? center.booking_city : homeCity(center.city) || center.city
  return normalize(area) === normalize(city)
}

const normalize = text => (text || '').toLowerCase().replace(/[\u064b-\u065fـ]/g, '')
  .replace(/[أإآ]/g, 'ا').replace(/[^\p{L}\d]+/gu, ' ').trim()

const regions = [
  ['عمّان','amman','عمان','خلدا','khalda','الجبيهة','صويلح','الشميساني','تلاع العلي'],
  ['إربد','irbid','اربد','الرمثا'], ['البلقاء','balqa','السلط','salt','الفحيص'],
  ['الزرقاء','zarqa','الزرقا','الرصيفة'], ['العقبة','aqaba'], ['الكرك','karak'],
  ['الطفيلة','tafileh','tafilah'], ['المفرق','mafraq'], ['جرش','jerash'],
  ['عجلون','ajloun'], ['مادبا','madaba'], ['معان','maan'],
]

export function homeCity(address, centers = []) {
  const value = ' ' + normalize(address) + ' '
  const contains = name => name && value.includes(' ' + normalize(name) + ' ')
  const matches = regions.filter(names => names.some(contains))
  if (matches.length > 1) return ''
  return matches[0]?.[0] || centers.find(c => contains(c.city))?.city || ''
}

const modalities = [
  ['PET-CT Scan', /\bpet\s*ct\b|بوزيتروني/g],
  ['MRI Scan', /\bmri\b|magnetic resonance|رنين مغناطيسي|رنين المغناطيسي/g],
  ['CT Scan', /\bct\b|computed tomography|اشعة مقطعية|تصوير مقطعي|تصوير المقطعي|طبقي محوري/g],
  ['X-ray', /\bx\s*rays?\b|\bxr\b|اشعة سينية|اشعة السينية|اشعه سينيه/g],
  ['Ultrasound', /\bultra\s*sound\b|\bsonography\b|سونار|موجات فوق الصوتية|موجات فوق صوتية/g],
  ['Mammography', /\bmammogra(?:phy|m)\b|ماموغرام|تصوير الثدي/g],
]

export function detectScans(text, catalog) {
  const names = new Set()
  for (const line of text.split(/\r?\n/)) {
    let value = normalize(line)
    if (/\b(no|not|without need|prior|previous|history|cancelled|negative|avoid)\b|لا يلزم|لا حاجة|سابق|الغاء/.test(value)) continue
    for (const [name, pattern] of modalities) {
      value = value.replace(pattern, () => { names.add(name); return ' ' })
    }
  }
  return [...names].map(name => catalog.find(s => normalize(s.name) === normalize(name)) || { name, id: 0 })
}
