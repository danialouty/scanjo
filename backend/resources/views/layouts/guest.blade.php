<!DOCTYPE html>
<html lang="ar" dir="rtl">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>@yield('title', 'دخول الإدارة') · SCAN JO</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <style>
            body { background: #eef4f9; font-family: Figtree, Tahoma, sans-serif; }
            [x-cloak] { display:none!important; }
        </style>
    </head>
    <body class="min-h-screen antialiased text-slate-800">
        <div class="flex min-h-screen flex-col">
            <header class="mx-auto flex w-full max-w-7xl items-center justify-between px-5 py-6 sm:px-8">
                @include('layouts.language')
                <a href="{{ route('login') }}" class="inline-flex items-center gap-3" aria-label="SCAN JO">
                    <span class="text-2xl font-black tracking-tight text-slate-900"><span class="text-sky-600">SCAN</span> JO</span>
                    <span class="hidden h-8 border-r border-slate-300 sm:block"></span>
                    <span class="hidden text-sm text-slate-500 sm:block">لوحة الإدارة الطبية</span>
                </a>
                <span class="rounded-full border border-slate-200 bg-white/80 px-3 py-1.5 text-xs font-semibold text-slate-500">دخول آمن للإدارة</span>
            </header>

            <main class="flex flex-1 items-center justify-center px-4 pb-12 pt-4 sm:px-6">
                <div class="grid w-full max-w-5xl overflow-hidden rounded-[2rem] border border-slate-200 bg-white shadow-xl shadow-slate-200/70 lg:grid-cols-[1fr_1.05fr]">
                    <section class="relative hidden overflow-hidden bg-gradient-to-br from-sky-600 to-cyan-500 p-10 text-white lg:flex lg:flex-col lg:justify-between">
                        <div class="absolute -left-20 -top-20 h-72 w-72 rounded-full border-[35px] border-white/10"></div>
                        <div class="absolute -bottom-28 -right-24 h-80 w-80 rounded-full border-[45px] border-white/10"></div>
                        <div class="relative">
                            <span class="inline-flex h-14 w-14 items-center justify-center rounded-2xl bg-white/15 ring-1 ring-inset ring-white/25">
                                <svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 13V5a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v8M3 13h18v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-6Z" stroke-linejoin="round"/><path d="M8 9h2l1.2-2 2 5 1.1-3H16" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </span>
                            <h1 class="mt-8 text-3xl font-bold leading-tight">إدارة الرعاية الطبية<br>بسهولة ووضوح</h1>
                            <p class="mt-4 max-w-sm text-sm leading-7 text-sky-50">سجّلي الدخول لمتابعة المراكز والمرضى والمواعيد والمدفوعات من لوحة واحدة.</p>
                        </div>
                        <p class="relative text-xs text-sky-100">SCAN JO · نظام إدارة المراكز الطبية</p>
                    </section>

                    <section class="p-6 sm:p-10 lg:p-12">
                        {{ $slot }}
                    </section>
                </div>
            </main>
        </div>
    </body>
</html>
