import { useLocale } from '../useLanguage'
import { useEffect, useState } from 'react'
import { Link, Navigate } from 'react-router-dom'
import api, { getErrorMessage } from '../api'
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
  const locale = useLocale()
  const { user, authLoading } = useAuth()
  const [profile, setProfile] = useState(emptyProfile)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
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
        medical_conditions: data.patient.medical_conditions ?? [],
        allergies: data.patient.allergies ?? [],
        surgeries: data.patient.surgeries ?? [],
        medications: data.patient.medications ?? [],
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

  function formatAppointmentDate(value) {
    if (!value) return 'Not scheduled'
    const date = new Date(value)
    return Number.isNaN(date.getTime()) ? 'Not scheduled' : date.toLocaleString(locale, { dateStyle: 'medium', timeStyle: 'short' })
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
              <p>Your account overview, bookings, and payments.</p>
            </div>
          </div>
        </div>

        {error && <p className="profile-message profile-message-error" role="alert">{error}</p>}

        <section className="profile-card account-summary" aria-labelledby="account-summary-title">
          <div className="bookings-heading">
            <div><p className="profile-eyebrow">YOUR DETAILS</p><h2 id="account-summary-title">Account information</h2></div>
            <Link className="settings-back-link" to="/patient/settings"><i className="fa-solid fa-gear" aria-hidden="true" />Edit settings</Link>
          </div>
          <dl className="booking-details">
            <div><dt>Full name</dt><dd>{profile.name || '—'}</dd></div>
            <div><dt>Email address</dt><dd>{profile.email || '—'}</dd></div>
            <div><dt>National number</dt><dd>{profile.national_number || '—'}</dd></div>
            <div><dt>Date of birth</dt><dd>{profile.date_of_birth || '—'}</dd></div>
            <div><dt>Phone number</dt><dd>{profile.phone || '—'}</dd></div>
            <div><dt>Address</dt><dd>{profile.address || '—'}</dd></div>
          </dl>
        </section>

        <section className="profile-card account-summary" aria-labelledby="medical-history-title">
          <div className="bookings-heading">
            <div><p className="profile-eyebrow">YOUR HEALTH</p><h2 id="medical-history-title">Medical history</h2></div>
            <Link className="settings-back-link" to="/patient/settings#medical-history"><i className="fa-solid fa-pen" aria-hidden="true" />Edit medical history</Link>
          </div>
          <dl className="booking-details">
            <div><dt>Conditions and diseases</dt><dd>{profile.medical_conditions?.length ? profile.medical_conditions.join(', ') : 'None added'}</dd></div>
            <div><dt>Allergies</dt><dd>{profile.allergies?.length ? profile.allergies.map((allergy) => allergy.allergy_name).join(', ') : 'None added'}</dd></div>
            <div><dt>Previous surgeries</dt><dd>{profile.surgeries?.length ? profile.surgeries.join(', ') : 'None added'}</dd></div>
            <div><dt>Current medications</dt><dd>{profile.medications?.length ? profile.medications.join(', ') : 'None added'}</dd></div>
          </dl>
          <p className="profile-help medical-history-note">Keep this information up to date. It does not replace professional medical advice.</p>
        </section>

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

      </section>
    </SiteLayout>
  )
}
