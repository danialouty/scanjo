<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Understand Your Prescription · ScanJO</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
  <link rel="stylesheet" href="{{ asset('scanjo/styles/prescription.css') }}">
  <link rel="stylesheet" href="{{ asset('scanjo/styles/rtl.css') }}">
</head>
<body>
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
    <section id="prescription" class="hero">
      <div class="container hero-content">
        <div>
          <h1>Understand Your Prescription</h1>
          <p>Not sure what your doctor ordered? Upload your referral to help identify the scan, understand medical terms, and discover your next step.</p>
        </div>
        <div class="hero-icon">
          <i class="fa-solid fa-file-medical"></i>
        </div>
      </div>
    </section>

    <section class="upload-section">
      <div class="container">
        <div class="upload-card">
          @if (session('status'))<p role="status">{{ session('status') }}</p>@endif
          @auth
          @if(auth()->user()->role === 'patient')
          <form class="upload-box" action="{{ route('patient.prescriptions.store') }}" method="post" enctype="multipart/form-data">
            @csrf
            <i class="fa-solid fa-cloud-arrow-up"></i>
            <h3>Upload Your Doctor's Referral</h3>
            <p>Upload a clear photo or PDF of your medical referral (maximum 10 MB).</p>
            <label for="referral" class="btn-upload">
              <i class="fa-solid fa-paperclip"></i> Choose a File
            </label>
            <input type="file" id="referral" name="referral" accept=".jpg,.jpeg,.png,.pdf" required>
            <label for="scan-name">Scan name (optional)</label><input type="text" id="scan-name" name="scan_name" value="{{ old('scan_name') }}" maxlength="255" placeholder="e.g. MRI Lumbar Spine">
            @error('referral')<small role="alert">{{ $message }}</small>@enderror @error('scan_name')<small role="alert">{{ $message }}</small>@enderror
            <button type="submit" class="btn-upload">Save referral</button>
          </form>
          @else<p>Sign in with a patient account to upload a referral. <a href="{{ route('patient.login') }}">Patient sign in</a></p>@endif
          @else<p><a href="{{ route('patient.login') }}">Sign in as a patient</a> to upload a referral, or <a href="{{ route('patient.register') }}">create a patient account</a>.</p>@endauth

          <div class="privacy-note">
            <i class="fa-solid fa-shield-halved"></i>
            <p>Your referral may contain sensitive health information. Only upload documents you are comfortable sharing.</p>
          </div>

          <div class="divider"><span>or</span></div>

          <div class="alt-input">
            <label for="scan-name">Already know the scan name?</label>
            <form class="input-icon" action="{{ route('public.find-scans') }}" method="get">
              <i class="fa-solid fa-magnifying-glass"></i>
              <input type="text" id="scan-search" name="search" placeholder="e.g. MRI Lumbar Spine">
              <button type="submit">Search</button>
            </form>
          </div>
        </div>
      </div>
    </section>

    <section class="how-section">
      <div class="container">
        <h2>How It Works</h2>
        <div class="how-grid">
          <div class="how-card">
            <span>01</span>
            <i class="fa-solid fa-upload"></i>
            <h4>Upload</h4>
            <p>Share a clear image or PDF of your referral.</p>
          </div>
          <div class="how-card">
            <span>02</span>
            <i class="fa-solid fa-brain"></i>
            <h4>Understand</h4>
            <p>Referral analysis is not enabled yet. You can enter a known scan name to search the catalog.</p>
          </div>
          <div class="how-card">
            <span>03</span>
            <i class="fa-solid fa-hospital"></i>
            <h4>Find Your Scan</h4>
            <p>Confirm the scan details and explore medical centers that offer it.</p>
          </div>
        </div>
      </div>
    </section>

    <section class="preview-section">
      <div class="container">
        <h2>Your Scan, Explained</h2>
        <div class="preview-card"><span class="preview-badge"><i class="fa-solid fa-lock"></i> Private referrals</span>
          @forelse($prescriptions as $prescription)
            <div class="preview-row"><strong>Uploaded:</strong><span>{{ $prescription->created_at->format('d M Y') }}</span></div>
            <div class="preview-row"><strong>Scan name:</strong><span>{{ $prescription->ai_result ?: 'Not provided' }}</span></div>
            <div class="preview-row"><strong>Status:</strong><span>{{ ucfirst($prescription->analysis_status) }}</span></div>
          @empty
            <p>Your saved referrals will appear here after you sign in and upload one.</p>
          @endforelse
          <p class="preview-note"><i class="fa-solid fa-circle-info"></i> Uploaded referrals are stored privately. ScanJO does not currently analyze their contents; confirm medical instructions with your healthcare provider.</p>
        </div>
      </div>
    </section>

    <section class="next-section">
      <div class="container next-content">
        <h2>Ready to Find Your Scan?</h2>
        <p>Use your confirmed scan name to explore medical centers and equipment availability.</p>
        <a href="{{ route('public.find-scans') }}" class="btn-search">
          <i class="fa-solid fa-magnifying-glass"></i> Find Available Centers
        </a>
      </div>
    </section>

    <section class="safety-section">
      <div class="container safety-note">
        <i class="fa-solid fa-circle-info"></i>
        <p>ScanJO helps explain medical terminology and locate healthcare services. It does not provide diagnoses or replace medical advice. Confirm your referral details and preparation instructions with your healthcare provider.</p>
      </div>
    </section>
  </main>

  <footer class="footer">
    <div class="footer-main">
      <div class="footer-brand">
        <a href="{{ route('public.home') }}" class="logo">Scan<span>JO</span></a>
        <p>Care that feels clear. Understand your referral and find your next step with confidence.</p>
      </div>
      <div class="footer-column">
        <h2>Explore</h2>
        <a href="{{ route('public.home') }}">Home</a>
        <a href="{{ route('public.find-scans') }}">Find a scan</a>
        <a href="#prescription">Prescription</a>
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
