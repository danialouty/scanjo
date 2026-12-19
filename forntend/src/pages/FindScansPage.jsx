import { useEffect, useState } from 'react'
import { Link, useLocation, useNavigate } from 'react-router-dom'
import api, { getErrorMessage } from '../api'
import { SiteLayout } from '../components/SiteLayout'

function Pagination({ currentPage, lastPage, query }) {
  if (lastPage <= 1) return null

  const pageLink = (page) => {
    const params = new URLSearchParams(query)
    params.set('page', page)
    return `/find-scan?${params.toString()}`
  }

  return (
    <nav className="pagination" aria-label="Search result pages">
      {currentPage > 1 && <Link to={pageLink(currentPage - 1)}>Previous</Link>}
      <span>Page {currentPage} of {lastPage}</span>
      {currentPage < lastPage && <Link to={pageLink(currentPage + 1)}>Next</Link>}
    </nav>
  )
}

export default function FindScansPage() {
  const location = useLocation()
  const navigate = useNavigate()
  const query = location.search.slice(1)
  const filters = Object.fromEntries(new URLSearchParams(query))
  const [results, setResults] = useState({ data: [], total: 0, current_page: 1, last_page: 1, cities: [], procedures: [] })
  const [error, setError] = useState('')
  const [loadedQuery, setLoadedQuery] = useState(null)
  const loading = loadedQuery !== query

  useEffect(() => {
    const controller = new AbortController()
    api.get('/public/find-scans', { params: Object.fromEntries(new URLSearchParams(query)), signal: controller.signal })
      .then(({ data }) => {
        setResults(data)
        setError('')
        setLoadedQuery(query)
      })
      .catch((requestError) => {
        if (controller.signal.aborted) return
        setError(getErrorMessage(requestError, 'Could not load available scans.'))
        setLoadedQuery(query)
      })
    return () => controller.abort()
  }, [query])

  function search(event) {
    event.preventDefault()
    const params = new URLSearchParams(new FormData(event.currentTarget))
    params.delete('page')
    navigate(`/find-scan?${params.toString()}`)
  }

  return (
    <SiteLayout footerDescription="Care that feels clear. Find the right scan and your next step with confidence.">
      <section id="find-scan" className="page-intro">
        <div className="container intro-content">
          <div className="intro-text">
            <h1>Find Your Scan</h1>
            <p>Find Jordanian medical centers that list the scan or procedure you need. Contact the center to confirm current appointment availability.</p>
          </div>
          <div className="intro-illustration"><div className="pulse-ring" /><i className="fa-solid fa-wave-square" /></div>
        </div>
      </section>

      <section className="search-section">
        <div className="container">
          <div className="search-card">
            <form key={query} onSubmit={search}>
              <div className="search-field">
                <label htmlFor="scan-type">What scan or procedure do you need?</label>
                <div className="input-icon"><i className="fa-solid fa-magnifying-glass" /><input id="scan-type" name="search" defaultValue={filters.search} placeholder="Search scan, device, or center..." /></div>
              </div>
              <div className="search-field">
                <label htmlFor="location">Choose your location</label>
                <div className="input-icon"><i className="fa-solid fa-location-dot" /><select key={`${query}-${results.cities.length}`} id="location" name="city" defaultValue={filters.city || ''}><option value="">All cities</option>{results.cities.map((city) => <option key={city} value={city}>{city}</option>)}</select></div>
              </div>
              <div className="search-field">
                <label htmlFor="procedure">Procedure</label>
                <div className="input-icon"><i className="fa-solid fa-list" /><select key={`${query}-${results.procedures.length}`} id="procedure" name="procedure_id" defaultValue={filters.procedure_id || ''}><option value="">Any procedure</option>{results.procedures.map((procedure) => <option key={procedure.id} value={procedure.id}>{procedure.name}</option>)}</select></div>
              </div>
              <button type="submit" className="btn-search"><i className="fa-solid fa-magnifying-glass" /> Find Centers</button>
            </form>
          </div>
        </div>
      </section>

      <section id="searchResults" className="results-section" aria-live="polite">
        <div className="container">
          <div className="results-heading">
            <div><span className="results-label">SCAN PROVIDERS</span><h2>Centers offering scans</h2></div>
            <p>{loading ? 'Loading…' : `${results.total} results found`}</p>
          </div>
          {error && <p className="error-message" role="alert">{error}</p>}
          <div className="results-grid">
            {results.data.map((result) => {
              const { medical_device: device, medical_center: center } = result
              return (
                <article className="result-card" key={result.id}>
                  <div className="device-visual">
                    <img src="/scanjo/images/mri.jpg" alt={device.name} />
                    <div className="device-visual-overlay"><strong>About this device</strong><p>{device.description || 'Medical imaging equipment available at this center.'}</p></div>
                  </div>
                  <div className="result-card-top">
                    <div><span className={`availability ${result.available_slots_count ? '' : 'availability-unconfirmed'}`}><i className="fa-solid fa-circle" /> {result.available_slots_count ? `${result.available_slots_count} appointment slots` : 'Contact center to confirm availability'}</span><h3>{center.name}</h3><p className="result-location"><i className="fa-solid fa-location-dot" /> {center.city}{center.address ? `, ${center.address}` : ''}</p>{center.phone && <p className="result-location"><i className="fa-solid fa-phone" /> {center.phone}</p>}</div>
                    <span className="scan-badge">{device.type}</span>
                  </div>
                  <div className="device-details"><div className="device-detail"><span>Device name</span><strong>{device.name}</strong></div></div>
                  <div className="preparation"><strong><i className="fa-solid fa-clipboard-check" /> Preparation instructions</strong><p>{device.preparation_instructions || 'Ask the center about preparation instructions for your appointment.'}</p></div>
                  <div className="result-actions">
                    <Link className="result-action" to={`/centers/${center.id}`}>View center details <span>↗</span></Link>
                    {result.available_slots_count > 0
                      ? <Link className="booking-action" to={`/device-info/${result.id}`}><i className="fa-solid fa-calendar-check" /> Book this device</Link>
                      : <Link className="booking-action" to={`/device-info/${result.id}`}><i className="fa-solid fa-circle-info" /> View service details</Link>}
                  </div>
                </article>
              )
            })}
            {!loading && !error && results.data.length === 0 && <p className="empty-state">No centers match these filters. Try a different city or search term.</p>}
          </div>
          <Pagination currentPage={results.current_page} lastPage={results.last_page} query={query} />
        </div>
      </section>

      <section className="popular-scans">
        <div className="container">
          <h2>Popular Scans</h2>
          <div className="scans-grid">
            <div className="scan-card"><i className="fa-solid fa-magnet" /><h3>MRI Scan</h3><p>Detailed imaging of organs and soft tissues.</p></div>
            <div className="scan-card"><i className="fa-solid fa-layer-group" /><h3>CT Scan</h3><p>Cross-sectional images of the body.</p></div>
            <div className="scan-card"><i className="fa-solid fa-atom" /><h3>PET-CT Scan</h3><p>Specialized imaging for certain diagnostic needs.</p></div>
            <div className="scan-card"><i className="fa-solid fa-wave-square" /><h3>Ultrasound</h3><p>Imaging that uses sound waves.</p></div>
          </div>
        </div>
      </section>
      <section className="info-section">
        <div className="container">
          <h2>Your Care Journey, Made Simpler</h2>
          <div className="info-grid">
            <div className="info-card"><i className="fa-solid fa-hospital" /><h4>Find Medical Centers</h4><p>Locate trusted centers offering your specific scan.</p></div>
            <div className="info-card"><i className="fa-solid fa-clipboard-check" /><h4>Check Equipment Availability</h4><p>Explore reported equipment availability to plan your visit.</p></div>
            <div className="info-card"><i className="fa-solid fa-notes-medical" /><h4>Understand Preparation</h4><p>Learn about preparation requirements before your appointment.</p></div>
          </div>
          <div className="safety-note"><i className="fa-solid fa-circle-info" /><p><strong>Important:</strong> Always confirm specific preparation instructions with your healthcare provider or the medical center before your scan.</p></div>
        </div>
      </section>
    </SiteLayout>
  )
}
