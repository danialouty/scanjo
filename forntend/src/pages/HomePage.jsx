import { Link } from 'react-router-dom'
import { useAuth } from '../auth/useAuth'
import { SiteLayout } from '../components/SiteLayout'
import HeroLiquidReveal from '../components/HeroLiquidReveal'

const bubbles = [
  ['prescription-bottle', 'one'], ['heart', 'two'], ['bone', 'three'], ['x-ray', 'four'],
  ['dna', 'five'], ['band-aid', 'six'], ['stethoscope', 'seven'], ['tablets', 'eight'],
  ['user-doctor', 'nine'], ['hospital', 'ten'], ['heart-pulse', 'eleven'], ['syringe', 'twelve'],
]

const services = [
  {
    image: '/scanjo/images/mri.jpg',
    alt: 'MRI scan image',
    title: 'Find a scan',
    description: 'Search for MRI, CT, ultrasound, and other diagnostic imaging services.',
    action: 'Explore scans',
    to: '/find-scan',
  },
  {
    image: 'https://images.unsplash.com/photo-1584982751601-97dcc096659c?auto=format&fit=crop&w=900&q=85',
    alt: 'Doctor reviewing a medical prescription',
    title: 'Understand Your Prescription',
    description: "Get help identifying the scan written on your doctor's referral.",
    action: 'Upload now',
    to: '/understand-prescription',
  },
  {
    image: 'https://images.unsplash.com/photo-1519494026892-80bbd2d6fd0d?auto=format&fit=crop&w=900&q=85',
    alt: 'Bright healthcare center hallway',
    title: 'Discover Nearby Centers',
    description: 'Find diagnostic imaging centers across Jordan and explore their locations.',
    action: 'View centers',
    to: '/discover-centers',
  },
  {
    image: '/scanjo/images/compae-you-optios.webp',
    alt: 'Healthcare professional discussing options with a patient',
    title: 'Compare Your Options',
    description: 'Compare available center information, services, and appointment options in one place.',
    action: 'Learn more',
    to: '/compare-options',
  },
]

const questions = [
  ['What is ScanJO?', 'ScanJO is a simple healthcare tool that helps you identify the right diagnostic scan, compare centers, and take the next step with more confidence.'],
  ['How do I find the right scan?', 'You can start by exploring the available scan types or uploading a referral, then compare nearby centers based on location and services.'],
  ['Can I compare healthcare centers?', 'Yes. ScanJO makes it easier to compare clinics and imaging centers in one place so you can choose the option that best fits your needs.'],
  ['Is ScanJO free to use?', 'Yes, the platform is designed to help patients explore scan and center information quickly and with no extra hassle.'],
]

function repelBubbles(event) {
  if (event.pointerType === 'touch' || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return

  const bubblesContainer = event.currentTarget.querySelector('.medical-bubbles')
  if (!bubblesContainer) return

  const bounds = bubblesContainer.getBoundingClientRect()
  const pointerX = event.clientX - bounds.left
  const pointerY = event.clientY - bounds.top
  const radius = 150
  const maxDisplacement = 34

  bubblesContainer.querySelectorAll('.medical-bubble').forEach((bubble) => {
    const deltaX = bubble.offsetLeft + bubble.offsetWidth / 2 - pointerX
    const deltaY = bubble.offsetTop + bubble.offsetHeight / 2 - pointerY
    const distance = Math.hypot(deltaX, deltaY)

    if (distance >= radius) {
      bubble.style.setProperty('--repel-x', '0px')
      bubble.style.setProperty('--repel-y', '0px')
      return
    }

    const strength = (radius - distance) / radius
    const directionX = distance ? deltaX / distance : 0
    const directionY = distance ? deltaY / distance : -1
    bubble.style.setProperty('--repel-x', `${directionX * strength * maxDisplacement}px`)
    bubble.style.setProperty('--repel-y', `${directionY * strength * maxDisplacement}px`)
  })
}

function resetBubbleRepulsion(event) {
  event.currentTarget.querySelectorAll('.medical-bubble').forEach((bubble) => {
    bubble.style.setProperty('--repel-x', '0px')
    bubble.style.setProperty('--repel-y', '0px')
  })
}

export default function HomePage() {
  const { user } = useAuth()

  return (
    <SiteLayout>
      <section className="hero" onPointerMove={repelBubbles} onPointerLeave={resetBubbleRepulsion}>
        <div className="hero-visual" aria-label="Medical services preview">
          <div className="visual-glow" />
          <HeroLiquidReveal>
            <div className="preview-center">
              <div className="preview-copy">
                <span className="eyebrow">YOUR HEALTH, SIMPLIFIED</span>
                <h1>Scan<span>JO</span><i className="fa-solid fa-stethoscope" aria-hidden="true" /></h1>
                <p>ScanJO helps you find the right medical scan and connect with trusted healthcare centers.</p>
                <div className="preview-actions">
                  <Link to={user ? '/find-scan' : '#find-scan'} className="primary-button">Get started</Link>
                  <a href="#about-us" className="secondary-button">Explore services <span>↗</span></a>
                </div>
              </div>
              <div className="medical-bubbles" aria-hidden="true">
                {bubbles.map(([icon, position]) => (
                  <span key={icon} className={`medical-bubble bubble-${position}`}>
                    <i className={`fa-solid fa-${icon}`} />
                  </span>
                ))}
              </div>
            </div>
          </HeroLiquidReveal>
        </div>
      </section>

      <section id="about-us" className="about-section">
        <div className="about-copy">
          <span className="eyebrow">ABOUT SCANJO</span>
          <h2>Your healthcare journey, made simpler.</h2>
          <p className="about-lead">Finding the right medical service shouldn't be complicated.</p>
          <p>ScanJo is designed to help people across Jordan navigate their healthcare journey with greater clarity and confidence. From finding the right medical service and exploring available appointments to understanding preparation requirements, we bring essential information together in one place.</p>
        </div>
        <div className="about-panels">
          <article className="about-card">
            <h3>Why we created ScanJo</h3>
            <p>We believe patients deserve a clearer picture of what comes next. Finding the right facility, understanding preparation instructions, and keeping track of the steps before a medical procedure can be confusing and time-consuming.</p>
          </article>
          <article className="about-card">
            <h3>Our mission</h3>
            <p>To make healthcare services easier to find, medical preparation easier to understand, and the patient journey more organized for everyone in Jordan.</p>
          </article>
          <div className="about-banner">ScanJo — Know your next step.</div>
        </div>
      </section>

      <section id="find-scan" className="find-section">
        <div className="section-heading">
          <span className="eyebrow">WHAT YOU CAN DO WITH SCANJO</span>
          <h2>Our services</h2>
          <p>Find the right scan, explore your options, and take the next step with confidence.</p>
        </div>
        <div className="option-cards">
          {services.map((service) => (
            <article className="option-card" key={service.to}>
              <img className="card-image" src={service.image} alt={service.alt} />
              <div className="card-content">
                <h3>{service.title}</h3>
                <p>{service.description}</p>
                <Link to={service.to}>{service.action} <span>↗</span></Link>
              </div>
            </article>
          ))}
        </div>
      </section>

      <section id="faq" className="faq-section">
        <div className="section-heading">
          <span className="eyebrow">FREQUENTLY ASKED QUESTIONS</span>
          <h2>FAQ</h2>
        </div>
        <div className="faq-list">
          {questions.map(([question, answer], index) => (
            <details className="faq-item" open={index === 0} key={question}>
              <summary>{question}</summary>
              <p>{answer}</p>
            </details>
          ))}
        </div>
      </section>
    </SiteLayout>
  )
}
