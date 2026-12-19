import { useEffect, useState } from 'react'
import { Link, useLocation, useNavigate } from 'react-router-dom'
import api, { getErrorMessage } from '../api'
import { SiteLayout } from '../components/SiteLayout'

export default function CentersPage() {
  const location = useLocation()
  const navigate = useNavigate()
  const query = location.search.slice(1)
  const filters = Object.fromEntries(new URLSearchParams(query))
  const [data, setData] = useState({ data: [], cities: [], procedures: [], total: 0, current_page: 1, last_page: 1 })
  const [error, setError] = useState('')
  const [loadedQuery, setLoadedQuery] = useState(null)
  const loading = loadedQuery !== query

  useEffect(() => {
    const controller = new AbortController()
    api.get('/public/centers', { params: Object.fromEntries(new URLSearchParams(query)), signal: controller.signal })
      .then(({ data: response }) => {
        setData(response)
        setError('')
        setLoadedQuery(query)
      })
      .catch((requestError) => {
        if (controller.signal.aborted) return
        setError(getErrorMessage(requestError, 'Could not load medical centers.'))
        setLoadedQuery(query)
      })
    return () => controller.abort()
  }, [query])

  function search(event) {
    event.preventDefault()
    const params = new URLSearchParams(new FormData(event.currentTarget))
    params.delete('page')
    navigate(`/discover-centers?${params.toString()}`)
  }

  function pageUrl(page) {
    const params = new URLSearchParams(query)
    params.set('page', page)
    return `/discover-centers?${params.toString()}`
  }

  return (
    <SiteLayout footerDescription="Care that feels clear.">
      <section className="page-intro">
        <div className="page-intro-content">
          <span className="eyebrow">Your Health, Simplified</span>
          <h1>Discover Nearby Centers</h1>
          <p>Find medical centers across Jordan, explore their services, and discover where to get the care you need.</p>
        </div>
      </section>
      <section className="search-section">
        <div className="content-width">
          <form key={query} onSubmit={search} className="center-search-form">
            <div className="search-bar"><i className="fa-solid fa-magnifying-glass" /><input type="search" name="search" defaultValue={filters.search} placeholder="Search by center, city, or procedure..." /></div>
            <div className="filters">
              <select key={`${query}-${data.cities.length}`} name="city" defaultValue={filters.city || ''}><option value="">All Cities</option>{data.cities.map((city) => <option key={city} value={city}>{city}</option>)}</select>
              <select key={`${query}-${data.procedures.length}`} name="procedure_id" defaultValue={filters.procedure_id || ''}><option value="">All Procedures</option>{data.procedures.map((procedure) => <option key={procedure.id} value={procedure.id}>{procedure.name}</option>)}</select>
              <select name="availability" defaultValue={filters.availability || 'any'}><option value="any">Any Availability</option><option value="available">Available Appointments</option></select>
              <button type="submit" className="btn-primary">Search centers</button>
            </div>
          </form>
        </div>
      </section>
      <section className="results-section">
        <div className="content-width results-layout">
          <div className="center-list">
            {error && <p className="error-message" role="alert">{error}</p>}
            {data.data.map((center) => (
              <article className="center-card" key={center.id}>
                <div className="card-head"><h3>{center.name}</h3><span className={`badge ${center.available_slots_count ? '' : 'badge-muted'}`}>{center.available_slots_count ? 'Appointments available' : 'No available slots'}</span></div>
                <p className="card-location"><i className="fa-solid fa-location-dot" /> {center.city}{center.address ? `, ${center.address}` : ''}</p>
                <div className="card-tags">{center.procedures.length ? center.procedures.map((procedure) => <span key={procedure.id}>{procedure.name}</span>) : <span>No procedures listed</span>}</div>
                <p className="center-counts">{center.available_devices_count} available devices · {center.available_slots_count} upcoming time slots</p>
                <div className="card-actions">
                  <Link to={`/centers/${center.id}`} className="btn-link">View center profile</Link>
                  <Link to={`/find-scan?center_id=${center.id}`} className="btn-primary">View available scans</Link>
                  <a href={`https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(`${center.address || ''}, ${center.city || ''}`)}`} className="btn-link" target="_blank" rel="noopener noreferrer"><i className="fa-solid fa-diamond-turn-right" /> Directions</a>
                  <Link to={`/compare-options?centers%5B%5D=${center.id}`} className="btn-link">Compare</Link>
                </div>
              </article>
            ))}
            {!loading && !error && data.data.length === 0 && <div className="empty-state"><i className="fa-solid fa-circle-info" /><p>No centers match your search yet. Try a different city or procedure.</p></div>}
            {data.last_page > 1 && <nav className="pagination" aria-label="Center pages">{data.current_page > 1 && <Link to={pageUrl(data.current_page - 1)}>Previous</Link>}<span>Page {data.current_page} of {data.last_page}</span>{data.current_page < data.last_page && <Link to={pageUrl(data.current_page + 1)}>Next</Link>}</nav>}
          </div>
          <div className="map-wrapper">
            <div className="map-canvas"><div className="map-grid" /><div className="map-label"><i className="fa-solid fa-map-location-dot" /> Jordan</div><div className="center-summary"><strong>{loading ? '…' : `${data.total} centers`}</strong><span>Filter by city to find nearby services.</span></div></div>
            <p className="map-note"><i className="fa-solid fa-circle-info" /> Select Directions on a center to open its location in maps.</p>
          </div>
        </div>
      </section>
    </SiteLayout>
  )
}
