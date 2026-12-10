import { useEffect, useState } from 'react'
import { Link, useLocation, useNavigate } from 'react-router-dom'
import api, { getErrorMessage } from '../api'
import { SiteLayout } from '../components/SiteLayout'

export default function ComparePage() {
  const { search } = useLocation()
  const navigate = useNavigate()
  const [data, setData] = useState({ centers: [], all_centers: [] })
  const [selectedIds, setSelectedIds] = useState([])
  const [error, setError] = useState('')
  const [loadedSearch, setLoadedSearch] = useState(null)
  const loading = loadedSearch !== search
  const querySelection = new URLSearchParams(search).getAll('centers[]').slice(0, 3)
  const displayedSelectedIds = loading ? querySelection : selectedIds

  useEffect(() => {
    const controller = new AbortController()
    const query = new URLSearchParams(search)
    const selected = query.getAll('centers[]').slice(0, 3)

    api.get('/public/compare', { params: selected.length ? { centers: selected } : {}, signal: controller.signal })
      .then(({ data: response }) => {
        setData(response)
        setSelectedIds(response.centers.map((center) => String(center.id)))
        setError('')
        setLoadedSearch(search)
      })
      .catch((requestError) => {
        if (controller.signal.aborted) return
        setError(getErrorMessage(requestError, 'Could not load center comparisons.'))
        setLoadedSearch(search)
      })
    return () => controller.abort()
  }, [search])

  function compare(event) {
    event.preventDefault()
    const query = new URLSearchParams()
    selectedIds.forEach((id) => query.append('centers[]', id))
    navigate(`/compare-options?${query.toString()}`)
  }

  function toggleCenter(id, checked) {
    setSelectedIds((current) => {
      if (checked) {
        return current.length < 3 && !current.includes(id) ? [...current, id] : current
      }

      return current.filter((selectedId) => selectedId !== id)
    })
  }

  return (
    <SiteLayout>
      <section className="page-header">
        <div className="content-width">
          <Link to="/discover-centers" className="back-link"><i className="fa-solid fa-arrow-left" /> Back to centers</Link>
          <span className="eyebrow">Your Health, Simplified</span>
          <h1>Compare medical centers</h1>
          <p>Choose up to three centers to compare services and appointment availability.</p>
        </div>
      </section>
      <section className="procedure-section">
        <div className="content-width">
          <div className="procedure-card">
            <div className="compare-summary">
              <span className="procedure-label">Selected centers</span>
              <h2><span>{displayedSelectedIds.length}</span><small> of 3</small></h2>
            </div>
            <p className="procedure-note"><i className="fa-solid fa-circle-info" /> Only information stored by each center is shown. Prices are not currently recorded.</p>
          </div>
        </div>
      </section>
      <section className="comparison-section">
        <div className="content-width">
          <form className="add-center compare-picker" onSubmit={compare}>
            <div className="picker-heading">
              <div>
                <h2 id="center-picker-label">Choose centers to compare</h2>
                <p>Select up to three centers to compare their services side by side.</p>
              </div>
              <span className="selection-count" dir="ltr" aria-live="polite">{displayedSelectedIds.length}<span> / 3 selected</span></span>
            </div>
            {data.all_centers.length > 0
              ? <div className="center-options" role="group" aria-labelledby="center-picker-label">
                  {data.all_centers.map((center) => {
                    const id = String(center.id)
                    const checked = displayedSelectedIds.includes(id)
                    const disabled = loading || (!checked && displayedSelectedIds.length >= 3)

                    return (
                      <label className={`center-option${checked ? ' is-selected' : ''}${disabled ? ' is-disabled' : ''}`} key={center.id}>
                        <input
                          type="checkbox"
                          name="centers[]"
                          value={id}
                          checked={checked}
                          disabled={disabled}
                          onChange={(event) => toggleCenter(id, event.target.checked)}
                        />
                        <span className="center-option-copy">
                          <strong>{center.name}</strong>
                          <small>Medical center</small>
                        </span>
                      </label>
                    )
                  })}
                </div>
              : <p className="picker-empty">{loading ? 'Loading centers…' : 'No medical centers are available yet.'}</p>}
            <div className="picker-actions">
              <p>{displayedSelectedIds.length >= 3 ? 'You have selected the maximum of three centers.' : 'You can add up to three centers to your comparison.'}</p>
              <button className="add-btn compare-button" type="submit" disabled={loading || selectedIds.length === 0}>
                <i className="fa-solid fa-arrows-rotate" />
                <span>Compare selection</span>
                <small>({displayedSelectedIds.length})</small>
              </button>
            </div>
          </form>
          {error && <p className="error-message" role="alert">{error}</p>}
          {loading && <p>Loading center information…</p>}
          <div className="comparison-scroll">
            <table className="comparison-table">
              <thead><tr><th className="row-label">Details</th>{data.centers.map((center) => <th key={center.id}><div className="center-head"><h3>{center.name}</h3><span className="badge">Center</span></div></th>)}</tr></thead>
              <tbody>
                <tr><td className="row-label">Location</td>{data.centers.map((center) => <td key={center.id}>{[center.city, center.address].filter(Boolean).join(', ') || 'Not provided'}</td>)}</tr>
                <tr><td className="row-label">Medical procedures</td>{data.centers.map((center) => <td key={center.id}>{center.procedures.length ? center.procedures.map((procedure) => <span className="tag" key={procedure}>{procedure}</span>) : 'Not provided'}</td>)}</tr>
                <tr><td className="row-label">Available equipment</td>{data.centers.map((center) => <td key={center.id}>{center.available_devices_count} devices</td>)}</tr>
                <tr><td className="row-label">Appointment availability</td>{data.centers.map((center) => <td key={center.id}>{center.available_slots_count > 0 ? <span className="ok"><i className="fa-solid fa-check" /> {center.available_slots_count} device(s) with upcoming slots</span> : <span className="warn"><i className="fa-solid fa-clock" /> No upcoming slots</span>}</td>)}</tr>
                <tr><td className="row-label">Price</td>{data.centers.map((center) => <td key={center.id}>Not provided</td>)}</tr>
                <tr><td className="row-label">Contact</td>{data.centers.map((center) => <td key={center.id}>{center.phone || 'Not provided'}</td>)}</tr>
                <tr><td className="row-label">Actions</td>{data.centers.map((center) => <td key={center.id}><Link to={`/find-scan?center_id=${center.id}`} className="btn-primary">View available scans</Link></td>)}</tr>
              </tbody>
            </table>
          </div>
          {!loading && data.centers.length === 0 && <p>No medical centers have been added yet.</p>}
          <div className="add-center compare-footer"><Link to="/discover-centers" className="add-btn"><i className="fa-solid fa-plus" /> Find another center</Link><p>Explore more centers and add them to your comparison.</p></div>
        </div>
      </section>
    </SiteLayout>
  )
}
