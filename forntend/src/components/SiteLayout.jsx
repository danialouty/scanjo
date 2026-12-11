import { useEffect, useLayoutEffect, useState } from 'react'
import { Link, useLocation } from 'react-router-dom'
import { getErrorMessage } from '../api'
import { useAuth } from '../auth/useAuth'

const stylesByPath = [
  [/^\/find-scan\/?$/, 'findScan.css'],
  [/^\/discover-centers\/?$/, 'discoverCenters.css'],
  [/^\/compare-options\/?$/, 'compareOptions.css'],
  [/^\/device-info\/\d+\/?$/, 'device_info.css'],
  [/^\/understand-prescription\/?$/, 'prescription.css'],
  [/^\/patient\/(?:login|register)\/?$/, 'patient-auth.css'],
  [/^\/patient\/profile\/?$/, 'profile.css'],
]

function PageStyles() {
  const { pathname, hash } = useLocation()

  useLayoutEffect(() => {
    const stylesheet = stylesByPath.find(([pattern]) => pattern.test(pathname))?.[1] ?? 'landingpage.css'
    let link = document.getElementById('page-style')

    if (!link) {
      link = document.createElement('link')
      link.id = 'page-style'
      link.rel = 'stylesheet'
      document.head.append(link)
    }

    link.href = `/scanjo/styles/${stylesheet}`
    document.title = pathname.startsWith('/patient/login')
      ? 'ScanJO · Sign in'
      : pathname.startsWith('/patient/register')
        ? 'ScanJO · Create account'
        : pathname.startsWith('/patient/profile')
          ? 'ScanJO · Profile'
        : 'ScanJO | Healthcare made simple'

    if (window.scanJoTranslatePage) {
      window.scanJoTranslatePage(localStorage.getItem('scanjo-language') || 'ar')
    }
  }, [pathname])

  useEffect(() => {
    if (hash) {
      requestAnimationFrame(() => document.querySelector(hash)?.scrollIntoView())
    } else {
      window.scrollTo(0, 0)
    }
  }, [pathname, hash])

  return null
}

function LanguageButton({ floating = false }) {
  const [language, setLanguage] = useState(() => localStorage.getItem('scanjo-language') || 'ar')

  function toggleLanguage() {
    const nextLanguage = language === 'ar' ? 'en' : 'ar'
    localStorage.setItem('scanjo-language', nextLanguage)
    setLanguage(nextLanguage)
    window.scanJoSetLanguage?.(nextLanguage)
  }

  return (
    <button
      className={`language-button${floating ? ' language-floating' : ''}`}
      type="button"
      aria-label={language === 'ar' ? 'Switch to English' : 'Switch to Arabic'}
      onClick={toggleLanguage}
    >
      <span className="language-active">{language === 'ar' ? 'ع' : 'EN'}</span>
      <span className="language-divider">/</span>
      <span>{language === 'ar' ? 'EN' : 'ع'}</span>
    </button>
  )
}

function Header() {
  const { user, logout, authError, clearAuthError } = useAuth()
  const [logoutError, setLogoutError] = useState('')
  const userInitial = Array.from(user?.name?.trim() || '?')[0].toLocaleUpperCase()

  async function handleLogout() {
    setLogoutError('')
    clearAuthError()
    try {
      await logout()
    } catch (error) {
      setLogoutError(getErrorMessage(error, 'Could not sign out. Please try again.'))
    }
  }

  return (
    <>
      {authError && <p className="auth-alert" role="alert">{authError}</p>}
      {logoutError && <p className="auth-alert" role="alert">{logoutError}</p>}
      <header id="top">
        <div className="navbar">
          <Link to="/" className="logo">Scan<span>JO<i className="fa-solid fa-stethoscope" /></span></Link>
          <nav>
            <Link to="/#find-scan">Home</Link>
            <Link to="/#about-us">About us</Link>
            <details className="services-menu">
              <summary>Services <span aria-hidden="true">⌄</span></summary>
              <div className="services-dropdown">
                <Link to="/find-scan">Find a scan</Link>
                <Link to="/understand-prescription">Understand your prescription</Link>
                <Link to="/discover-centers">Discover nearby centers</Link>
                <Link to="/compare-options">Compare options</Link>
              </div>
            </details>
            <Link to="/#faq">FAQ</Link>
          </nav>
          <div className="nav-actions">
            <LanguageButton />
            {user
              ? user.role === 'patient'
                ? <Link to="/patient/profile" className="nav-button nav-profile"><span className="nav-profile-avatar" aria-hidden="true">{userInitial}</span>Profile</Link>
                : <button className="nav-button" type="button" onClick={handleLogout}>Sign out</button>
              : <>
                  <Link to="/patient/login" className="nav-login">Log in</Link>
                  <Link to="/patient/register" className="nav-button nav-signup">Sign up</Link>
                </>}
          </div>
        </div>
      </header>
    </>
  )
}

function Footer({ description = 'Care that feels clear. Find your next step with confidence.' }) {
  return (
    <footer className="footer">
      <div className="footer-main">
        <div className="footer-brand">
          <Link to="/" className="logo">Scan<span>JO</span></Link>
          <p>{description}</p>
        </div>
        <div className="footer-column">
          <h2>Explore</h2>
          <Link to="/">Home</Link>
          <Link to="/find-scan">Find a scan</Link>
          <Link to="/#about-us">About us</Link>
          <Link to="/#faq">FAQ</Link>
        </div>
        <div className="footer-column">
          <h2>Connect with us</h2>
          <p>Follow ScanJO for clearer healthcare guidance.</p>
          <div className="socials">
            <a href="#" aria-label="Facebook"><i className="fa-brands fa-facebook" /></a>
            <a href="#" aria-label="Twitter"><i className="fa-brands fa-twitter" /></a>
            <a href="#" aria-label="Instagram"><i className="fa-brands fa-instagram" /></a>
          </div>
        </div>
      </div>
      <div className="footer-bottom">
        <p>&copy; {new Date().getFullYear()} ScanJO. All rights reserved.</p>
        <a href="#top">Back to top <span aria-hidden="true">↑</span></a>
      </div>
    </footer>
  )
}

export function SiteLayout({ children, footerDescription }) {
  return (
    <>
      <PageStyles />
      <Header />
      <main>{children}</main>
      <Footer description={footerDescription} />
    </>
  )
}

export function AuthLayout({ children }) {
  return (
    <>
      <PageStyles />
      <LanguageButton floating />
      {children}
    </>
  )
}
