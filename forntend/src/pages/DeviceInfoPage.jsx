import { useEffect, useState } from 'react'
import { Link, useParams, useSearchParams } from 'react-router-dom'
import api, { getErrorMessage } from '../api'
import { useAuth } from '../auth/useAuth'
import { SiteLayout } from '../components/SiteLayout'

export default function DeviceInfoPage() {
  const { centerDeviceId } = useParams()
  const [searchParams] = useSearchParams()
  const { user, authLoading } = useAuth()
  const [data, setData] = useState(null)
  const [error, setError] = useState('')
  const [bookingError, setBookingError] = useState('')
  const [bookingMessage, setBookingMessage] = useState('')
  const [fieldErrors, setFieldErrors] = useState({})
  const [booking, setBooking] = useState(false)

  useEffect(() => {
    const controller = new AbortController()
    api.get(`/public/device-info/${centerDeviceId}`, { params: Object.fromEntries(searchParams), signal: controller.signal })
      .then(({ data: response }) => {
        setData(response)
        setError('')
      })
      .catch((requestError) => {
        if (controller.signal.aborted) return
        setError(getErrorMessage(requestError, 'Could not load device information.'))
      })
    return () => controller.abort()
  }, [centerDeviceId, searchParams])

  async function submitBooking(event) {
    event.preventDefault()
    setBooking(true)
    setBookingError('')
    setFieldErrors({})
    setBookingMessage('')
    const form = event.currentTarget
    const formData = new FormData(event.currentTarget)

    try {
      const { data: response } = await api.post('/patient/appointments', Object.fromEntries(formData))
      setBookingMessage(response.message)
      form.reset()
    } catch (requestError) {
      setBookingError(getErrorMessage(requestError, 'Could not send your booking request.'))
      setFieldErrors(requestError.response?.data?.errors ?? {})
    } finally {
      setBooking(false)
    }
  }

  if (error) {
    return <SiteLayout><section className="device-page"><div className="content-width"><p className="error-message" role="alert">{error}</p><Link to="/find-scan" className="back-link">Back to available devices</Link></div></section></SiteLayout>
  }

  if (!data) return <SiteLayout><section className="device-page"><div className="content-width">Loading device information…</div></section></SiteLayout>

  const { center_device: centerDevice, procedures, slots, selected_procedure_id: selectedProcedureId } = data
  const device = centerDevice.medical_device
  const center = centerDevice.medical_center

  return (
    <SiteLayout>
      <section className="device-page">
        <div className="content-width">
          <Link className="back-link" to="/find-scan"><i className="fa-solid fa-arrow-left" /> Back to available devices</Link>
          <div className="device-layout">
            <div className="device-information">
              <span className="eyebrow">Device information</span><span className="scan-badge">{device.type}</span>
              <h1>{device.name}</h1>
              <p className="center-name"><i className="fa-solid fa-hospital" /> {center.name}</p>
              <p className="device-description">{device.description || 'The center has not added a device description yet.'}</p>
              <div className="information-grid">
                <div className="information-item"><i className="fa-solid fa-location-dot" /><div><span>Location</span><strong>{[center.city, center.address].filter(Boolean).join(', ') || 'Not provided'}</strong></div></div>
                <div className="information-item"><i className="fa-solid fa-tag" /><div><span>Estimated price</span><strong>Not provided by center</strong></div></div>
                <div className="information-item"><i className="fa-solid fa-calendar-check" /><div><span>Available slots</span><strong>{slots.length} upcoming</strong></div></div>
                <div className="information-item"><i className="fa-solid fa-circle-check" /><div><span>Current status</span><strong className={centerDevice.status === 'available' ? 'available' : ''}>{centerDevice.status.replaceAll('_', ' ')}</strong></div></div>
              </div>
              <div className="info-block"><h2><i className="fa-solid fa-clipboard-check" /> Preparation instructions</h2><p>{device.preparation_instructions || 'Please contact the center for preparation instructions.'}</p></div>
            </div>
            <div className="device-image-panel"><img src="/scanjo/images/mri.jpg" alt={device.name} /><div className="image-caption"><i className="fa-solid fa-hospital" /> {center.name}</div></div>
          </div>
          <section className="booking-panel" aria-labelledby="bookingHeading">
            <div><span className="eyebrow">Next step</span><h2 id="bookingHeading">Request an appointment</h2><p>Select an available slot. The center will confirm your appointment.</p></div>
            {bookingMessage && <p role="status">{bookingMessage}</p>}
            {user?.role === 'patient' ? (
              <form onSubmit={submitBooking}>
                <div className="form-row">
                  <label>Medical procedure<select name="medical_procedure_id" required defaultValue={selectedProcedureId || ''}><option value="" disabled>Select a procedure</option>{procedures.map((procedure) => <option value={procedure.id} key={procedure.id}>{procedure.name}</option>)}</select></label>
                  <label>Available appointment<select name="appointment_slot_id" required defaultValue=""><option value="" disabled>Select a date and time</option>{slots.map((slot) => <option value={slot.id} key={slot.id}>{new Date(slot.starts_at).toLocaleString()}</option>)}</select></label>
                </div>
                <label>Notes (optional)<textarea name="notes" rows="3" maxLength="2000" placeholder="Add a note for the center" /></label>
                {bookingError && <p role="alert">{bookingError}</p>}
                {fieldErrors.medical_procedure_id && <p role="alert">{fieldErrors.medical_procedure_id[0]}</p>}
                {fieldErrors.appointment_slot_id && <p role="alert">{fieldErrors.appointment_slot_id[0]}</p>}
                {(!slots.length || !procedures.length) ? <p>No bookable appointment slots are currently available for this device.</p> : <button className="confirm-button" type="submit" disabled={booking}><i className="fa-solid fa-calendar-check" /> {booking ? 'Sending…' : 'Send booking request'}</button>}
              </form>
            ) : authLoading ? <p>Checking your sign-in…</p> : user ? <p>Sign in with a patient account to request an appointment.</p> : <p><Link to="/patient/login">Sign in as a patient</Link> to request an appointment. <Link to="/patient/register">Create an account</Link></p>}
          </section>
        </div>
      </section>
    </SiteLayout>
  )
}
