import { useEffect, useState } from 'react'
import { Link, useParams } from 'react-router-dom'
import api, { getErrorMessage } from '../api'
import { SiteLayout } from '../components/SiteLayout'

export default function CenterProfilePage() {
  const { centerId } = useParams()
  const [profile, setProfile] = useState(null)
  const [error, setError] = useState('')
  const [imageFailed, setImageFailed] = useState(false)

  useEffect(() => {
    const controller = new AbortController()
    api.get(`/public/centers/${centerId}`, { signal: controller.signal })
      .then(({ data }) => { setProfile(data); setError('') })
      .catch((requestError) => {
        if (!controller.signal.aborted) setError(getErrorMessage(requestError, 'Could not load this center profile.'))
      })
    return () => controller.abort()
  }, [centerId])

  if (error) return <SiteLayout><main className="center-profile-page"><p className="error-message">{error}</p><Link to="/find-scan">Back to Find a scan</Link></main></SiteLayout>
  if (!profile) return <SiteLayout><main className="center-profile-page"><div className="center-profile-loading">Loading center profile…</div></main></SiteLayout>

  const { center, services, devices } = profile
  const mapQuery = encodeURIComponent([center.address, center.city, 'Jordan'].filter(Boolean).join(', '))
  const mapUrl = `https://maps.google.com/maps?q=${mapQuery}&output=embed`
  const phoneNumber = center.phone?.split(/ext\.?/i)[0].replace(/[^+\d]/g, '')
  const coverImage = center.image_url || '/scanjo/images/mri.jpg'

  return (
    <SiteLayout footerDescription="Explore trusted imaging centers across Jordan.">
      <main className="center-profile-page">
        <Link className="center-profile-back" to="/find-scan"><i className="fa-solid fa-arrow-left" />All centers</Link>
        <header className="center-profile-hero">
          <div className="center-profile-cover">
            {!imageFailed
              ? <><img src={coverImage} alt={center.image_url ? `${center.name} facility` : 'Illustrative MRI imaging room; not a photo of this center'} onError={() => setImageFailed(true)} />{!center.image_url && <span className="center-profile-image-caption">Illustrative image</span>}</>
              : <div className="center-profile-image-placeholder"><i className="fa-solid fa-hospital" /><span>Center photo</span></div>}
          </div>
          <div className="center-profile-heading">
            <span className="center-profile-eyebrow">SCANJO CENTER PROFILE</span>
            <h1>{center.name}</h1>
            <p><i className="fa-solid fa-location-dot" /> {center.city}{center.address ? ` · ${center.address}` : ''}</p>
            <div className="center-profile-actions">
              {phoneNumber && <a className="center-profile-primary" href={`tel:${phoneNumber}`}><i className="fa-solid fa-phone" />Call center</a>}
              {center.website_url && <a className="center-profile-secondary" href={center.website_url} target="_blank" rel="noreferrer">Official website <i className="fa-solid fa-arrow-up-right-from-square" /></a>}
            </div>
          </div>
        </header>

        {center.description && <section className="center-profile-card center-about-card">
          <div className="center-profile-section-title"><span><i className="fa-regular fa-hospital" /></span><div><p>ABOUT THE CENTER</p><h2>About this center</h2></div></div>
          <p>{center.description}</p>
          <p className="center-profile-muted">For exact scan types, preparation requirements, and current availability, please contact the center directly.</p>
        </section>}

        <div className="center-profile-grid">
          <section className="center-profile-card center-profile-services">
            <div className="center-profile-section-title"><span><i className="fa-solid fa-x-ray" /></span><div><p>CARE OPTIONS</p><h2>Services at this center</h2></div></div>
            {services.length
              ? <div className="center-service-list">{services.map((service) => <article className="center-service-item" key={service.id}><i className="fa-solid fa-circle-check" /><div><h3>{service.name}</h3>{service.description && <p>{service.description}</p>}</div></article>)}</div>
              : <p className="center-profile-muted">Service details have not been added yet. Contact the center to ask about available scans.</p>}
            {devices.length > 0 && <div className="center-device-summary"><h3>Imaging equipment</h3>{devices.map((device) => <div className="center-device-row" key={`${device.name}-${device.type}`}><span>{device.type}</span><strong>{device.name}</strong><small>{device.available_slots_count ? `${device.available_slots_count} online slots` : 'Call to confirm availability'}</small></div>)}</div>}
          </section>

          <section className="center-profile-card center-profile-contact">
            <div className="center-profile-section-title"><span><i className="fa-solid fa-address-card" /></span><div><p>PLAN YOUR VISIT</p><h2>Contact and location</h2></div></div>
            <dl className="center-contact-list">
              <div><dt><i className="fa-solid fa-location-dot" /> Address</dt><dd>{center.address || 'Contact the center for its address'}</dd></div>
              <div><dt><i className="fa-solid fa-city" /> Governorate</dt><dd>{center.city || 'Jordan'}</dd></div>
              {center.phone && <div><dt><i className="fa-solid fa-phone" /> Phone</dt><dd><a href={`tel:${phoneNumber}`}>{center.phone}</a></dd></div>}
              {center.email && <div><dt><i className="fa-regular fa-envelope" /> Email</dt><dd><a href={`mailto:${center.email}`}>{center.email}</a></dd></div>}
            </dl>
            <div className="center-map-frame"><iframe title={`Map showing ${center.name}`} src={mapUrl} loading="lazy" referrerPolicy="no-referrer-when-downgrade" /></div>
            <a className="center-map-link" href={`https://www.google.com/maps/search/?api=1&query=${mapQuery}`} target="_blank" rel="noreferrer"><i className="fa-solid fa-diamond-turn-right" />Open directions in Google Maps</a>
          </section>
        </div>
        <p className="center-profile-disclaimer">Listed services and contact information are provided for planning. Please call the center to confirm services, preparation instructions, and appointment availability.</p>
      </main>
    </SiteLayout>
  )
}
