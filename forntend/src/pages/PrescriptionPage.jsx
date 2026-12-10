import { useEffect, useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import api, { getErrorMessage, getFieldErrors } from '../api'
import { useAuth } from '../auth/useAuth'
import { SiteLayout } from '../components/SiteLayout'

export default function PrescriptionPage() {
  const { user, authLoading } = useAuth()
  const navigate = useNavigate()
  const [prescriptions, setPrescriptions] = useState([])
  const [error, setError] = useState('')
  const [message, setMessage] = useState('')
  const [fieldErrors, setFieldErrors] = useState({})
  const [uploading, setUploading] = useState(false)

  useEffect(() => {
    if (user?.role === 'patient') {
      api.get('/public/prescriptions')
        .then(({ data }) => setPrescriptions(data.prescriptions))
        .catch((requestError) => setError(getErrorMessage(requestError, 'Could not load your saved referrals.')))
    }
  }, [user])

  async function upload(event) {
    event.preventDefault()
    setUploading(true)
    setError('')
    setMessage('')
    setFieldErrors({})
    const form = event.currentTarget

    try {
      const { data } = await api.post('/patient/prescriptions', new FormData(form))
      setMessage(data.message)
      form.reset()
      const response = await api.get('/public/prescriptions')
      setPrescriptions(response.data.prescriptions)
    } catch (requestError) {
      setError(getErrorMessage(requestError, 'Could not save your referral.'))
      setFieldErrors(getFieldErrors(requestError))
    } finally {
      setUploading(false)
    }
  }

  function findScan(event) {
    event.preventDefault()
    const form = new FormData(event.currentTarget)
    const search = String(form.get('search') || '').trim()
    navigate(`/find-scan${search ? `?search=${encodeURIComponent(search)}` : ''}`)
  }

  return (
    <SiteLayout footerDescription="Care that feels clear. Understand your referral and find your next step with confidence.">
      <section id="prescription" className="hero">
        <div className="container hero-content">
          <div><h1>Understand Your Prescription</h1><p>Not sure what your doctor ordered? Upload your referral to help identify the scan, understand medical terms, and discover your next step.</p></div>
          <div className="hero-icon"><i className="fa-solid fa-file-medical" /></div>
        </div>
      </section>
      <section className="upload-section">
        <div className="container">
          <div className="upload-card">
            {message && <p role="status">{message}</p>}
            {error && <p role="alert">{error}</p>}
            {user?.role === 'patient' ? (
              <form className="upload-box" onSubmit={upload}>
                <i className="fa-solid fa-cloud-arrow-up" />
                <h3>Upload Your Doctor's Referral</h3>
                <p>Upload a clear photo or PDF of your medical referral (maximum 10 MB).</p>
                <label htmlFor="referral" className="btn-upload"><i className="fa-solid fa-paperclip" /> Choose a File</label>
                <input type="file" id="referral" name="referral" accept=".jpg,.jpeg,.png,.pdf" required />
                {fieldErrors.referral && <small role="alert">{fieldErrors.referral[0]}</small>}
                <label htmlFor="scan-name">Scan name (optional)</label>
                <input type="text" id="scan-name" name="scan_name" maxLength="255" placeholder="e.g. MRI Lumbar Spine" />
                {fieldErrors.scan_name && <small role="alert">{fieldErrors.scan_name[0]}</small>}
                <button type="submit" className="btn-upload" disabled={uploading}>{uploading ? 'Saving…' : 'Save referral'}</button>
              </form>
            ) : authLoading ? <p>Checking your sign-in…</p> : user ? <p>Sign in with a patient account to upload a referral. <Link to="/patient/login">Patient sign in</Link></p> : <p><Link to="/patient/login">Sign in as a patient</Link> to upload a referral, or <Link to="/patient/register">create a patient account</Link>.</p>}
            <div className="privacy-note"><i className="fa-solid fa-shield-halved" /><p>Your referral may contain sensitive health information. Only upload documents you are comfortable sharing.</p></div>
            <div className="divider"><span>or</span></div>
            <div className="alt-input">
              <label htmlFor="scan-search">Already know the scan name?</label>
              <form className="input-icon" onSubmit={findScan}><i className="fa-solid fa-magnifying-glass" /><input type="text" id="scan-search" name="search" placeholder="e.g. MRI Lumbar Spine" /><button type="submit">Search</button></form>
            </div>
          </div>
        </div>
      </section>
      <section className="how-section">
        <div className="container">
          <h2>How It Works</h2>
          <div className="how-grid">
            <div className="how-card"><span>01</span><i className="fa-solid fa-upload" /><h4>Upload</h4><p>Share a clear image or PDF of your referral.</p></div>
            <div className="how-card"><span>02</span><i className="fa-solid fa-brain" /><h4>Understand</h4><p>Referral analysis is not enabled yet. You can enter a known scan name to search the catalog.</p></div>
            <div className="how-card"><span>03</span><i className="fa-solid fa-hospital" /><h4>Find Your Scan</h4><p>Confirm the scan details and explore medical centers that offer it.</p></div>
          </div>
        </div>
      </section>
      <section className="preview-section">
        <div className="container">
          <h2>Your Scan, Explained</h2>
          <div className="preview-card">
            <span className="preview-badge"><i className="fa-solid fa-lock" /> Private referrals</span>
            {prescriptions.length ? prescriptions.map((prescription) => (
              <div key={prescription.id}>
                <div className="preview-row"><strong>Uploaded:</strong><span>{new Date(prescription.created_at).toLocaleDateString()}</span></div>
                <div className="preview-row"><strong>Scan name:</strong><span>{prescription.ai_result || 'Not provided'}</span></div>
                <div className="preview-row"><strong>Status:</strong><span>{prescription.analysis_status}</span></div>
              </div>
            )) : <p>Your saved referrals will appear here after you sign in and upload one.</p>}
            <p className="preview-note"><i className="fa-solid fa-circle-info" /> Uploaded referrals are stored privately. ScanJO does not currently analyze their contents; confirm medical instructions with your healthcare provider.</p>
          </div>
        </div>
      </section>
      <section className="next-section">
        <div className="container next-content"><h2>Ready to Find Your Scan?</h2><p>Use your confirmed scan name to explore medical centers and equipment availability.</p><Link to="/find-scan" className="btn-search"><i className="fa-solid fa-magnifying-glass" /> Find Available Centers</Link></div>
      </section>
      <section className="safety-section"><div className="container safety-note"><i className="fa-solid fa-circle-info" /><p>ScanJO helps explain medical terminology and locate healthcare services. It does not provide diagnoses or replace medical advice. Confirm your referral details and preparation instructions with your healthcare provider.</p></div></section>
    </SiteLayout>
  )
}
