import { useEffect, useLayoutEffect, useRef, useState } from 'react'
import { Link, useLocation } from 'react-router-dom'
import { getErrorMessage } from '../api'
import { useAuth } from '../auth/useAuth'
import SiteFooter from './SiteFooter'

const stylesByPath = [
  [/^\/find-scan\/?$/, 'findScan.css'],
  [/^\/discover-centers\/?$/, 'discoverCenters.css'],
  [/^\/centers\/\d+\/?$/, 'center-profile.css'],
  [/^\/compare-options\/?$/, 'compareOptions.css'],
  [/^\/device-info\/\d+\/?$/, 'device_info.css'],
  [/^\/center\/manage\/?$/, 'center-management.css'],
  [/^\/checkout-result\/?$/, 'center-management.css'],
  [/^\/understand-prescription\/?$/, 'prescription.css'],
  [/^\/patient\/(?:login|register)\/?$/, 'patient-auth.css'],
  [/^\/patient\/profile\/?$/, 'profile.css'],
  [/^\/patient\/settings\/?$/, 'profile.css'],
]

function PageStyles() {
  const { pathname, hash } = useLocation()

  useLayoutEffect(() => {
    const stylesheet = stylesByPath.find(([pattern]) => pattern.test(pathname))?.[1] ?? 'landingpage.css'
    const needsSharedShellStyles = /^\/(?:centers\/\d+|center\/manage|checkout-result)\/?$/.test(pathname)
    let link = document.getElementById('page-style')

    if (!link) {
      link = document.createElement('link')
      link.id = 'page-style'
      link.rel = 'stylesheet'
      document.head.append(link)
    }

    let shellStyles = document.getElementById('site-shell-style')
    if (needsSharedShellStyles) {
      if (!shellStyles) {
        shellStyles = document.createElement('link')
        shellStyles.id = 'site-shell-style'
        shellStyles.rel = 'stylesheet'
      }
      shellStyles.href = '/scanjo/styles/landingpage.css'
      document.head.append(shellStyles)
    } else {
      shellStyles?.remove()
    }

    link.href = `/scanjo/styles/${stylesheet}`
    document.head.append(link)
    document.title = pathname.startsWith('/patient/login')
      ? 'ScanJO · Sign in'
      : pathname.startsWith('/patient/register')
        ? 'ScanJO · Create account'
        : pathname.startsWith('/patient/profile')
          ? 'ScanJO · Profile'
          : pathname.startsWith('/patient/settings')
            ? 'ScanJO · Settings'
        : /^\/centers\/\d+\/?$/.test(pathname)
          ? 'ScanJO · Center profile'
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
  const [profileMenuOpen, setProfileMenuOpen] = useState(false)
  const profileMenuRef = useRef(null)
  const userInitial = Array.from(user?.name?.trim() || '?')[0].toLocaleUpperCase()

  useEffect(() => {
    if (!profileMenuOpen) return undefined

    function closeOnOutsideClick(event) {
      if (!profileMenuRef.current?.contains(event.target)) setProfileMenuOpen(false)
    }

    function closeOnEscape(event) {
      if (event.key === 'Escape') setProfileMenuOpen(false)
    }

    document.addEventListener('pointerdown', closeOnOutsideClick)
    document.addEventListener('keydown', closeOnEscape)
    return () => {
      document.removeEventListener('pointerdown', closeOnOutsideClick)
      document.removeEventListener('keydown', closeOnEscape)
    }
  }, [profileMenuOpen])

  async function handleLogout() {
    setProfileMenuOpen(false)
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
                ? <div className="nav-profile-menu" ref={profileMenuRef}>
                    <button
                      className="nav-button nav-profile nav-profile-trigger"
                      type="button"
                      aria-haspopup="menu"
                      aria-expanded={profileMenuOpen}
                      aria-label="Open profile menu"
                      onClick={() => setProfileMenuOpen((open) => !open)}
                    >
                      <span className="nav-profile-avatar" aria-hidden="true">{userInitial}</span>
                      <span>Profile</span>
                      <i className="fa-solid fa-chevron-down nav-profile-caret" aria-hidden="true" />
                    </button>
                    {profileMenuOpen && <div className="nav-profile-dropdown" role="menu">
                      <Link to="/patient/profile" role="menuitem" onClick={() => setProfileMenuOpen(false)}>
                        <i className="fa-regular fa-user" aria-hidden="true" />Profile
                      </Link>
                      <Link to="/patient/settings" role="menuitem" onClick={() => setProfileMenuOpen(false)}>
                        <i className="fa-solid fa-gear" aria-hidden="true" />Settings
                      </Link>
                      <button type="button" role="menuitem" onClick={handleLogout}>
                        <i className="fa-solid fa-arrow-right-from-bracket" aria-hidden="true" />Logout
                      </button>
                    </div>}
                  </div>
                : <><Link to="/center/manage" className="nav-login">Center schedule</Link><button className="nav-button" type="button" onClick={handleLogout}>Sign out</button></>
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

export function SiteLayout({ children, footerDescription }) {
  return (
    <div className="site-layout">
      <PageStyles />
      <Header />
      <div className="site-layout-main">{children}</div>
      <SiteFooter description={footerDescription} />
    </div>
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
