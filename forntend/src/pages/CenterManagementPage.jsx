import { useLocale } from '../useLanguage'
import { useEffect, useMemo, useState } from 'react'
import api, { getErrorMessage } from '../api'
import { useAuth } from '../auth/useAuth'
import { SiteLayout } from '../components/SiteLayout'



export default function CenterManagementPage() {
  const locale = useLocale()
  const formatDate = (date) => new Intl.DateTimeFormat(locale, { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(date))
  const { user, authLoading } = useAuth()
  const [centers, setCenters] = useState([])
  const [centerId, setCenterId] = useState('')
  const [error, setError] = useState('')
  const [message, setMessage] = useState('')
  const [saving, setSaving] = useState(false)
  const [slotForm, setSlotForm] = useState({ center_device_id: '', starts_at: '', ends_at: '' })
  const center = useMemo(() => centers.find((item) => String(item.id) === String(centerId)) || centers[0], [centers, centerId])
  const bookingRequests = center?.devices.flatMap((device) => device.slots.flatMap((slot) => slot.appointments.map((appointment) => ({ ...appointment, slotId: slot.id, startsAt: slot.starts_at, deviceName: device.name })))) || []
  const bookableProcedures = center?.procedures.filter((procedure) => !procedure.is_generic) || []

  function load(signal) {
    return api.get('/center/management', { signal }).then(({ data }) => {
      setCenters(data.centers || [])
      setCenterId((current) => current || String(data.centers?.[0]?.id || ''))
      setError('')
    }).catch(requestError => {
      if (!signal?.aborted) setError(getErrorMessage(requestError, 'Could not load your center schedule.'))
    })
  }

  useEffect(() => {
    if (!['admin', 'super_admin'].includes(user?.role)) return
    const controller = new AbortController()
    load(controller.signal)
    return () => controller.abort()
  }, [user])

  async function savePricing(event, procedure) {
    event.preventDefault()
    const form = new FormData(event.currentTarget)
    setSaving(true); setError(''); setMessage('')
    try {
      await api.put(`/center/management/centers/${center.id}/procedures/${procedure.id}/pricing`, Object.fromEntries(form))
      setMessage('Pricing and deposit updated.')
      await load()
    } catch (requestError) { setError(getErrorMessage(requestError, 'Could not update scan pricing.')) }
    finally { setSaving(false) }
  }

  async function createSlot(event) {
    event.preventDefault()
    setSaving(true); setError(''); setMessage('')
    try {
      await api.post('/center/management/slots', {
        ...slotForm,
        starts_at: new Date(slotForm.starts_at).toISOString(),
        ends_at: new Date(slotForm.ends_at).toISOString(),
      })
      setSlotForm((current) => ({ ...current, starts_at: '', ends_at: '' }))
      setMessage('Appointment slot published.')
      await load()
    } catch (requestError) { setError(getErrorMessage(requestError, 'Could not publish this slot.')) }
    finally { setSaving(false) }
  }

  async function addProcedure(event, deviceId) {
    event.preventDefault()
    const form = new FormData(event.currentTarget)
    setSaving(true); setError(''); setMessage('')
    try { const { data } = await api.post(`/center/management/devices/${deviceId}/procedures`, Object.fromEntries(form)); setMessage(data.message); await load() }
    catch (requestError) { setError(getErrorMessage(requestError, 'Could not add this scan type.')) }
    finally { setSaving(false) }
  }

  async function updateDeviceStatus(event, deviceId) {
    event.preventDefault()
    const form = new FormData(event.currentTarget)
    setSaving(true); setError(''); setMessage('')
    try { const { data } = await api.patch(`/center/management/devices/${deviceId}/status`, Object.fromEntries(form)); setMessage(data.message); await load() }
    catch (requestError) { setError(getErrorMessage(requestError, 'Could not update the device status.')) }
    finally { setSaving(false) }
  }

  async function deleteSlot(slotId) {
    setError(''); setMessage('')
    try { await api.delete(`/center/management/slots/${slotId}`); setMessage('Appointment slot removed.'); await load() }
    catch (requestError) { setError(getErrorMessage(requestError, 'Could not remove this slot.')) }
  }

  async function updateAppointment(appointmentId, status) {
    setError(''); setMessage('')
    try { const { data } = await api.patch(`/center/management/appointments/${appointmentId}`, { status }); setMessage(data.message); await load() }
    catch (requestError) { setError(getErrorMessage(requestError, 'Could not update this booking.')) }
  }

  if (authLoading) return <SiteLayout><main className="center-management-page"><p>Loading…</p></main></SiteLayout>
  if (!user || !['admin', 'super_admin'].includes(user.role)) return <SiteLayout><main className="center-management-page"><section className="management-card"><h1>Center staff sign in</h1><p>Sign in with the center administrator account to manage published appointments and pricing.</p></section></main></SiteLayout>

  return <SiteLayout><main className="center-management-page">
    <header className="management-heading"><span className="eyebrow">CENTER PORTAL</span><h1>Appointments & deposits</h1><p>Publish available times and set the deposit percentage for each scan.</p></header>
    {error && <p className="management-alert" role="alert">{error}</p>}{message && <p className="management-success" role="status">{message}</p>}
    {centers.length > 1 && <label className="management-center-select">Center<select value={centerId} onChange={(event) => setCenterId(event.target.value)}>{centers.map((item) => <option value={item.id} key={item.id}>{item.name}</option>)}</select></label>}
    {!center && !error ? <section className="management-card"><h2>No center is assigned to this account</h2><p>Ask the ScanJO administrator to link your account to a medical center.</p></section> : center && <>
      <h2 className="management-center-name">{center.name}</h2>
      <section className="management-card"><div className="management-title"><div><span className="eyebrow">DEVICES & SCAN TYPES</span><h2>Confirm what your center offers</h2></div><p>For a general radiology device, add only the specific examinations the center actually performs. Patients can only book a listed scan type.</p></div>
        <div className="management-device-list">{center.devices.map((device) => <article key={device.id}><div className="management-device-heading"><div><strong>{device.name}</strong><span>{device.type}</span></div><form onSubmit={(event) => updateDeviceStatus(event, device.id)}><select name="status" defaultValue={device.status}><option value="available">Available</option><option value="maintenance">Maintenance</option><option value="unavailable">Unavailable</option></select><button className="management-secondary" disabled={saving}>Save status</button></form></div><form className="add-procedure-form" onSubmit={(event) => addProcedure(event, device.id)}><label>Add a scan type<select name="medical_procedure_id" required defaultValue=""><option value="" disabled>Select an examination</option>{device.available_procedures.map((procedure) => <option value={procedure.id} key={procedure.id}>{procedure.name}</option>)}</select></label><button className="management-button" disabled={saving || !device.available_procedures.length}>Add scan type</button>{!device.available_procedures.length && <small>All compatible catalog scan types are already assigned.</small>}</form></article>)}</div>
      </section>
      <section className="management-card"><div className="management-title"><div><span className="eyebrow">SCAN PRICES</span><h2>Set the first payment</h2></div><p>Customers pay the deposit online before the center confirms the appointment. Values are in JOD.</p></div>
        {bookableProcedures.map((procedure) => <form className="pricing-row" key={procedure.id} onSubmit={(event) => savePricing(event, procedure)}><div><strong>{procedure.name}</strong><small>Full scan price and deposit rate</small></div><label>Full price (JOD)<input name="full_price" type="number" min="0.001" step="0.001" defaultValue={procedure.full_price || ''} required /></label><label>Deposit %<input name="deposit_percentage" type="number" min="0.01" max="100" step="0.01" defaultValue={procedure.deposit_percentage || ''} required /></label><button className="management-button" disabled={saving}>Save</button></form>)}
        {!bookableProcedures.length && <p>Add an exact scan type above before setting a price or accepting online bookings.</p>}
      </section>
      <section className="management-card"><div className="management-title"><div><span className="eyebrow">AVAILABILITY</span><h2>Publish appointment times</h2></div><p>Each device can have one booking per time slot.</p></div>
        <form className="slot-form" onSubmit={createSlot}><label>Device<select required value={slotForm.center_device_id} onChange={(event) => setSlotForm({ ...slotForm, center_device_id: event.target.value })}><option value="">Select a device</option>{center.devices.map((device) => <option value={device.id} key={device.id}>{device.name} · {device.type}</option>)}</select></label><label>Start<input required type="datetime-local" value={slotForm.starts_at} onChange={(event) => setSlotForm({ ...slotForm, starts_at: event.target.value })} /></label><label>End<input required type="datetime-local" value={slotForm.ends_at} onChange={(event) => setSlotForm({ ...slotForm, ends_at: event.target.value })} /></label><button className="management-button" disabled={saving}>Publish time</button></form>
        <div className="management-slots">{center.devices.flatMap((device) => device.slots.map((slot) => ({ ...slot, deviceName: device.name }))).length === 0 ? <p>No appointment times have been published yet.</p> : center.devices.flatMap((device) => device.slots.map((slot) => ({ ...slot, deviceName: device.name }))).map((slot) => <article key={slot.id}><div><strong>{formatDate(slot.starts_at)}</strong><span>{slot.deviceName} · {slot.status}</span></div>{slot.status === 'available' && <button type="button" onClick={() => deleteSlot(slot.id)}>Remove</button>}</article>)}</div>
      </section>
      <section className="management-card"><div className="management-title"><div><span className="eyebrow">PATIENT REQUESTS</span><h2>Booking requests</h2></div><p>Review paid deposits, then confirm or decline the request. Declining triggers a test refund.</p></div>
        {!bookingRequests.length ? <p>No booking requests yet.</p> : <div className="management-slots">{bookingRequests.map((appointment) => <article key={appointment.id}><div><strong>{appointment.procedure_name} · {appointment.patient_name}</strong><span>{formatDate(appointment.startsAt)} · {appointment.deviceName} · Payment: {appointment.payment_status} · {appointment.payment_amount ? `${Number(appointment.payment_amount).toFixed(3)} ${appointment.currency}` : ''}</span></div>{appointment.status === 'pending' && appointment.payment_status === 'successful' ? <div className="request-actions"><button type="button" onClick={() => updateAppointment(appointment.id, 'confirmed')}>Confirm</button><button type="button" onClick={() => updateAppointment(appointment.id, 'rejected')}>Decline & refund</button></div> : <span className={`request-status request-${appointment.status}`}>{appointment.status}</span>}</article>)}</div>}
      </section>
    </>}
  </main></SiteLayout>
}
