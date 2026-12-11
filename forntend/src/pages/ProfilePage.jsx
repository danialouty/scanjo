import { useEffect, useState } from 'react'
import { Navigate, useNavigate } from 'react-router-dom'
import api, { getErrorMessage, getFieldErrors } from '../api'
import { useAuth } from '../auth/useAuth'
import { SiteLayout } from '../components/SiteLayout'

const emptyProfile = {
  name: '',
  email: '',
  national_number: '',
  date_of_birth: '',
  sex: '',
  phone: '',
  address: '',
}

export default function ProfilePage() {
  const { user, authLoading, updateProfile, logout } = useAuth()
  const navigate = useNavigate()
  const [profile, setProfile] = useState(emptyProfile)
  const [loading, setLoading] = useState(true)
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState('')
  const [logoutError, setLogoutError] = useState('')
  const [fieldErrors, setFieldErrors] = useState({})
  const [success, setSuccess] = useState('')
  const [appointments, setAppointments] = useState([])
  const [appointmentsLoading, setAppointmentsLoading] = useState(true)
  const [appointmentsError, setAppointmentsError] = useState('')
  const [payments, setPayments] = useState([])
  const [paymentsLoading, setPaymentsLoading] = useState(true)
  const [paymentsError, setPaymentsError] = useState('')

  useEffect(() => {
    if (!user || user.role !== 'patient') return

    api.get('/patient/profile')
      .then(({ data }) => setProfile({
        name: data.user.name ?? '',
        email: data.user.email ?? '',
        national_number: data.patient.national_number ?? '',
        date_of_birth: data.patient.date_of_birth?.slice(0, 10) ?? '',
        sex: data.patient.sex ?? '',
        phone: data.patient.phone ?? '',
        address: data.patient.address ?? '',
      }))
      .catch((requestError) => setError(getErrorMessage(requestError, 'Could not load your profile.')))
      .finally(() => setLoading(false))

    api.get('/patient/appointments')
      .then(({ data }) => setAppointments(data.data ?? []))
      .catch((requestError) => setAppointmentsError(getErrorMessage(requestError, 'Could not load your bookings.')))
      .finally(() => setAppointmentsLoading(false))

    api.get('/patient/payments')
      .then(({ data }) => setPayments(data.data ?? []))
      .catch((requestError) => setPaymentsError(getErrorMessage(requestError, 'Could not load your payments.')))
      .finally(() => setPaymentsLoading(false))
  }, [user])

  if (authLoading) {
    return <SiteLayout><section className="profile-page"><div className="profile-card">Loading your profile…</div></section></SiteLayout>
  }

  if (!user || user.role !== 'patient') {
    return <Navigate to="/patient/login" replace state={{ from: '/patient/profile' }} />
  }

  function updateField(event) {
    setProfile((current) => ({ ...current, [event.target.name]: event.target.value }))
  }

  async function saveProfile(event) {
    event.preventDefault()
    setSaving(true)
    setError('')
    setSuccess('')
    setFieldErrors({})

    const form = event.currentTarget
    const details = Object.fromEntries(new FormData(form))
    if (!details.password) {
      delete details.password
      delete details.password_confirmation
      delete details.current_password
    }

    try {
      const data = await updateProfile(details)
      setProfile((current) => ({
        ...current,
        name: data.user.name,
        email: data.user.email,
        national_number: data.patient.national_number,
        date_of_birth: data.patient.date_of_birth?.slice(0, 10) ?? '',
        sex: data.patient.sex ?? '',
        phone: data.patient.phone ?? '',
        address: data.patient.address ?? '',
      }))
      form.querySelectorAll('input[type="password"]').forEach((input) => { input.value = '' })
      setSuccess('Your profile has been saved.')
    } catch (requestError) {
      setError(getErrorMessage(requestError, 'Could not save your profile. Please try again.'))
      setFieldErrors(getFieldErrors(requestError))
    } finally {
      setSaving(false)
    }
  }

  async function signOut() {
    setLogoutError('')
    try {
      await logout()
      navigate('/patient/login', { replace: true })
    } catch (requestError) {
      setLogoutError(getErrorMessage(requestError, 'Could not sign out. Please try again.'))
    }
  }

  function formatAppointmentDate(value) {
    if (!value) return 'Not scheduled'
    const date = new Date(value)
    return Number.isNaN(date.getTime()) ? 'Not scheduled' : date.toLocaleString(undefined, { dateStyle: 'medium', timeStyle: 'short' })
  }

  function formatPaymentAmount(payment) {
    const amount = Number(payment.amount)
    return `${Number.isFinite(amount) ? amount.toFixed(2) : payment.amount} ${payment.currency || 'JOD'}`
  }

  if (loading) {
    return <SiteLayout><section className="profile-page"><div className="profile-card">Loading your profile…</div></section></SiteLayout>
  }

  return (
    <SiteLayout footerDescription="Keep your ScanJO account details up to date.">
      <section className="profile-page">
        <div className="profile-heading">
          <div className="profile-identity">
            <div className="profile-avatar-large" role="img" aria-label={`${profile.name || user.name}'s profile photo`}>
              {Array.from(profile.name?.trim() || user.name?.trim() || '?')[0].toLocaleUpperCase()}
            </div>
            <div>
              <p className="profile-eyebrow">YOUR ACCOUNT</p>
              <h1>My profile</h1>
              <p>View and update your personal and patient information.</p>
            </div>
          </div>
          <button className="profile-signout" type="button" onClick={signOut}>Sign out</button>
        </div>

        <section className="profile-card bookings-card" aria-labelledby="my-bookings-title">
          <div className="bookings-heading">
            <div>
              <p className="profile-eyebrow">YOUR APPOINTMENTS</p>
              <h2 id="my-bookings-title">My bookings</h2>
            </div>
            {!appointmentsLoading && <span className="booking-count">{appointments.length}</span>}
          </div>
          {appointmentsLoading
            ? <p className="profile-help">Loading your bookings…</p>
            : appointmentsError
              ? <p className="profile-message profile-message-error" role="alert">{appointmentsError}</p>
              : appointments.length === 0
                ? <p className="profile-help">You do not have any bookings yet.</p>
                : <div className="booking-list">{appointments.map((appointment) => {
                  const center = appointment.slot?.center_device?.medical_center
                  const device = appointment.slot?.center_device?.medical_device
                  return (
                    <article className="booking-item" key={appointment.id}>
                      <div className="booking-item-top">
                        <h3>{appointment.procedure?.name || 'Medical scan'}</h3>
                        <span className={`booking-status booking-status-${appointment.status}`}>{appointment.status}</span>
                      </div>
                      <dl className="booking-details">
                        <div><dt>Center</dt><dd>{center?.name || 'Center information unavailable'}</dd></div>
                        {center?.city && <div><dt>City</dt><dd>{center.city}</dd></div>}
                        {device?.name && <div><dt>Device</dt><dd>{device.name}</dd></div>}
                        <div><dt>Starts</dt><dd>{formatAppointmentDate(appointment.slot?.starts_at)}</dd></div>
                        <div><dt>Ends</dt><dd>{formatAppointmentDate(appointment.slot?.ends_at)}</dd></div>
                        {appointment.notes && <div className="booking-note"><dt>Notes</dt><dd>{appointment.notes}</dd></div>}
                      </dl>
                    </article>
                  )
                })}</div>}
        </section>

        <section className="profile-card payments-card" aria-labelledby="my-payments-title">
          <div className="bookings-heading">
            <div>
              <p className="profile-eyebrow">YOUR TRANSACTIONS</p>
              <h2 id="my-payments-title">My payments</h2>
            </div>
            {!paymentsLoading && <span className="booking-count">{payments.length}</span>}
          </div>
          {paymentsLoading
            ? <p className="profile-help">Loading your payments…</p>
            : paymentsError
              ? <p className="profile-message profile-message-error" role="alert">{paymentsError}</p>
              : payments.length === 0
                ? <p className="profile-help">There are no payments linked to your bookings yet.</p>
                : <div className="booking-list">{payments.map((payment) => {
                  const appointment = payment.appointment
                  const center = appointment?.slot?.center_device?.medical_center
                  return (
                    <article className="booking-item payment-item" key={payment.id}>
                      <div className="booking-item-top">
                        <h3>{formatPaymentAmount(payment)}</h3>
                        <span className={`booking-status payment-status-${payment.status}`}>{payment.status}</span>
                      </div>
                      <dl className="booking-details">
                        <div><dt>For</dt><dd>{appointment?.procedure?.name || 'Medical scan booking'}</dd></div>
                        {center?.name && <div><dt>Center</dt><dd>{center.name}</dd></div>}
                        <div><dt>Payment method</dt><dd>{payment.payment_method || 'Not specified'}</dd></div>
                        <div><dt>Payment date</dt><dd>{formatAppointmentDate(payment.created_at)}</dd></div>
                        {payment.transaction_reference && <div><dt>Reference</dt><dd>{payment.transaction_reference}</dd></div>}
                      </dl>
                    </article>
                  )
                })}</div>}
        </section>

        <form className="profile-card" onSubmit={saveProfile}>
          {success && <p className="profile-message profile-message-success" role="status">{success}</p>}
          {error && <p className="profile-message profile-message-error" role="alert">{error}</p>}
          {logoutError && <p className="profile-message profile-message-error" role="alert">{logoutError}</p>}

          <section className="profile-section">
            <h2>Account information</h2>
            <div className="profile-grid">
              <label className="profile-field">
                <span>Full name</span>
                <input name="name" value={profile.name} onChange={updateField} autoComplete="name" required />
                {fieldErrors.name && <small>{fieldErrors.name[0]}</small>}
              </label>
              <label className="profile-field">
                <span>Email address</span>
                <input name="email" type="email" value={profile.email} onChange={updateField} autoComplete="email" required />
                {fieldErrors.email && <small>{fieldErrors.email[0]}</small>}
              </label>
            </div>
          </section>

          <section className="profile-section">
            <h2>Patient information</h2>
            <div className="profile-grid">
              <label className="profile-field">
                <span>National number</span>
                <input name="national_number" value={profile.national_number} onChange={updateField} autoComplete="off" required />
                {fieldErrors.national_number && <small>{fieldErrors.national_number[0]}</small>}
              </label>
              <label className="profile-field">
                <span>Date of birth</span>
                <input name="date_of_birth" type="date" value={profile.date_of_birth} onChange={updateField} required />
                {fieldErrors.date_of_birth && <small>{fieldErrors.date_of_birth[0]}</small>}
              </label>
              <label className="profile-field">
                <span>Phone number</span>
                <input name="phone" type="tel" value={profile.phone} onChange={updateField} autoComplete="tel" required />
                {fieldErrors.phone && <small>{fieldErrors.phone[0]}</small>}
              </label>
              <label className="profile-field">
                <span>Sex</span>
                <select name="sex" value={profile.sex} onChange={updateField}>
                  <option value="">Prefer not to say</option>
                  <option value="female">Female</option>
                  <option value="male">Male</option>
                </select>
                {fieldErrors.sex && <small>{fieldErrors.sex[0]}</small>}
              </label>
              <label className="profile-field profile-field-wide">
                <span>Address</span>
                <input name="address" value={profile.address} onChange={updateField} autoComplete="street-address" />
                {fieldErrors.address && <small>{fieldErrors.address[0]}</small>}
              </label>
            </div>
          </section>

          <section className="profile-section">
            <h2>Change password</h2>
            <p className="profile-help">Leave these fields blank to keep your current password.</p>
            <div className="profile-grid">
              <label className="profile-field">
                <span>Current password</span>
                <input name="current_password" type="password" autoComplete="current-password" />
                {fieldErrors.current_password && <small>{fieldErrors.current_password[0]}</small>}
              </label>
              <label className="profile-field">
                <span>New password</span>
                <input name="password" type="password" autoComplete="new-password" />
                {fieldErrors.password && <small>{fieldErrors.password[0]}</small>}
              </label>
              <label className="profile-field">
                <span>Confirm new password</span>
                <input name="password_confirmation" type="password" autoComplete="new-password" />
              </label>
            </div>
          </section>

          <div className="profile-actions">
            <button className="profile-save" type="submit" disabled={saving}>{saving ? 'Saving…' : 'Save changes'}</button>
          </div>
        </form>
      </section>
    </SiteLayout>
  )
}
