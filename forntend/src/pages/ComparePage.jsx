import { useEffect, useState } from 'react'
import { Link, useLocation, useNavigate } from 'react-router-dom'
import api, { getErrorMessage } from '../api'
import { SiteLayout } from '../components/SiteLayout'

export default function ComparePage() {
  const { search } = useLocation()
  const navigate = useNavigate()
  const [data, setData] = useState({ centers: [], all_centers: [] })
  const [error, setError] = useState('')
  const [selectionError, setSelectionError] = useState('')
  const [loadedSearch, setLoadedSearch] = useState(null)
  const loading = loadedSearch !== search

  useEffect(() => {
    const controller = new AbortController()
    const query = new URLSearchParams(search)
    const selected = query.getAll('centers[]')
    api.get('/public/compare', { params: selected.length ? { centers: selected } : {}, signal: controller.signal })
      .then(({ data: response }) => {
        setData(response)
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
    const selected = [...new FormData(event.currentTarget).getAll('centers[]')]
    if (selected.length > 3) {
      setSelectionError('Choose no more than three centers.')
      return
    }

    setSelectionError('')
    const query = new URLSearchParams()
    selected.forEach((id) => query.append('centers[]', id))
    navigate(`/compare-options?${query.toString()}`)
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
            <div><span className="procedure-label">Selected centers</span><h2>{data.centers.length} of 3</h2></div>
            <p className="procedure-note"><i className="fa-solid fa-circle-info" /> Only information stored by each center is shown. Prices are not currently recorded.</p>
          </div>
        </div>
      </section>
      <section className="comparison-section">
        <div className="content-width">
          <form className="add-center" onSubmit={compare}>
            <label htmlFor="centers">Select centers (up to 3)</label>
            <select key={data.centers.map((center) => center.id).join(',')} id="centers" name="centers[]" multiple size="5" style={{ minWidth: 260 }} defaultValue={data.centers.map((center) => String(center.id))}>
              {data.all_centers.map((center) => <option key={center.id} value={center.id}>{center.name}</option>)}
            </select>
            <button className="add-btn" type="submit"><i className="fa-solid fa-arrows-rotate" /> Compare selection</button>
            <p>Hold Ctrl (Windows) or Command (Mac) to select multiple centers.</p>
            {selectionError && <p role="alert">{selectionError}</p>}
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
          <div className="add-center"><Link to="/discover-centers" className="add-btn"><i className="fa-solid fa-plus" /> Find another center</Link><p>You can compare up to 3 centers at a time.</p></div>
        </div>
      </section>
    </SiteLayout>
  )
}
