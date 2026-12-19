import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import api, { getErrorMessage, getFieldErrors } from '../api'
import { useAuth } from '../auth/useAuth'
import { SiteLayout } from '../components/SiteLayout'
import { useLanguage } from '../useLanguage'

import ReferralPlanner from '../components/ReferralPlanner'

const introduction = {
  ar: {
    title: 'دليل الفحوصات',
    description: 'ارفع الورقة اللي أعطاك إياها الدكتور. بنحاول نقرأ اسم الفحص المكتوب فيها، وبنوضح لك كيف تستعد له، وبنقترح لك مراكز حسب مكان سكنك.',
    heading: 'كيف تستخدم دليل الفحوصات؟',
    steps: [
      ['ارفع طلب الفحص', 'سجّل الدخول وارفع صورة واضحة للورقة كاملة أو ملف PDF.'],
      ['اعرف فحصك وكيف تستعد له', 'اضغط على «اقرأ طلب الفحص واقترح المراكز»، وتأكد إن اسم الفحص الظاهر نفس المكتوب بورقة الطبيب.'],
      ['قارن بين المراكز', 'شوف أي مراكز بتعمل الفحص، وتفقّد المواعيد المتاحة فيها.'],
    ],
  },
  en: {
    title: 'Scan Guide',
    description: 'Upload the paper your doctor gave you. We’ll try to read the scan name, show you how to prepare, and suggest centers based on where you live.',
    heading: 'How to use Scan Guide',
    steps: [
      ['Upload scan request', 'Sign in and upload a clear photo or PDF of the whole page.'],
      ['See your scan and how to prepare', 'Click “Read scan request & find centers”. Check that the scan name matches your doctor’s paper.'],
      ['Compare centers', 'See which centers offer the scan and check their available appointments.'],
    ],
  },
}

const stepIcons = ['fa-upload', 'fa-magnifying-glass', 'fa-location-dot']

export default function PrescriptionPage() {
  const language = useLanguage()
  const intro = introduction[language]
  const [file, setFile] = useState(null)
  const { user, authLoading } = useAuth()

  const [prescriptions, setPrescriptions] = useState([])
  const [error, setError] = useState('')
  const [message, setMessage] = useState('')
  const [fieldErrors, setFieldErrors] = useState({})
  const [uploading, setUploading] = useState(false)

  useEffect(() => {
    if (user?.role === 'patient') {
      api.get('/public/prescriptions')
        .then(({ data }) => setPrescriptions(data.prescriptions))
        .catch((requestError) => setError(getErrorMessage(requestError, 'Could not load your saved scan requests.')))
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


      const response = await api.get('/public/prescriptions')
      setPrescriptions(response.data.prescriptions)
    } catch (requestError) {
      setError(getErrorMessage(requestError, 'Could not save your scan request.'))
      setFieldErrors(getFieldErrors(requestError))
    } finally {
      setUploading(false)
    }
  }

  const patient = user?.role === 'patient'
  return (
    <SiteLayout footerDescription="Understand your scan request and find your next step.">
      <main id="prescription" className="rx-page container">
        <div className="rx-intro" lang={language} translate="no">
          <div className="rx-hero">
            <div>
              <h1>{intro.title}</h1>
              <p>{intro.description}</p>
            </div>
            <div className="rx-hero-icon" aria-hidden="true"><i className="fa-solid fa-file-medical" /></div>
          </div>
          <section className="rx-help" aria-labelledby="rx-how">
            <h2 id="rx-how">{intro.heading}</h2>
            <ol role="list">
              {intro.steps.map(([title, description], index) => (
                <li key={stepIcons[index]}>
                  <i aria-hidden="true" className={`fa-solid ${stepIcons[index]}`} />
                  <div><strong>{title}</strong><p>{description}</p></div>
                </li>
              ))}
            </ol>
          </section>
        </div>
        <div className="rx-grid">
          <section className="rx-panel rx-upload" aria-labelledby="rx-upload-title">
            <h2 id="rx-upload-title"><i aria-hidden="true" className="fa-solid fa-file-arrow-up" /> Scan request</h2>
            <p>JPG, PNG or PDF · 10 MB · up to 5 pages</p>
            {message && <p role="status">{message}</p>}
            {error && <p role="alert">{error}</p>}
            {patient ? <form onSubmit={upload}>
              <label className="rx-drop">
                <i className="fa-solid fa-cloud-arrow-up" />
                <strong>{file?.name || 'Choose a photo or PDF'}</strong>
                <span>{file ? 'Change file' : 'Upload scan request'}</span>
                <input type="file" name="referral" aria-label={file ? 'Change file' : 'Upload scan request'} accept=".jpg,.jpeg,.png,.pdf" required onChange={e => {
                  const next = e.target.files[0]
                  setError('')
                  setMessage('')
                  setFieldErrors({})
                  if (next && (next.size > 10485760 || !/\.(jpe?g|png|pdf)$/i.test(next.name))) {
                    e.target.value = ''
                    setError('Choose a JPG, PNG or PDF up to 10 MB.')
                    setFile(null)
                  } else setFile(next || null)
                }} />
              </label>
              {fieldErrors.referral && <small role="alert">{fieldErrors.referral[0]}</small>}
              {file && <details><summary>Save a private copy</summary>

                <button disabled={uploading}>{uploading ? 'Saving…' : 'Save scan request'}</button>
              </details>}
            </form> : authLoading ? <p>Checking sign-in…</p> :
              <div className="rx-drop"><i className="fa-solid fa-cloud-arrow-up" />
                <strong>Sign in to upload a scan request</strong>
                <Link to="/patient/login">Patient sign in →</Link>
                <Link to="/patient/register">Create account</Link>
              </div>}
            <p><i className="fa-solid fa-lock" /> Local analysis stays on this device. Saving a copy is optional.</p>
            {patient && <details><summary>Saved scan requests ({prescriptions.length})</summary>
              {prescriptions.map(item => <p key={item.id}>{item.created_at} · {item.ai_result || 'Scan request'}</p>)}
              {!prescriptions.length && <p>No saved scan requests yet.</p>}
            </details>}
          </section>
          {!authLoading && <ReferralPlanner key={[user?.id,file?.name,file?.lastModified,file?.size].join('-')} patient={patient} file={file} />}
        </div>
        <p className="rx-note">Confirm the exact exam, body part, side and contrast with your provider. Each scan needs its own appointment.</p>
      </main>
    </SiteLayout>
  )
}
