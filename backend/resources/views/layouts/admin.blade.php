<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'لوحة الإدارة') · {{ config('app.name', 'Masterpiece') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root { color-scheme: light; --scanjo-blue: #2563eb; --scanjo-navy: #111827; --scanjo-light: #eff6ff; }
        body { background: #f7f9fc; color: var(--scanjo-navy); font-family: 'DM Sans', Tahoma, sans-serif; }
        .admin-card { border: 1px solid #e5eaf2; border-radius: 1.35rem; background: #fff; box-shadow: 0 8px 28px rgba(17, 24, 39, .045); }
        .admin-nav-link { display:flex; align-items:center; gap:.8rem; border-radius:0 999px 999px 0; padding:.85rem 1rem; color:#344256; font-weight:600; transition:.15s; }
        .admin-nav-link:hover, .admin-nav-link.active { background:#eff6ff; color:#2563eb; }
        .admin-nav-link svg { width:1.3rem; height:1.3rem; flex:none; }
        .admin-brand { display:flex; align-items:center; gap:.75rem; }
        .admin-brand-name { color:#111827; font:700 1.65rem/1 'Space Grotesk', 'DM Sans', sans-serif; letter-spacing:-.07em; }
        .admin-brand-name span { color:#2563eb; }
        .admin-brand-mark { display:grid; width:2.55rem; height:2.55rem; place-items:center; border:1px solid #dbeafe; border-radius:.85rem; background:#eff6ff; color:#2563eb; }
        .admin-brand-mark svg { width:1.55rem; height:1.55rem; }
        .text-sky-500,.text-sky-600,.text-sky-700,.text-indigo-600,.text-violet-600 { color:#2563eb!important; }
        .bg-sky-500,.bg-sky-600,.bg-indigo-600 { background-color:#2563eb!important; }
        .bg-sky-50,.bg-sky-100,.bg-violet-50 { background-color:#eff6ff!important; }
        .border-sky-200 { border-color:#bfdbfe!important; }
        .focus\:border-indigo-500:focus { border-color:#2563eb!important; }
        .focus\:ring-indigo-500:focus { --tw-ring-color:#2563eb!important; }
        .hover\:bg-sky-700:hover,.hover\:bg-sky-500:hover,.hover\:bg-indigo-500:hover { background-color:#1d4ed8!important; }
        .hover\:text-sky-900:hover,.hover\:text-sky-800:hover { color:#1e40af!important; }
        .focus\:ring-sky-500:focus { --tw-ring-color:#2563eb!important; }
        [x-cloak] { display:none!important; }
    </style>
</head>
<body class="font-sans text-slate-800 antialiased">
    <div x-data="{ sidebarOpen: false, portalLocale: document.documentElement.lang + '-JO' }" @portal-language.window="portalLocale = $event.detail + '-JO'" class="min-h-screen">
        <div x-show="sidebarOpen" x-cloak @click="sidebarOpen=false" class="fixed inset-0 z-40 bg-slate-900/40 lg:hidden"></div>
        <aside :class="sidebarOpen ? 'translate-x-0' : 'translate-x-full'" class="fixed inset-y-0 right-0 z-50 flex w-72 flex-col rounded-l-[2rem] bg-white shadow-xl transition-transform duration-200 lg:translate-x-0 lg:my-4 lg:mr-4 lg:h-[calc(100vh-2rem)] lg:rounded-[1.7rem]">
            <a href="{{ route('dashboard') }}" class="admin-brand h-24 px-6">
                <span class="admin-brand-mark" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3v6a4 4 0 0 0 8 0V3M4 3h4M12 3h4M10 13v2a5 5 0 0 0 10 0v-1"/><circle cx="20" cy="12" r="1.5"/></svg></span>
                <span><strong class="admin-brand-name block">Scan<span>JO</span></strong><small class="text-slate-500">لوحة الإدارة الطبية</small></span>
            </a>
            <nav class="flex-1 space-y-1 overflow-y-auto py-4" aria-label="التنقل الرئيسي">
                <p class="px-7 pb-2 pt-3 text-xs font-bold tracking-wide text-slate-400">الرئيسية</p>
                <a href="{{ route('dashboard') }}" class="admin-nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="8" height="8" rx="2"/><rect x="13" y="3" width="8" height="5" rx="2"/><rect x="13" y="10" width="8" height="11" rx="2"/><rect x="3" y="13" width="8" height="8" rx="2"/></svg>نظرة عامة</a>
                <p class="px-7 pb-2 pt-7 text-xs font-bold tracking-wide text-slate-400">إدارة الرعاية</p>
                <a href="{{ route('admin.centers') }}" class="admin-nav-link {{ request()->routeIs('admin.centers') ? 'active' : '' }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 21V7l8-4 8 4v14M2 21h20M9 21v-5h6v5M8 9h.01M12 9h.01M16 9h.01" stroke-linecap="round" stroke-linejoin="round"/></svg>المراكز الطبية</a>
                <a href="{{ route('admin.users') }}" class="admin-nav-link {{ request()->routeIs('admin.users') ? 'active' : '' }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0m3-11v6m3-3h-6" stroke-linecap="round"/></svg>مدراء المركز</a>
                <a href="{{ route('admin.patients') }}" class="admin-nav-link {{ request()->routeIs('admin.patients') ? 'active' : '' }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 21v-2a4 4 0 0 1 4-4h4a4 4 0 0 1 4 4v2M10 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm10-7v6m3-3h-6" stroke-linecap="round"/></svg>المرضى</a>
                <a href="{{ route('admin.appointments') }}" class="admin-nav-link {{ request()->routeIs('admin.appointments') ? 'active' : '' }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18M8 14h3m-3 3h7" stroke-linecap="round"/></svg>مواعيد المرضى</a>
                <a href="{{ route('admin.slots') }}" class="admin-nav-link {{ request()->routeIs('admin.slots') ? 'active' : '' }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2" stroke-linecap="round"/></svg>فترات المواعيد</a>
                <a href="{{ route('admin.devices') }}" class="admin-nav-link {{ request()->routeIs('admin.devices') ? 'active' : '' }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="5" y="3" width="14" height="18" rx="2"/><path d="M9 7h6m-6 4h6m-6 4h3" stroke-linecap="round"/></svg>الأجهزة الطبية</a>
                <a href="{{ route('admin.procedures') }}" class="admin-nav-link {{ request()->routeIs('admin.procedures') ? 'active' : '' }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M8 3v5l-4 8a4 4 0 0 0 4 5h8a4 4 0 0 0 4-5l-4-8V3M8 8h8m-9 7h10" stroke-linecap="round" stroke-linejoin="round"/></svg>الإجراءات الطبية</a>
                <a href="{{ route('admin.payments') }}" class="admin-nav-link {{ request()->routeIs('admin.payments') ? 'active' : '' }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18M7 15h4" stroke-linecap="round"/></svg>حركات الدفع</a>
            </nav>
            <div class="p-4 pt-2"><div class="flex items-center gap-3 rounded-2xl bg-sky-50 p-3"><span class="flex h-11 w-11 items-center justify-center rounded-full bg-sky-100 text-lg font-bold text-sky-700">{{ mb_substr(auth()->user()->name, 0, 1) }}</span><div class="min-w-0 flex-1"><p class="truncate font-bold text-slate-900">{{ auth()->user()->name }}</p><p class="text-xs text-slate-500">{{ auth()->user()->role === 'super_admin' ? 'مدير النظام' : 'مدير' }}</p></div></div></div>
        </aside>
        <div class="min-h-screen lg:pr-[19rem]">
            <header class="sticky top-0 z-30 px-3 pt-3 sm:px-6 lg:px-8">
                <div class="admin-card flex min-h-[4.5rem] items-center justify-between gap-3 px-4 sm:px-6">
                    @include('layouts.language')
                    <button type="button" @click="sidebarOpen=true" class="rounded-xl p-2 text-slate-600 hover:bg-slate-100 lg:hidden" aria-label="فتح القائمة"><svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 6h16M4 12h16M4 18h16" stroke-linecap="round"/></svg></button>
                    <div class="hidden min-w-0 sm:block"><p class="text-xs text-slate-400">لوحة الإدارة</p><h1 class="truncate font-bold text-slate-900">@yield('title', 'نظرة عامة')</h1></div>
                    <label class="hidden max-w-sm flex-1 items-center gap-2 rounded-full border border-slate-200 px-4 py-2 text-slate-400 md:flex"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4" stroke-linecap="round"/></svg><input type="search" placeholder="ابحث في لوحة الإدارة..." class="w-full border-0 p-0 text-sm text-slate-700 outline-none focus:ring-0"></label>
                    <div class="flex items-center gap-3"><span data-portal-day class="hidden rounded-full bg-sky-50 px-3 py-1.5 text-xs font-bold text-sky-700 sm:inline">{{ now()->locale('ar')->translatedFormat('l، j F') }}</span><div x-data="{ userMenuOpen: false }" @click.outside="userMenuOpen = false" class="relative"><button type="button" @click="userMenuOpen = !userMenuOpen" :aria-expanded="userMenuOpen.toString()" aria-haspopup="menu" class="flex items-center gap-3 rounded-xl p-1.5 text-right transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-sky-500"><span class="flex h-10 w-10 items-center justify-center rounded-full bg-sky-50 font-bold text-sky-700">{{ mb_substr(auth()->user()->name, 0, 1) }}</span><span class="hidden sm:block"><strong class="block text-sm text-slate-900">{{ auth()->user()->name }}</strong><small class="text-slate-500">{{ auth()->user()->role === 'super_admin' ? 'مدير النظام' : 'مدير' }}</small></span><svg class="h-4 w-4 text-slate-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.22 7.47a.75.75 0 0 1 1.06 0L10 11.19l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 8.53a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd"/></svg></button><div x-show="userMenuOpen" x-cloak x-transition class="absolute left-0 top-full z-50 mt-2 w-52 overflow-hidden rounded-xl border border-slate-200 bg-white py-1 shadow-lg" role="menu"><div class="border-b border-slate-100 px-4 py-3"><p class="truncate text-sm font-semibold text-slate-900">{{ auth()->user()->name }}</p><p class="truncate text-xs text-slate-500">{{ auth()->user()->email }}</p></div><form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" role="menuitem" class="w-full px-4 py-3 text-right text-sm font-semibold text-rose-600 transition hover:bg-rose-50">تسجيل الخروج</button></form></div></div></div>
                </div>
            </header>
            <main class="mx-auto max-w-[1600px] px-3 py-6 sm:px-6 sm:py-8 lg:px-8">@yield('content')</main>
        </div>
    </div>
</body>
</html>
