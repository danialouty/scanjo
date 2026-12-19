import { useEffect, useState } from 'react'
import { Link, Navigate, useLocation, useNavigate, useParams } from 'react-router-dom'
import { backendUrl, getErrorMessage, getFieldErrors } from '../api'
import { useAuth } from '../auth/useAuth'
import { AuthLayout } from '../components/SiteLayout'

const iconBubbles = ['flask', 'heart', 'stethoscope', 'bone', 'pills', 'dna', 'x-ray', 'syringe', 'notes-medical']

function repelAuthCircles(event) {
  if (event.pointerType === 'touch' || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return

  const circles = event.currentTarget.querySelectorAll('.icon-bubble, .central-bubble')
  const radius = 150
  const maxDisplacement = 34

  circles.forEach((circle) => {
    const bounds = circle.getBoundingClientRect()
    const currentX = Number.parseFloat(circle.style.getPropertyValue('--repel-x')) || 0
    const currentY = Number.parseFloat(circle.style.getPropertyValue('--repel-y')) || 0
    const deltaX = bounds.left + bounds.width / 2 - currentX - event.clientX
    const deltaY = bounds.top + bounds.height / 2 - currentY - event.clientY
    const distance = Math.hypot(deltaX, deltaY)

    if (distance >= radius) {
      circle.style.setProperty('--repel-x', '0px')
      circle.style.setProperty('--repel-y', '0px')
      return
    }

    const strength = (radius - distance) / radius
    const directionX = distance ? deltaX / distance : 0
    const directionY = distance ? deltaY / distance : -1
    circle.style.setProperty('--repel-x', `${directionX * strength * maxDisplacement}px`)
    circle.style.setProperty('--repel-y', `${directionY * strength * maxDisplacement}px`)
  })
}

function resetAuthCircleRepulsion(event) {
  event.currentTarget.querySelectorAll('.icon-bubble, .central-bubble').forEach((circle) => {
    circle.style.setProperty('--repel-x', '0px')
    circle.style.setProperty('--repel-y', '0px')
  })
}

const registerFields = [
  { name: 'name', label: 'Full name', placeholder: 'e.g. Dana Ahmad', icon: 'user', type: 'text', autoComplete: 'name' },
  { name: 'national_number', label: 'National number', placeholder: 'e.g. 1234567890', icon: 'id-card', type: 'text', inputMode: 'numeric', autoComplete: 'off' },
  { name: 'date_of_birth', label: 'Date of birth', icon: 'calendar', type: 'date', autoComplete: 'bday' },
  { name: 'email', label: 'Email', placeholder: 'e.g. name@example.com', icon: 'envelope', type: 'email', autoComplete: 'email' },
  { name: 'phone', label: 'Phone number', placeholder: 'e.g. +962 7X XXX XXXX', icon: 'phone', type: 'tel', autoComplete: 'tel' },
  { name: 'password', label: 'Password', placeholder: 'Choose a password (8+ characters)', icon: 'lock', type: 'password', autoComplete: 'new-password' },
  { name: 'password_confirmation', label: 'Confirm password', placeholder: 'Type the same password again', icon: 'lock', type: 'password', autoComplete: 'new-password' },
]

function FloatingIcons() {
  return (
    <div className="floating-icons" aria-hidden="true">
      {iconBubbles.map((icon) => <div className="icon-bubble" key={icon}><i className={`fas fa-${icon}`} /></div>)}
      <div className="central-bubble"><i className="fas fa-plus" /><span>ScanJO</span></div>
    </div>
  )
}

export default function PatientAuthPage() {
  const { mode } = useParams()
  const location = useLocation()
  const navigate = useNavigate()
  const { user, authLoading, login, register } = useAuth()
  const isRegister = mode === 'register'
  const [loginError, setLoginError] = useState('')
  const [loginFieldErrors, setLoginFieldErrors] = useState({})
  const [loginSubmitting, setLoginSubmitting] = useState(false)
  const [registerError, setRegisterError] = useState('')
  const [registerFieldErrors, setRegisterFieldErrors] = useState({})
  const [registerSubmitting, setRegisterSubmitting] = useState(false)

  useEffect(() => {
    if (authLoading || !user) return

    if (['admin', 'super_admin'].includes(user.role)) {
      window.location.replace(user.role === "admin" ? "/center/manage" : `${backendUrl}/dashboard`)
      return
    }

    navigate('/find-scan', { replace: true })
  }, [authLoading, user, navigate])

  if (mode !== 'login' && mode !== 'register') {
    return <Navigate to="/patient/login" replace />
  }

  if (authLoading || user) {
    const message = authLoading
      ? 'Checking your sign-in…'
      : ['admin', 'super_admin'].includes(user.role)
        ? 'You are already signed in. Opening your dashboard…'
        : 'You are already signed in. Taking you to ScanJO…'

    return (
      <AuthLayout>
        <div className="auth-screen is-login">
          <div className="auth-panels">
            <section className="auth-panel login-panel is-active" role="status" aria-live="polite">
              <Link to="/" className="auth-brand" aria-label="ScanJO home"><div className="logo-text">Scan<span>JO</span></div><div className="logo-mark"><i className="fas fa-stethoscope" /></div></Link>
              <p className="tagline"><i className="fas fa-circle-radiation" /> {message}</p>
            </section>
          </div>
        </div>
      </AuthLayout>
    )
  }

  function switchMode(nextMode) {
    setLoginError('')
    setLoginFieldErrors({})
    setRegisterError('')
    setRegisterFieldErrors({})
    navigate(`/patient/${nextMode}`)
  }

  async function submitLogin(event) {
    event.preventDefault()
    setLoginSubmitting(true)
    setLoginError('')
    setLoginFieldErrors({})
    const form = event.currentTarget

    try {
      const signedInUser = await login(Object.fromEntries(new FormData(form)))
      if (['admin', 'super_admin'].includes(signedInUser.role)) {
        window.location.assign(signedInUser.role === "admin" ? "/center/manage" : `${backendUrl}/dashboard`)
      } else {
        navigate('/find-scan')
      }
    } catch (error) {
      setLoginError(getErrorMessage(error, 'Could not sign in. Please try again.'))
      setLoginFieldErrors(getFieldErrors(error))
    } finally {
      setLoginSubmitting(false)
    }
  }

  async function submitRegister(event) {
    event.preventDefault()
    setRegisterSubmitting(true)
    setRegisterError('')
    setRegisterFieldErrors({})
    const form = event.currentTarget

    try {
      await register(Object.fromEntries(new FormData(form)))
      navigate('/patient/login', { replace: true, state: { registered: true } })
    } catch (error) {
      setRegisterError(getErrorMessage(error, 'Could not create your account. Please try again.'))
      setRegisterFieldErrors(getFieldErrors(error))
    } finally {
      setRegisterSubmitting(false)
    }
  }

  return (
    <AuthLayout>
      <div
        className={`auth-screen${isRegister ? ' is-register' : ' is-login'}`}
        onPointerMove={repelAuthCircles}
        onPointerLeave={resetAuthCircleRepulsion}
      >
        <FloatingIcons />
        <div className="auth-panels">
          <section
            className={`auth-panel register-panel${isRegister ? ' is-active' : ' is-inactive'}`}
            aria-hidden={!isRegister}
            inert={!isRegister}
          >
            <Link to="/" className="auth-brand" aria-label="ScanJO home"><div className="logo-text">Scan<span>JO</span></div><div className="logo-mark"><i className="fas fa-stethoscope" /></div></Link>
            <div className="tagline"><i className="fas fa-circle-radiation" /> Create your account and make your healthcare journey clearer.</div>
            <p className="auth-input-hint">Enter your own details. Any “e.g.” text is only an example and will not be submitted.</p>
            {registerError && <p className="auth-form-error" role="alert">{registerError}</p>}
            <form id="signupForm" onSubmit={submitRegister}>
              <div className="auth-form-grid">
                {registerFields.map((field) => (
                  <div className={`form-group${field.full ? ' full-width' : ''}`} key={field.name}>
                    <label htmlFor={`register-${field.name}`}>{field.label}</label>
                    <div className="input-wrapper">
                      <i className={`fas fa-${field.icon}`} />
                      <input
                        id={`register-${field.name}`}
                        name={field.name}
                        type={field.type}
                        placeholder={field.placeholder}
                        autoComplete={field.autoComplete}
                        inputMode={field.inputMode}
                        required
                      />
                    </div>
                    {registerFieldErrors[field.name] && <small className="field-error" role="alert">{registerFieldErrors[field.name][0]}</small>}
                  </div>
                ))}
              </div>
              <button type="submit" className="auth-submit" disabled={registerSubmitting}>
                <span>{registerSubmitting ? 'Creating account…' : 'Create ScanJO account'}</span>
                <i className="fas fa-arrow-right" />
              </button>
              <p className="auth-switch"><span>Already have an account?</span> <button type="button" className="auth-switch-button" onClick={() => switchMode('login')}>Log in</button></p>
            </form>
          </section>

          <section
            className={`auth-panel login-panel${isRegister ? ' is-inactive' : ' is-active'}`}
            aria-hidden={isRegister}
            inert={isRegister}
          >
            <Link to="/" className="auth-brand" aria-label="ScanJO home"><div className="logo-text">Scan<span>JO</span></div><div className="logo-mark"><i className="fas fa-stethoscope" /></div></Link>
            <div className="tagline"><i className="fas fa-circle-radiation" /> Your health, simplified. Sign in to continue to your ScanJO account.</div>
            {location.state?.registered && <p className="auth-form-success" role="status">Account created successfully. Please log in to continue.</p>}
            {loginError && <p className="auth-form-error" role="alert">{loginError}</p>}
            <form id="loginForm" onSubmit={submitLogin}>
              <div className="form-group">
                <label htmlFor="login-email">Email or Patient ID</label>
                <div className="input-wrapper"><i className="fas fa-envelope" /><input type="email" id="login-email" name="email" placeholder="e.g. name@example.com" autoComplete="email" required /></div>
                {loginFieldErrors.email && <small className="field-error" role="alert">{loginFieldErrors.email[0]}</small>}
              </div>
              <div className="form-group">
                <label htmlFor="login-password">Password</label>
                <div className="input-wrapper"><i className="fas fa-lock" /><input type="password" id="login-password" name="password" placeholder="Enter your password" autoComplete="current-password" required /></div>
                {loginFieldErrors.password && <small className="field-error" role="alert">{loginFieldErrors.password[0]}</small>}
              </div>
              <div className="form-options">
                <label className="remember"><input type="checkbox" name="remember" value="1" defaultChecked /> Keep me signed in</label>
                <a href="/forgot-password" className="forgot-link">Forgot password?</a>
              </div>
              <button type="submit" className="auth-submit" disabled={loginSubmitting}>
                <span>{loginSubmitting ? 'Signing in…' : 'Login to ScanJO'}</span>
                <i className="fas fa-arrow-right" />
              </button>
              <p className="auth-switch"><span>Don't have an account?</span> <button type="button" className="auth-switch-button" onClick={() => switchMode('register')}>Create account</button></p>
            </form>
          </section>
        </div>
      </div>
    </AuthLayout>
  )
}
