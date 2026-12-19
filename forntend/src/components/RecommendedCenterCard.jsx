import { Link } from 'react-router-dom'
import { useLocale } from '../useLanguage'
import './recommended-centers.css'

const labels = {
  ar: {
    why: 'ليش اقترحنا هذا المركز؟', all: 'بيقدّم كل الفحوصات المطلوبة.',
    some: 'بيقدّم بعض الفحوصات المطلوبة.', local: 'المركز ضمن منطقة سكنك.',
    next: 'أقرب موعد متاح', empty: 'ما في مواعيد منشورة إلكترونيًا',
    price: 'سعر الفحص', deposit: 'العربون', unlisted: 'المركز ما أضافه لسه',
    booking: 'عرض تفاصيل الحجز', profile: 'عرض بيانات المركز', map: 'عرض على الخريطة ↗',
  },
  en: {
    why: 'Why this center?', all: 'Offers all requested scans.',
    some: 'Offers some of your requested scans.', local: 'It’s in your home area.',
    next: 'Next available appointment', empty: 'No online appointments listed',
    price: 'Scan price', deposit: 'Deposit', unlisted: 'Not listed by center',
    booking: 'View booking details', profile: 'View center details', map: 'View on map ↗',
  },
}

export default function RecommendedCenterCard({ center, scans, requestedCount }) {
  const locale = useLocale()
  const t = labels[locale === 'ar-JO' ? 'ar' : 'en']
  const date = new Intl.DateTimeFormat(locale, {
    dateStyle: 'medium',
    timeStyle: 'short',
    timeZone: 'Asia/Amman',
  })
  const amount = new Intl.NumberFormat(locale, { style: 'currency', currency: 'JOD' })
  const showAmount = value => Number(value) > 0 ? amount.format(Number(value)) : t.unlisted

  return (
    <article className="rx-center-card">
      <header className="rx-center-heading">
        <i className="fa-solid fa-hospital" aria-hidden="true" />
        <div>
          <h3>{center.name}</h3>
          <div className="rx-center-location">
            {[center.city, center.address].filter(Boolean).map((part, index) => <span key={index}>{part}</span>)}
          </div>
        </div>
      </header>
      {scans ? <div className="rx-center-reason" translate="no">
        <strong>{t.why}</strong>
        <p>
          <span>{center.matches.length === requestedCount ? t.all : t.some}</span>
          {center.local && <> <span>{t.local}</span></>}
        </p>
      </div> : <Link className="rx-book-link" to={`/centers/${center.id}`} translate="no">{t.profile}</Link>}
      {scans?.filter(scan => center.offers[scan.id]).map(scan => {
        const offer = center.offers[scan.id]
        return (
          <section key={scan.id} className="rx-center-offer">
            <h4>{scan.name}</h4>
            <dl translate="no">
              <div>
                <dt>{t.next}</dt>
                <dd>{offer.next ? <time dateTime={offer.next}>{date.format(new Date(offer.next))}</time> : t.empty}</dd>
              </div>
              <div><dt>{t.price}</dt><dd>{showAmount(offer.price)}</dd></div>
              <div><dt>{t.deposit}</dt><dd>{showAmount(offer.deposit_amount)}</dd></div>
            </dl>
            <Link className="rx-book-link" to={`/device-info/${offer.device}?procedure_id=${scan.id}`}>
              <span translate="no">{t.booking}</span>
              <i className="fa-solid fa-arrow-right" aria-hidden="true" />
            </Link>
          </section>
        )
      })}
      {center.latitude != null && center.longitude != null && (
        <a className="rx-map-link" target="_blank" rel="noreferrer" translate="no"
          href={`https://www.google.com/maps/search/?api=1&query=${center.latitude},${center.longitude}`}>
          {t.map}
        </a>
      )}
    </article>
  )
}
