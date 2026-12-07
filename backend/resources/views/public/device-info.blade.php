<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>{{ $centerDevice->medicalDevice->name }} · ScanJO</title>
  <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
  <link rel="stylesheet" href="{{ asset('scanjo/styles/device_info.css') }}">
  <link rel="stylesheet" href="{{ asset('scanjo/styles/rtl.css') }}">
</head>
<body>
<header id="top"><div class="navbar">
  <a href="{{ route('public.home') }}" class="logo">Scan<span>JO<i class="fa-solid fa-stethoscope"></i></span></a>
  <nav><a href="{{ route('public.home') }}#find-scan">Home</a><a href="{{ route('public.home') }}#about-us">About us</a>
    <details class="services-menu"><summary class="active">Services <span>⌄</span></summary><div class="services-dropdown">
      <a href="{{ route('public.find-scans') }}">Find a scan</a><a href="{{ route('public.prescription') }}">Understand your prescription</a><a href="{{ route('public.centers') }}">Discover nearby centers</a><a href="{{ route('public.compare') }}">Compare options</a>
    </div></details><a href="{{ route('public.home') }}#faq">FAQ</a>
  </nav><div class="nav-actions"><button class="language-button" type="button" aria-label="Switch to English"><span class="language-active">ع</span><span class="language-divider">/</span><span>EN</span></button><a href="{{ auth()->check() ? route('public.find-scans') : route('patient.login') }}" class="nav-button">Get started <span>↗</span></a></div>
</div></header>
<main><section class="device-page"><div class="content-width">
  <a class="back-link" href="{{ route('public.find-scans') }}"><i class="fa-solid fa-arrow-left"></i> Back to available devices</a>
  <div class="device-layout"><div class="device-information">
    <span class="eyebrow">Device information</span><span class="scan-badge">{{ $centerDevice->medicalDevice->type }}</span>
    <h1>{{ $centerDevice->medicalDevice->name }}</h1>
    <p class="center-name"><i class="fa-solid fa-hospital"></i> {{ $centerDevice->medicalCenter->name }}</p>
    <p class="device-description">{{ $centerDevice->medicalDevice->description ?: 'The center has not added a device description yet.' }}</p>
    <div class="information-grid">
      <div class="information-item"><i class="fa-solid fa-location-dot"></i><div><span>Location</span><strong>{{ collect([$centerDevice->medicalCenter->city, $centerDevice->medicalCenter->address])->filter()->join(', ') ?: 'Not provided' }}</strong></div></div>
      <div class="information-item"><i class="fa-solid fa-tag"></i><div><span>Estimated price</span><strong>Not provided by center</strong></div></div>
      <div class="information-item"><i class="fa-solid fa-calendar-check"></i><div><span>Available slots</span><strong>{{ $slots->count() }} upcoming</strong></div></div>
      <div class="information-item"><i class="fa-solid fa-circle-check"></i><div><span>Current status</span><strong class="{{ $centerDevice->status === 'available' ? 'available' : '' }}">{{ ucfirst(str_replace('_', ' ', $centerDevice->status)) }}</strong></div></div>
    </div>
    <div class="info-block"><h2><i class="fa-solid fa-clipboard-check"></i> Preparation instructions</h2><p>{{ $centerDevice->medicalDevice->preparation_instructions ?: 'Please contact the center for preparation instructions.' }}</p></div>
  </div><div class="device-image-panel"><img src="{{ asset('scanjo/images/mri.jpg') }}" alt="{{ $centerDevice->medicalDevice->name }}"><div class="image-caption"><i class="fa-solid fa-hospital"></i> {{ $centerDevice->medicalCenter->name }}</div></div></div>
  <section class="booking-panel" aria-labelledby="bookingHeading"><div><span class="eyebrow">Next step</span><h2 id="bookingHeading">Request an appointment</h2><p>Select an available slot. The center will confirm your appointment.</p></div>
  @auth
    @if (auth()->user()->role === 'patient')
      <form action="{{ route('patient.appointments.store') }}" method="post">@csrf
        <div class="form-row"><label>Medical procedure<select name="medical_procedure_id" required><option value="" disabled @selected(!$selectedProcedureId)>Select a procedure</option>@foreach($procedures as $procedure)<option value="{{ $procedure->id }}" @selected((string)$selectedProcedureId === (string)$procedure->id)>{{ $procedure->name }}</option>@endforeach</select></label>
        <label>Available appointment<select name="appointment_slot_id" required><option value="" disabled selected>Select a date and time</option>@foreach($slots as $slot)<option value="{{ $slot->id }}">{{ $slot->starts_at->format('D, d M Y · h:i A') }}</option>@endforeach</select></label></div>
        <label>Notes (optional)<textarea name="notes" rows="3" maxlength="2000" placeholder="Add a note for the center">{{ old('notes') }}</textarea></label>
        @error('medical_procedure_id')<p role="alert">{{ $message }}</p>@enderror @error('appointment_slot_id')<p role="alert">{{ $message }}</p>@enderror
        @if($slots->isEmpty() || $procedures->isEmpty())<p>No bookable appointment slots are currently available for this device.</p>@else<button class="confirm-button" type="submit"><i class="fa-solid fa-calendar-check"></i> Send booking request</button>@endif
      </form>
    @else <p>Sign in with a patient account to request an appointment.</p>
    @endif
  @else <p><a href="{{ route('patient.login') }}">Sign in as a patient</a> to request an appointment. <a href="{{ route('patient.register') }}">Create an account</a></p>@endauth
  </section>
</div></section></main>
<footer class="footer"><div class="footer-bottom"><p>&copy; {{ date('Y') }} ScanJO. All rights reserved.</p><a href="#top">Back to top ↑</a></div></footer>
<script>const header=document.querySelector('header');const updateHeaderState=()=>header.classList.toggle('scrolled',window.scrollY>24);updateHeaderState();window.addEventListener('scroll',updateHeaderState,{passive:true});</script>
  <script src="https://unpkg.com/i18next@27.2.10/dist/umd/i18next.min.js"></script>
  <script src="{{ asset('scanjo/js/i18n.js') }}"></script>
</body></html>
