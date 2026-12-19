import { useLocale } from '../useLanguage'
import { useEffect, useState } from 'react'
import { Link, useParams, useSearchParams } from 'react-router-dom'
import api, { getErrorMessage } from '../api'
import { useAuth } from '../auth/useAuth'
import { SiteLayout } from '../components/SiteLayout'

export default function DeviceInfoPage() {
  const locale = useLocale()
  function slotCount(count) {
    if (!locale.startsWith('ar')) return count === 1 ? '1 slot' : count + ' slots'
    const number = count.toLocaleString(locale)
    switch (new Intl.PluralRules('ar').select(count)) {
      case 'zero': return 'لا توجد مواعيد'
      case 'one': return 'موعد واحد'
      case 'two': return 'موعدان'
      case 'few': return number + ' مواعيد'
      default: return number + ' موعدًا'
    }
  }
  const { centerDeviceId } = useParams()
  const [searchParams] = useSearchParams()
  const { user, authLoading } = useAuth()
  const [data, setData] = useState(null)
  const [error, setError] = useState('')
  const [bookingError, setBookingError] = useState('')
  const [fieldErrors, setFieldErrors] = useState({})
  const [booking, setBooking] = useState(false)
  const [selectedProcedureId, setSelectedProcedureId] = useState('')
  const [selectedDay, setSelectedDay] = useState('')
  const [selectedSlotId, setSelectedSlotId] = useState('')

  useEffect(() => {
    const controller = new AbortController()
    api.get(`/public/device-info/${centerDeviceId}`, { params: Object.fromEntries(searchParams), signal: controller.signal })
      .then(({ data: response }) => {
        setData(response)
        setSelectedProcedureId(String(response.selected_procedure_id || response.procedures?.[0]?.id || ''))
        setSelectedSlotId(String(response.slots?.[0]?.id || ''))
        setSelectedDay(response.slots?.[0] ? new Date(response.slots[0].starts_at).toLocaleDateString('en-CA') : '')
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
    const formData = new FormData(event.currentTarget)

    try {
      const { data: response } = await api.post('/patient/appointments', Object.fromEntries(formData))
      window.location.assign(response.checkout_url)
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

  const { center_device: centerDevice, procedures, slots } = data
  const device = centerDevice.medical_device
  const center = centerDevice.medical_center
  const selectedProcedure = procedures.find((procedure) => String(procedure.id) === String(selectedProcedureId))
  const slotsByDay = slots.reduce((days, slot) => {
    const day = new Date(slot.starts_at).toLocaleDateString('en-CA')
    days[day] = [...(days[day] || []), slot]
    return days
  }, {})
  const availableDays = Object.keys(slotsByDay)
  const selectedDaySlots = slotsByDay[selectedDay] || []
  const depositIsConfigured = Number(selectedProcedure?.full_price) > 0
    && Number(selectedProcedure?.deposit_percentage) > 0
    && Number(selectedProcedure?.deposit_amount) > 0
    && !selectedProcedure?.is_generic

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
                <div className="information-item"><i className="fa-solid fa-tag" /><div><span>Full scan price</span><strong>{selectedProcedure?.full_price ? `${Number(selectedProcedure.full_price).toFixed(3)} JOD` : 'Not set by center'}</strong></div></div>
                <div className="information-item"><i className="fa-solid fa-credit-card" /><div><span>Deposit due online</span><strong>{selectedProcedure?.deposit_amount ? `${Number(selectedProcedure.deposit_amount).toFixed(3)} JOD (${Number(selectedProcedure.deposit_percentage).toFixed(2)}%)` : 'Not set by center'}</strong></div></div>
                <div className="information-item"><i className="fa-solid fa-calendar-check" /><div><span>Available slots</span><strong>{slotCount(slots.length)}</strong></div></div>
                <div className="information-item"><i className="fa-solid fa-circle-check" /><div><span>Current status</span><strong className={centerDevice.status === 'available' ? 'available' : ''}>{centerDevice.status.replaceAll('_', ' ')}</strong></div></div>
              </div>
              <div className="info-block"><h2><i className="fa-solid fa-clipboard-check" /> Preparation instructions</h2><p>{device.preparation_instructions || 'Please contact the center for preparation instructions.'}</p></div>
            </div>
            <div className="device-image-panel"><img src="/scanjo/images/mri.jpg" alt={device.name} /><div className="image-caption"><i className="fa-solid fa-hospital" /> {center.name}</div></div>
          </div>
          <section className="booking-panel" aria-labelledby="bookingHeading">
            <div><span className="eyebrow">Next step</span><h2 id="bookingHeading">Request an appointment</h2><p>Select an available slot. The center will confirm your appointment.</p></div>
            {user?.role === 'patient' ? (
              <form onSubmit={submitBooking}>
                <div className="form-row">
                  <label>Medical procedure<select name="medical_procedure_id" required value={selectedProcedureId} onChange={(event) => setSelectedProcedureId(event.target.value)}><option value="" disabled>Select a procedure</option>{procedures.map((procedure) => <option value={procedure.id} key={procedure.id}>{procedure.name}</option>)}</select></label>
                  <div className="booking-slot-picker">
                    <span className="booking-field-label">Choose an available day</span>
                    {availableDays.length ? <div className="booking-day-list" role="group" aria-label="Available appointment days">
                      {availableDays.map((day) => <button type="button" className={`booking-day${day === selectedDay ? ' is-selected' : ''}`} key={day} onClick={() => { setSelectedDay(day); setSelectedSlotId('') }}>
                        <span>{new Date(`${day}T12:00:00`).toLocaleDateString(locale, { weekday: 'short' })}</span>
                        <strong>{new Date(`${day}T12:00:00`).toLocaleDateString(locale, { month: 'short', day: 'numeric' })}</strong>
                        <small>{slotCount(slotsByDay[day].length)}</small>
                      </button>)}
                    </div> : null}
                    {selectedDaySlots.length > 0 && <div className="booking-time-list" role="group" aria-label="Available appointment times">
                      {selectedDaySlots.map((slot) => <button type="button" className={`booking-time${String(slot.id) === selectedSlotId ? ' is-selected' : ''}`} key={slot.id} onClick={() => setSelectedSlotId(String(slot.id))}>
                        <i className="fa-regular fa-clock" />{new Date(slot.starts_at).toLocaleTimeString(locale, { hour: 'numeric', minute: '2-digit' })}
                      </button>)}
                    </div>}
                    <input type="hidden" name="appointment_slot_id" value={selectedSlotId} />
                    {fieldErrors.appointment_slot_id && <p className="booking-error" role="alert">{fieldErrors.appointment_slot_id[0]}</p>}
                  </div>
                </div>
                {slots.length > 0 && <p className="demo-availability-note"><i className="fa-solid fa-circle-info" /> Sample appointment times are seeded for testing and are not confirmed by the center.</p>}
                {depositIsConfigured
                  ? <div className="deposit-summary"><strong>Deposit due now: {Number(selectedProcedure.deposit_amount).toFixed(3)} JOD</strong><span>{Number(selectedProcedure.deposit_percentage).toFixed(2)}% of the {Number(selectedProcedure.full_price).toFixed(3)} JOD scan price. Your appointment stays pending until the center confirms it.</span><span className="online-payment-only"><i className="fa-brands fa-stripe-s" /> Secure online card payment through Stripe only. Cash is not accepted.</span><span className="test-payment-note">Stripe test mode: no real money will be charged. If the center declines, the test deposit is refunded.</span></div>
                  : <p className="deposit-summary">{selectedProcedure?.is_generic ? 'The center has not listed a specific scan type yet. Contact the center before booking.' : 'The center has not set the full scan price and deposit for this procedure yet.'}</p>}
                <label className="booking-notes">Notes (optional)<textarea name="notes" rows="3" maxLength="2000" placeholder="Add a note for the center" /></label>
                {bookingError && <p className="booking-error" role="alert">{bookingError}</p>}
                {fieldErrors.medical_procedure_id && <p role="alert">{fieldErrors.medical_procedure_id[0]}</p>}
                {!slots.length || !procedures.length
                  ? <p className="booking-empty">No online appointment times are currently available. {center.phone && <a href={`tel:${center.phone.replace(/[^+\d]/g, '')}`}>Call the center to request a time</a>}</p>
                  : <button className="confirm-button" type="submit" disabled={booking || !depositIsConfigured || !selectedSlotId}><i className="fa-brands fa-stripe-s" /> {booking ? 'Opening secure checkout…' : 'Continue to secure Stripe payment'}</button>}
              </form>
            ) : authLoading ? <p>Checking your sign-in…</p> : user ? <p>Sign in with a patient account to request an appointment.</p> : <p><Link to="/patient/login">Sign in as a patient</Link> to request an appointment. <Link to="/patient/register">Create an account</Link></p>}
          </section>
        </div>
      </section>
    </SiteLayout>
  )
}
