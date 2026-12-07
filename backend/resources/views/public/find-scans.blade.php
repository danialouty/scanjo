<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Find Your Scan · ScanJO</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
  <link rel="stylesheet" href="{{ asset('scanjo/styles/findScan.css') }}">
  <link rel="stylesheet" href="{{ asset('scanjo/styles/rtl.css') }}">
</head>
<body>

  <!-- NAVBAR -->
  <header id="top">
    <div class="navbar">
      <a href="{{ route('public.home') }}" class="logo">Scan<span>JO<i class="fa-solid fa-stethoscope"></i></span></a>
      <nav>
        <a href="{{ route('public.home') }}#find-scan">Home</a>
        <a href="{{ route('public.home') }}#about-us">About us</a>
        <details class="services-menu">
          <summary class="active">Services <span aria-hidden="true">⌄</span></summary>
          <div class="services-dropdown">
            <a href="{{ route('public.find-scans') }}">Find a scan</a>
            <a href="{{ route('public.prescription') }}">Understand your prescription</a>
            <a href="{{ route('public.centers') }}">Discover nearby centers</a>
            <a href="{{ route('public.compare') }}">Compare options</a>
          </div>
        </details>
        <a href="{{ route('public.home') }}#faq">FAQ</a>
      </nav>
      <div class="nav-actions">
        <button class="language-button" type="button" aria-label="Switch to Arabic">
          <span class="language-active">EN</span>
          <span class="language-divider">/</span>
          <span>ع</span>
        </button>
        <a href="{{ auth()->check() ? route('public.find-scans') : route('patient.login') }}" class="nav-button">Get started <span>↗</span></a>
      </div>
    </div>
  </header>

  <main>
    <!-- INTRO -->
    <section id="find-scan" class="page-intro">
      <div class="container intro-content">
        <div class="intro-text">
          <h1>Find Your Scan</h1>
          <p>Discover medical centers that offer the scan or procedure you need. Explore equipment availability and find your next step with confidence.</p>
        </div>
        <div class="intro-illustration">
          <div class="pulse-ring"></div>
          <i class="fa-solid fa-wave-square"></i>
        </div>
      </div>
    </section>

    <!-- SEARCH CARD -->
    <section class="search-section">
      <div class="container">
        <div class="search-card">
          <form action="{{ route('public.find-scans') }}" method="get">
            <div class="search-field">
              <label for="scan-type">What scan or procedure do you need?</label>
              <div class="input-icon">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" id="scan-type" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search scan, device, or center...">
              </div>
            </div>
            <div class="search-field">
              <label for="location">Choose your location</label>
              <div class="input-icon">
                <i class="fa-solid fa-location-dot"></i>
                <select id="location" name="city">
                  <option value="">All cities</option>
                  @foreach ($cities as $city)
                    <option value="{{ $city }}" @selected(($filters['city'] ?? '') === $city)>{{ $city }}</option>
                  @endforeach
                </select>
              </div>
            </div>
            <div class="search-field">
              <label for="procedure">Procedure</label>
              <div class="input-icon"><i class="fa-solid fa-list"></i><select id="procedure" name="procedure_id"><option value="">Any procedure</option>@foreach ($procedures as $procedure)<option value="{{ $procedure->id }}" @selected((int) ($filters['procedure_id'] ?? 0) === $procedure->id)>{{ $procedure->name }}</option>@endforeach</select></div>
            </div>
            <button type="submit" class="btn-search">
              <i class="fa-solid fa-magnifying-glass"></i> Find Available Centers
            </button>
          </form>
        </div>
      </div>
    </section>

    <section id="searchResults" class="results-section" aria-live="polite">
      <div class="container">
        <div class="results-heading">
          <div>
            <span class="results-label">LIVE RESULTS</span>
            <h2>Available centers</h2>
          </div>
          <p>{{ $results->total() }} results found</p>
        </div>
        <div class="results-grid">
          @forelse ($results as $result)
            @php($device = $result->medicalDevice)
            @php($center = $result->medicalCenter)
            <article class="result-card">
              <div class="device-visual">
                <img src="{{ asset('scanjo/images/mri.jpg') }}" alt="{{ $device->name }}">
                <div class="device-visual-overlay"><strong>About this device</strong><p>{{ $device->description ?: 'Medical imaging equipment available at this center.' }}</p></div>
              </div>
              <div class="result-card-top">
                <div><span class="availability"><i class="fa-solid fa-circle"></i> Available appointments</span><h3>{{ $center->name }}</h3><p class="result-location"><i class="fa-solid fa-location-dot"></i> {{ $center->city }}{{ $center->address ? ', '.$center->address : '' }}</p></div>
                <span class="scan-badge">{{ $device->type }}</span>
              </div>
              <div class="device-details"><div class="device-detail"><span>Device name</span><strong>{{ $device->name }}</strong></div></div>
              <div class="preparation"><strong><i class="fa-solid fa-clipboard-check"></i> Preparation instructions</strong><p>{{ $device->preparation_instructions ?: 'Ask the center about preparation instructions for your appointment.' }}</p></div>
              <div class="result-actions">
                <a class="result-action" href="{{ route('public.centers', ['search' => $center->name]) }}">View center details <span>↗</span></a>
                <a class="booking-action" href="{{ route('public.device-info', $result) }}"><i class="fa-solid fa-calendar-check"></i> Book this device</a>
              </div>
            </article>
          @empty
            <p class="empty-state">No available appointments match these filters. Try a different city or search term.</p>
          @endforelse
        </div>
        <div class="mt-8">{{ $results->links() }}</div>
      </div>
    </section>

    <!-- POPULAR SCANS -->
    <section class="popular-scans">
      <div class="container">
        <h2>Popular Scans</h2>
        <div class="scans-grid">
          <div class="scan-card">
            <i class="fa-solid fa-magnet"></i>
            <h3>MRI Scan</h3>
            <p>Detailed imaging of organs and soft tissues.</p>
          </div>
          <div class="scan-card">
            <i class="fa-solid fa-layer-group"></i>
            <h3>CT Scan</h3>
            <p>Cross-sectional images of the body.</p>
          </div>
          <div class="scan-card">
            <i class="fa-solid fa-atom"></i>
            <h3>PET-CT Scan</h3>
            <p>Specialized imaging for certain diagnostic needs.</p>
          </div>
          <div class="scan-card">
            <i class="fa-solid fa-wave-square"></i>
            <h3>Ultrasound</h3>
            <p>Imaging that uses sound waves.</p>
          </div>
        </div>
      </div>
    </section>

    <!-- INFO SECTION -->
    <section class="info-section">
      <div class="container">
        <h2>Your Care Journey, Made Simpler</h2>
        <div class="info-grid">
          <div class="info-card">
            <i class="fa-solid fa-hospital"></i>
            <h4>Find Medical Centers</h4>
            <p>Locate trusted centers offering your specific scan.</p>
          </div>
          <div class="info-card">
            <i class="fa-solid fa-clipboard-check"></i>
            <h4>Check Equipment Availability</h4>
            <p>Explore reported equipment availability to plan your visit.</p>
          </div>
          <div class="info-card">
            <i class="fa-solid fa-notes-medical"></i>
            <h4>Understand Preparation</h4>
            <p>Learn about preparation requirements before your appointment.</p>
          </div>
        </div>
        <div class="safety-note">
          <i class="fa-solid fa-circle-info"></i>
          <p><strong>Important:</strong> Always confirm specific preparation instructions with your healthcare provider or the medical center before your scan.</p>
        </div>
      </div>
    </section>
  </main>

  <!-- FOOTER -->
  <footer class="footer">
    <div class="footer-main">
      <div class="footer-brand">
        <a href="{{ route('public.home') }}" class="logo">Scan<span>JO</span></a>
        <p>Care that feels clear. Find the right scan and your next step with confidence.</p>
      </div>
      <div class="footer-column">
        <h2>Explore</h2>
        <a href="{{ route('public.home') }}">Home</a>
        <a href="#find-scan">Find a scan</a>
        <a href="{{ route('public.home') }}#about-us">About us</a>
        <a href="{{ route('public.home') }}#faq">FAQ</a>
      </div>
      <div class="footer-column">
        <h2>Connect with us</h2>
        <p>Follow ScanJO for clearer healthcare guidance.</p>
        <div class="socials">
          <a href="#" aria-label="Facebook"><i class="fa-brands fa-facebook"></i></a>
          <a href="#" aria-label="Twitter"><i class="fa-brands fa-twitter"></i></a>
          <a href="#" aria-label="Instagram"><i class="fa-brands fa-instagram"></i></a>
        </div>
      </div>
    </div>
    <div class="footer-bottom">
      <p>&copy; 2026 ScanJO. All rights reserved.</p>
      <a href="#top">Back to top <span>↑</span></a>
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

