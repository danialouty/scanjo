<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Discover Nearby Centers | ScanJO</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

  <link rel="stylesheet" href="{{ asset('scanjo/styles/discoverCenters.css') }}">
  <link rel="stylesheet" href="{{ asset('scanjo/styles/rtl.css') }}">
</head>
<body>

  <header id="top">
    <div class="navbar">
      <a href="{{ route('public.home') }}" class="logo">
        Scan<span>JO<i class="fa-solid fa-stethoscope"></i></span>
      </a>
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
    <section class="page-intro">
      <div class="page-intro-content">
        <span class="eyebrow">Your Health, Simplified</span>
        <h1>Discover Nearby Centers</h1>
        <p>Find medical centers across Jordan, explore their services, and discover where to get the care you need.</p>
      </div>
    </section>

    <section class="search-section">
      <div class="content-width">
        <form action="{{ route('public.centers') }}" method="get" class="center-search-form">
          <div class="search-bar"><i class="fa-solid fa-magnifying-glass"></i><input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search by center, city, or procedure..."></div>
          <div class="filters">
            <select name="city"><option value="">All Cities</option>@foreach ($cities as $city)<option value="{{ $city }}" @selected(($filters['city'] ?? '') === $city)>{{ $city }}</option>@endforeach</select>
            <select name="procedure_id"><option value="">All Procedures</option>@foreach ($procedures as $procedure)<option value="{{ $procedure->id }}" @selected((int) ($filters['procedure_id'] ?? 0) === $procedure->id)>{{ $procedure->name }}</option>@endforeach</select>
            <select name="availability"><option value="any">Any Availability</option><option value="available" @selected(($filters['availability'] ?? '') === 'available')>Available Appointments</option></select>
            <button type="submit" class="btn-primary">Search centers</button>
          </div>
        </form>
      </div>
    </section>

    <section class="results-section">
      <div class="content-width results-layout">
        <div class="center-list">
          @forelse ($centers as $center)
            <article class="center-card">
              <div class="card-head"><h3>{{ $center->name }}</h3><span class="badge {{ $center->available_slots_count ? '' : 'badge-muted' }}">{{ $center->available_slots_count ? 'Appointments available' : 'No available slots' }}</span></div>
              <p class="card-location"><i class="fa-solid fa-location-dot"></i> {{ $center->city }}{{ $center->address ? ', '.$center->address : '' }}</p>
              <div class="card-tags">@forelse($center->procedures as $procedure)<span>{{ $procedure->name }}</span>@empty<span>No procedures listed</span>@endforelse</div>
              <p class="center-counts">{{ $center->available_devices_count }} available devices · {{ $center->available_slots_count }} upcoming time slots</p>
              <div class="card-actions"><a href="{{ route('public.find-scans', ['center_id' => $center->id]) }}" class="btn-primary">View available scans</a><a href="https://www.google.com/maps/search/?api=1&query={{ rawurlencode($center->address.', '.$center->city) }}" class="btn-link" target="_blank" rel="noopener"><i class="fa-solid fa-diamond-turn-right"></i> Directions</a><a href="{{ route('public.compare', ['centers' => [$center->id]]) }}" class="btn-link">Compare</a></div>
            </article>
          @empty
            <div class="empty-state"><i class="fa-solid fa-circle-info"></i><p>No centers match your search yet. Try a different city or procedure.</p></div>
          @endforelse
          <div class="mt-6">{{ $centers->links() }}</div>
        </div>

        <div class="map-wrapper">
            <div class="map-canvas"><div class="map-grid"></div><div class="map-label"><i class="fa-solid fa-map-location-dot"></i> Jordan</div><div class="center-summary"><strong>{{ $centers->total() }} centers</strong><span>Filter by city to find nearby services.</span></div></div>
          <p class="map-note"><i class="fa-solid fa-circle-info"></i> Select Directions on a center to open its location in maps.</p>
        </div>

      </div>
    </section>
  </main>

  <footer class="footer">
    <div class="footer-main">
      <div class="footer-brand">
        <a href="{{ route('public.home') }}" class="logo">Scan<span>JO</span></a>
        <p>Care that feels clear.</p>
      </div>
      <div class="footer-column">
        <h2>Explore</h2>
        <a href="{{ route('public.home') }}#find-scan">Home</a>
        <a href="{{ route('public.home') }}#about-us">About us</a>
        <a href="{{ route('public.home') }}#find-scan">Services</a>
        <a href="{{ route('public.home') }}#faq">FAQ</a>
      </div>
      <div class="footer-column footer-social-column">
        <h2>Connect with us</h2>
        <p>Follow ScanJO for clearer healthcare guidance.</p>
        <div class="socials" aria-label="Social media links">
          <a href="#" aria-label="Facebook"><i class="fa-brands fa-facebook"></i></a>
          <a href="#" aria-label="Twitter"><i class="fa-brands fa-twitter"></i></a>
          <a href="#" aria-label="Instagram"><i class="fa-brands fa-instagram"></i></a>
        </div>
      </div>
    </div>
    <div class="footer-bottom">
      <p>&copy; 2026 ScanJO. All rights reserved.</p>
      <a href="#top">Back to top <span aria-hidden="true">↑</span></a>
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
