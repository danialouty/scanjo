import { useEffect, useState } from 'react'
import ScanGuide from './ScanGuide'
import RecommendedCenterCard from './RecommendedCenterCard'
import { Link } from 'react-router-dom'
import api, { getErrorMessage } from '../api'
import { useLanguage, useLocale } from '../useLanguage'
import { centersInHomeCity, rankCenters, detectScans } from '../referral'

const labels = {
  ar: {
    title: 'اقتراحات حسب عنوانك',
    address: 'حدّث عنوان السكن في ملفك الشخصي',
    readingLocal: 'جارٍ قراءة الطلب على جهازك…',
    read: 'اقرأ طلب الفحص واقترح المراكز',
    localHint: 'القراءة على الجهاز تدعم النص المطبوع وبعض الخطوط اليدوية بالإنجليزي.',
    guide: 'دليل فحوصاتك',
    check: 'طابق اسم الفحص مع طلب الطبيب، واتبع تعليمات المركز للتحضير.',
    bookable: 'مراكز تعرض الفحص للحجز الإلكتروني',
    directory: 'مراكز التصوير في مدينتك',
    city: 'مدينة السكن',
    noBooking: 'الحجز الإلكتروني للفحص المطلوب غير متاح حاليًا. تواصل مع المركز للتأكد من توفر الفحص والسعر والموعد.',
    noCenters: 'ما في مراكز تصوير مدرجة في مدينتك حاليًا.',
    partial: 'ما في مركز واحد عارض كل الفحوصات المطلوبة. تفقّد كل فحص لحاله.',
    missing: 'ما في جهاز متاح للفحص التالي',
  },
  en: {
    title: 'Recommendations based on your address',
    address: 'Update your home address in your profile',
    readingLocal: 'Reading the request on your device…',
    read: 'Read scan request & find centers',
    localHint: 'On-device reading supports printed text and some English handwriting.',
    guide: 'Your scan guide',
    check: 'Check the scan name against your doctor’s request and follow the center’s preparation instructions.',
    bookable: 'Centers listing the scan for online booking',
    directory: 'Imaging centers in your city',
    city: 'Home city',
    noBooking: 'Online booking for the requested scan is currently unavailable. Contact the center to confirm the scan, price and appointment.',
    noCenters: 'There are no imaging centers listed in your city yet.',
    partial: 'No single center lists all requested scans. Check each scan separately.',
    missing: 'No available device is listed for this scan',
  },
}

export default function ReferralPlanner({ file, patient }) {
  const t = labels[useLanguage()]
  const locale = useLocale()
  const [options, setOptions] = useState(null)
  const [error, setError] = useState('')
  const [busy, setBusy] = useState(false)
  const [result, setResult] = useState(null)

  async function analyze() {
    if (!patient || !file || busy) return
    setBusy(true)
    setResult(null)
    setError('')
    try {
      const { data } = await api.get('/patient/referral-options')
      setOptions(data)
      const { readReferral } = await import('../readReferral')
      const scans = detectScans(await readReferral(file), data.scans)
      if (!scans.length) throw Error('No matches')
      setResult(scans)
    } catch (err) {
      const messages = {
        'Unclear': 'Could not read the order reliably. Try a sharper photo or a printed copy.',
        'No matches': 'No supported scan name found. Check the order with your provider.',
        'Too many pages': 'Upload a PDF with up to five pages.',
      }
      setError(messages[err.message] || getErrorMessage(err, 'The reader could not open this file. Try again or upload a JPG or PNG.'))
    } finally {
      setBusy(false)
    }
  }

  useEffect(() => {
    if (result) document.getElementById('rx-results')?.scrollIntoView({ block: 'start' })
  }, [result])

  useEffect(() => {
    if (!patient) return
    const controller = new AbortController()
    api.get('/patient/referral-options', { signal: controller.signal })
      .then(({ data }) => setOptions(data))
      .catch(() => { /* The analysis request retries loading the catalog. */ })
    return () => controller.abort()
  }, [patient])

  const centers = options?.centers || []
  const directory = options?.directory || []
  const city = options?.home_city
  const ids = [...new Set((result || []).map(scan => scan.id).filter(Boolean))]
  const chosen = (options?.scans || []).filter(s => ids.includes(s.id))
  const results = rankCenters(centersInHomeCity(centers, city), ids, city, null, 'next')
  const localDirectory = centersInHomeCity(directory, city)
  const displayedCenters = results.length ? results : localDirectory
  const missing = chosen.filter(scan => !results.some(c => c.offers[scan.id]))

  return <>
    <section className="referral-plan rx-panel">
      <h2 translate="no">{t.title}</h2>
      {patient && options && <p><i className="fa-solid fa-location-dot" aria-hidden="true" /> {city ||
        <Link to="/patient/profile" translate="no">{t.address}</Link>}</p>}
      {patient && <button type="button" className="rx-submit" disabled={!file || busy} aria-busy={busy} onClick={analyze}>
        <span translate="no">{busy ? t.readingLocal : t.read}</span>
      </button>}
      {error && <p role="alert">{error}</p>}
      <p translate="no">{t.localHint}</p>
    </section>
    {result && <div id="rx-results" className="referral-plan rx-panel" aria-live="polite">
      <h2 translate="no">{t.guide}</h2>
      <p translate="no">{t.check}</p>
      {result.map((scan, index) => <ScanGuide key={index} scan={scan} />)}
      <h2 translate="no">{results.length ? t.bookable : t.directory}{displayedCenters.length > 0 && <> ({displayedCenters.length.toLocaleString(locale)})</>}</h2>
      {city ? <p><span translate="no">{t.city}</span> · <strong>{city}</strong></p> : <p><Link to="/patient/profile" translate="no">{t.address}</Link></p>}
      {city && !results.length && <p translate="no">{localDirectory.length ? t.noBooking : t.noCenters}</p>}
      {results.length > 0 && ids.length > 1 && !results.some(c => c.matches.length === ids.length) && <p translate="no">{t.partial}</p>}
      {results.length > 0 && missing.map(scan => <p key={scan.id}><span translate="no">{t.missing}</span> · <strong>{scan.name}</strong></p>)}
      <div className="rx-center-list">
        {displayedCenters.map(center => <RecommendedCenterCard key={center.id} center={center}
          scans={results.length ? chosen : undefined} requestedCount={ids.length} />)}
      </div>
    </div>}
  </>
}
