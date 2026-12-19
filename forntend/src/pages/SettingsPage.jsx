import { useEffect, useState } from 'react'
import { Link, Navigate } from 'react-router-dom'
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
  medical_conditions: '',
  allergies: '',
  surgeries: '',
  medications: '',
}

const listToText = (items) => (items ?? []).map((item) => typeof item === 'string' ? item : item.allergy_name).filter(Boolean).join('\n')
const textToList = (value) => value.split(/[\n,،]+/).map((item) => item.trim()).filter(Boolean)

export default function SettingsPage() {
  const { user, authLoading, updateProfile } = useAuth()
  const [profile, setProfile] = useState(emptyProfile)
  const [loading, setLoading] = useState(true)
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState('')
  const [fieldErrors, setFieldErrors] = useState({})
  const [success, setSuccess] = useState('')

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
        medical_conditions: listToText(data.patient.medical_conditions),
        allergies: listToText(data.patient.allergies),
        surgeries: listToText(data.patient.surgeries),
        medications: listToText(data.patient.medications),
      }))
      .catch((requestError) => setError(getErrorMessage(requestError, 'Could not load your settings.')))
      .finally(() => setLoading(false))
  }, [user])

  if (authLoading) {
    return <SiteLayout><section className="profile-page"><div className="profile-card">Loading your settings…</div></section></SiteLayout>
  }

  if (!user || user.role !== 'patient') {
    return <Navigate to="/patient/login" replace state={{ from: '/patient/settings' }} />
  }

  function updateField(event) {
    setProfile((current) => ({ ...current, [event.target.name]: event.target.value }))
  }

  async function saveSettings(event) {
    event.preventDefault()
    setSaving(true)
    setError('')
    setSuccess('')
    setFieldErrors({})

    const form = event.currentTarget
    const details = Object.fromEntries(new FormData(form))
    for (const field of ['medical_conditions', 'allergies', 'surgeries', 'medications']) {
      details[field] = textToList(details[field] ?? '')
    }
    if (!details.password) {
      delete details.password
      delete details.password_confirmation
      delete details.current_password
    }

    try {
      const data = await updateProfile(details)
      setProfile({
        name: data.user.name,
        email: data.user.email,
        national_number: data.patient.national_number,
        date_of_birth: data.patient.date_of_birth?.slice(0, 10) ?? '',
        sex: data.patient.sex ?? '',
        phone: data.patient.phone ?? '',
        address: data.patient.address ?? '',
        medical_conditions: listToText(data.patient.medical_conditions),
        allergies: listToText(data.patient.allergies),
        surgeries: listToText(data.patient.surgeries),
        medications: listToText(data.patient.medications),
      })
      form.querySelectorAll('input[type="password"]').forEach((input) => { input.value = '' })
      setSuccess('Your settings have been saved.')
    } catch (requestError) {
      setError(getErrorMessage(requestError, 'Could not save your settings. Please try again.'))
      setFieldErrors(getFieldErrors(requestError))
    } finally {
      setSaving(false)
    }
  }

  if (loading) {
    return <SiteLayout><section className="profile-page"><div className="profile-card">Loading your settings…</div></section></SiteLayout>
  }

  return (
    <SiteLayout footerDescription="Manage your ScanJO account details and security settings.">
      <section className="profile-page">
        <div className="profile-heading">
          <div>
            <p className="profile-eyebrow">ACCOUNT PREFERENCES</p>
            <h1 className="settings-title">Settings</h1>
            <p>Update your personal details, medical history, and account security.</p>
          </div>
          <Link className="settings-back-link" to="/patient/profile">
            <i className="fa-solid fa-arrow-left" aria-hidden="true" />Back to profile
          </Link>
        </div>

        <form className="profile-card settings-form" onSubmit={saveSettings}>
          {success && <p className="profile-message profile-message-success" role="status">{success}</p>}
          {error && <p className="profile-message profile-message-error" role="alert">{error}</p>}

          <section className="profile-section">
            <div className="settings-section-heading">
              <span className="settings-section-icon"><i className="fa-regular fa-user" aria-hidden="true" /></span>
              <div><h2>Personal information</h2><p>These details are used for your patient account.</p></div>
            </div>
            <div className="profile-grid">
              <label className="profile-field"><span>Full name</span><input name="name" value={profile.name} onChange={updateField} autoComplete="name" required />{fieldErrors.name && <small>{fieldErrors.name[0]}</small>}</label>
              <label className="profile-field"><span>Email address</span><input name="email" type="email" value={profile.email} onChange={updateField} autoComplete="email" required />{fieldErrors.email && <small>{fieldErrors.email[0]}</small>}</label>
              <label className="profile-field"><span>National number</span><input name="national_number" value={profile.national_number} onChange={updateField} autoComplete="off" required />{fieldErrors.national_number && <small>{fieldErrors.national_number[0]}</small>}</label>
              <label className="profile-field"><span>Date of birth</span><input name="date_of_birth" type="date" value={profile.date_of_birth} onChange={updateField} required />{fieldErrors.date_of_birth && <small>{fieldErrors.date_of_birth[0]}</small>}</label>
              <label className="profile-field"><span>Phone number</span><input name="phone" type="tel" value={profile.phone} onChange={updateField} autoComplete="tel" required />{fieldErrors.phone && <small>{fieldErrors.phone[0]}</small>}</label>
              <label className="profile-field"><span>Sex</span><select name="sex" value={profile.sex} onChange={updateField}><option value="">Prefer not to say</option><option value="female">Female</option><option value="male">Male</option></select>{fieldErrors.sex && <small>{fieldErrors.sex[0]}</small>}</label>
              <label className="profile-field profile-field-wide"><span>Address</span><input name="address" value={profile.address} onChange={updateField} autoComplete="street-address" />{fieldErrors.address && <small>{fieldErrors.address[0]}</small>}</label>
            </div>
          </section>

          <section className="profile-section" id="medical-history">
            <div className="settings-section-heading">
              <span className="settings-section-icon"><i className="fa-solid fa-heart-pulse" aria-hidden="true" /></span>
              <div><h2>Medical history</h2><p>This information belongs to your private patient profile. Enter one item per line.</p></div>
            </div>
            <div className="profile-grid">
              <label className="profile-field"><span>Conditions and diseases</span><textarea name="medical_conditions" value={profile.medical_conditions} onChange={updateField} rows="4" placeholder="For example: asthma, diabetes" />{fieldErrors.medical_conditions && <small>{fieldErrors.medical_conditions[0]}</small>}</label>
              <label className="profile-field"><span>Allergies</span><textarea name="allergies" value={profile.allergies} onChange={updateField} rows="4" placeholder="For example: penicillin, peanuts" />{fieldErrors.allergies && <small>{fieldErrors.allergies[0]}</small>}</label>
              <label className="profile-field"><span>Previous surgeries</span><textarea name="surgeries" value={profile.surgeries} onChange={updateField} rows="4" placeholder="Add surgery name and year if known" />{fieldErrors.surgeries && <small>{fieldErrors.surgeries[0]}</small>}</label>
              <label className="profile-field"><span>Current medications</span><textarea name="medications" value={profile.medications} onChange={updateField} rows="4" placeholder="For example: medicine name and dose" />{fieldErrors.medications && <small>{fieldErrors.medications[0]}</small>}</label>
            </div>
          </section>

          <section className="profile-section">
            <div className="settings-section-heading">
              <span className="settings-section-icon"><i className="fa-solid fa-lock" aria-hidden="true" /></span>
              <div><h2>Password and security</h2><p>Leave the password fields blank if you do not want to change it.</p></div>
            </div>
            <div className="profile-grid">
              <label className="profile-field"><span>Current password</span><input name="current_password" type="password" autoComplete="current-password" />{fieldErrors.current_password && <small>{fieldErrors.current_password[0]}</small>}</label>
              <label className="profile-field"><span>New password</span><input name="password" type="password" autoComplete="new-password" />{fieldErrors.password && <small>{fieldErrors.password[0]}</small>}</label>
              <label className="profile-field"><span>Confirm new password</span><input name="password_confirmation" type="password" autoComplete="new-password" /></label>
            </div>
          </section>

          <div className="profile-actions"><button className="profile-save" type="submit" disabled={saving}>{saving ? 'Saving…' : 'Save settings'}</button></div>
        </form>
      </section>
    </SiteLayout>
  )
}
