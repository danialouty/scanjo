<!doctype html>
<html lang="ar" dir="rtl">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>ScanJO | Healthcare made simple</title>
    <link rel="stylesheet" href="{{ asset('scanjo/styles/landingpage.css') }}" />
    <link
      rel="stylesheet"
      href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css"
    />
    <link rel="stylesheet" href="{{ asset('scanjo/styles/rtl.css') }}">
</head>
  <body>
    <header id="top">
        <div class="navbar">
      <a href="{{ route('public.home') }}" class="logo"
        >Scan<span>JO<i class="fa-solid fa-stethoscope"></i></span
      ></a>

      <nav>
        <a href="#find-scan">Home</a>
        <a href="#about-us">About us</a>
        <details class="services-menu">
          <summary>Services <span aria-hidden="true">⌄</span></summary>
          <div class="services-dropdown">
            <a href="{{ route('public.find-scans') }}">Find a scan</a>
            <a href="{{ route('public.prescription') }}">Understand your prescription</a>
            <a href="{{ route('public.centers') }}">Discover nearby centers</a>
            <a href="{{ route('public.compare') }}">Compare options</a>
          </div>
        </details>
        <a href="#faq">FAQ</a>
      </nav>

      <div class="nav-actions">
        <button
          class="language-button"
          type="button"
          aria-label="Switch to Arabic"
          aria-pressed="false"
        >
          <span class="language-active">EN</span>
          <span class="language-divider">/</span>
          <span>ع</span>
        </button>
        <a href="{{ auth()->check() ? route('public.find-scans') : route('patient.login') }}" class="nav-button"
          ><span data-i18n="getStarted">Get started</span> <span>↗</span></a
        >
      </div>
      </div>
    </header>

    <main>
      <section class="hero">
        <div class="hero-content">
          <span class="eyebrow" data-i18n="eyebrow"
            >YOUR HEALTH, SIMPLIFIED</span
          >

          <h1>
            <span data-i18n="heroTitle"
              >ScanJO<i class="fa-solid fa-stethoscope"></i
            ></span>
          </h1>

          <p data-i18n="projectDescription">
            ScanJO helps you find the right medical scan and connect with
            trusted healthcare centers.
          </p>

          <div class="hero-actions">
            <a href="{{ auth()->check() ? route('public.find-scans') : '#find-scan' }}" class="primary-button">
              <span data-i18n="getStarted">Get started</span>
            </a>

            <a href="#about-us" class="secondary-button">
              <span data-i18n="exploreServices">Explore services</span>
              <span>↗</span>
            </a>
          </div>
        </div>

        <div class="hero-visual" aria-label="Medical symbols animation">
          <div class="visual-glow"></div>
          <div class="medical-orb">
            <span>✚</span>
            <small>ScanJO</small>
          </div>
          <span class="medical-bubble bubble-one" aria-hidden="true"
            ><i class="fa-solid fa-prescription-bottle"></i
          ></span>
          
          <span class="medical-bubble bubble-two" aria-hidden="true"
            ><i class="fa-solid fa-heart"></i
          ></span>
          <span class="medical-bubble bubble-three" aria-hidden="true"
            ><i class="fa-solid fa-bone"></i
          ></span>
          <span class="medical-bubble bubble-four" aria-hidden="true"
            ><i class="fa-solid fa-x-ray"></i
          ></span>
          <span class="medical-bubble bubble-five" aria-hidden="true"
            ><i class="fa-solid fa-dna"></i
          ></span>
          <span class="medical-bubble bubble-six" aria-hidden="true"
            ><i class="fa-solid fa-band-aid"></i
          ></span>
          <span class="medical-bubble bubble-seven" aria-hidden="true"
            ><i class="fa-solid fa-stethoscope"></i
          ></span>
          <span class="medical-bubble bubble-eight" aria-hidden="true"
            ><i class="fa-solid fa-tablets"></i
          ></span>
        </div>
      </section>

      <section id="about-us" class="about-section">
        <div class="about-copy">
          <span class="eyebrow" data-i18n="aboutEyebrow">ABOUT SCANJO</span>
          <h2 data-i18n="aboutTitle">Your healthcare journey, made simpler.</h2>
          <p class="about-lead" data-i18n="aboutLead">
            Finding the right medical service shouldn't be complicated.
          </p>
          <p data-i18n="aboutDescription">
            ScanJo is designed to help people across Jordan navigate their
            healthcare journey with greater clarity and confidence. From finding
            the right medical service and exploring available appointments to
            understanding preparation requirements, we bring essential
            information together in one place.
          </p>
        </div>

        <div class="about-panels">
          <article class="about-card">
            <h3 data-i18n="aboutWhyTitle">Why we created ScanJo</h3>
            <p data-i18n="aboutWhyText">
              We believe patients deserve a clearer picture of what comes next.
              Finding the right facility, understanding preparation
              instructions, and keeping track of the steps before a medical
              procedure can be confusing and time-consuming.
            </p>
          </article>

          <article class="about-card">
            <h3 data-i18n="aboutMissionTitle">Our mission</h3>
            <p data-i18n="aboutMissionText">
              To make healthcare services easier to find, medical preparation
              easier to understand, and the patient journey more organized for
              everyone in Jordan.
            </p>
          </article>

          <div class="about-banner" data-i18n="aboutBrand">
            ScanJo — Know your next step.
          </div>
        </div>
      </section>

      <section id="find-scan" class="find-section">
        <div class="section-heading">
          <span class="eyebrow" data-i18n="whatWeOffer"
            >WHAT YOU CAN DO WITH SCANJO</span
          >
          <h2 data-i18n="ourServices">Our services</h2>
          <p data-i18n="servicesDescription">
            Find the right scan, explore your options, and take the next step
            with confidence.
          </p>
        </div>

        <div class="option-cards">
          <article class="option-card">
            <img
              class="card-image"
              src="{{ asset('scanjo/images/mri.jpg') }}"
              alt="MRI scan image"
            />
            <div class="card-content">
            <h3 data-i18n="findScan">Find a scan</h3>
            <p data-i18n="findScanDescription">
              Search for MRI, CT, ultrasound, and other diagnostic imaging
              services.
            </p>
            <a href="{{ route('public.find-scans') }}"
              ><span data-i18n="exploreScans">Explore scans</span>
              <span>↗</span></a
            >
            </div>
          </article>

          <article class="option-card">
            <img
              class="card-image"
              src="https://images.unsplash.com/photo-1584982751601-97dcc096659c?auto=format&fit=crop&w=900&q=85"
              alt="Doctor reviewing a medical prescription"
            />
            <div class="card-content">
            <h3 data-i18n="uploadPrescription">Understand Your Prescription</h3>
            <p data-i18n="uploadDescription">
              Get help identifying the scan written on your doctor's referral.
            </p>
            <a href="{{ route('public.prescription') }}"
              ><span data-i18n="uploadNow">Upload now</span> <span>↗</span></a
            >
            </div>
          </article>

          <article class="option-card">
            <img
              class="card-image"
              src="https://images.unsplash.com/photo-1519494026892-80bbd2d6fd0d?auto=format&fit=crop&w=900&q=85"
              alt="Bright healthcare center hallway"
            />
            <div class="card-content">
            <h3 data-i18n="compareCenters">Discover Nearby Centers</h3>
            <p data-i18n="compareDescription">
              Find diagnostic imaging centers across Jordan and explore their
              locations.
            </p>
            <a href="{{ route('public.centers') }}"
              ><span data-i18n="viewCenters">View centers</span>
              <span>↗</span></a
            >
            </div>
          </article>

          <article class="option-card">
            <img
              class="card-image"
              src="{{ asset('scanjo/images/compae-you-optios.webp') }}"
              alt="Healthcare professional discussing options with a patient"
            />
            <div class="card-content">
            <h3 data-i18n="personalSupport">Compare Your Options</h3>
            <p data-i18n="supportDescription">
              Compare available center information, services, and appointment
              options in one place.
            </p>
            <a href="{{ route('public.compare') }}"
              ><span data-i18n="learnMore">Learn more</span> <span>↗</span></a
            >
            </div>
          </article>
        </div>
      </section>

      <section id="faq" class="faq-section">
        <div class="section-heading">
          <span class="eyebrow" data-i18n="faqEyebrow"
            >FREQUENTLY ASKED QUESTIONS</span>
          
          <h2 data-i18n="faqTitle">FAQ</h2>
        </div>

        <div class="faq-list">
          <details class="faq-item" open>
            <summary data-i18n="faqQuestion1">What is ScanJO?</summary>
            <p data-i18n="faqAnswer1">
              ScanJO is a simple healthcare tool that helps you identify the
              right diagnostic scan, compare centers, and take the next step
              with more confidence.
            </p>
          </details>

          <details class="faq-item">
            <summary data-i18n="faqQuestion2">
              How do I find the right scan?
            </summary>
            <p data-i18n="faqAnswer2">
              You can start by exploring the available scan types or uploading a
              referral, then compare nearby centers based on location and
              services.
            </p>
          </details>

          <details class="faq-item">
            <summary data-i18n="faqQuestion3">
              Can I compare healthcare centers?
            </summary>
            <p data-i18n="faqAnswer3">
              Yes. ScanJO makes it easier to compare clinics and imaging centers
              in one place so you can choose the option that best fits your
              needs.
            </p>
          </details>

          <details class="faq-item">
            <summary data-i18n="faqQuestion4">Is ScanJO free to use?</summary>
            <p data-i18n="faqAnswer4">
              Yes, the platform is designed to help patients explore scan and
              center information quickly and with no extra hassle.
            </p>
          </details>
        </div>
      </section>
    </main>

    <footer class="footer">
      <div class="footer-main">
        <div class="footer-brand">
          <a href="#" class="logo">Scan<span>JO</span></a>
          <p data-i18n="footerDescription">Care that feels clear.</p>
        </div>

        <div class="footer-column">
          <h2 data-i18n="footerExplore">Explore</h2>
          <a href="#find-scan" data-i18n="footerHome">Home</a>
          <a href="#about-us" data-i18n="footerAbout">About us</a>
          <a href="#find-scan" data-i18n="footerServices">Services</a>
          <a href="#faq" data-i18n="footerFaq">FAQ</a>
        </div>

        <div class="footer-column footer-social-column">
          <h2 data-i18n="footerConnect">Connect with us</h2>
          <p data-i18n="footerConnectDescription">
            Follow ScanJO for clearer healthcare guidance.
          </p>
          <div class="socials" aria-label="Social media links">
            <a href="#" aria-label="Facebook"><i class="fa-brands fa-facebook"></i></a>
            <a href="#" aria-label="Twitter"><i class="fa-brands fa-twitter"></i></a>
            <a href="#" aria-label="Instagram"><i class="fa-brands fa-instagram"></i></a>
          </div>
        </div>
      </div>

      <div class="footer-bottom">
        <p>&copy; 2025 ScanJO. <span data-i18n="footerRights">All rights reserved.</span></p>
        <a href="#top" data-i18n="footerBackToTop">Back to top <span aria-hidden="true">↑</span></a>
      </div>
    </footer>

    <script>
      const header = document.querySelector("header");

      const updateHeaderState = () => {
        header.classList.toggle("scrolled", window.scrollY > 24);
      };

      updateHeaderState();
      window.addEventListener("scroll", updateHeaderState, { passive: true });
    </script>

    <script src="https://unpkg.com/i18next@27.2.10/dist/umd/i18next.min.js"></script>
  <script src="{{ asset('scanjo/js/i18n.js') }}"></script>
</body>
</html>

