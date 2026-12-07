<x-guest-layout>
    <div class="mb-8">
        <span class="inline-flex rounded-full bg-sky-50 px-3 py-1.5 text-xs font-bold text-sky-700">حسابات الإدارة فقط</span>
        <h2 class="mt-4 text-2xl font-bold tracking-tight text-slate-950">تسجيل دخول الأدمن</h2>
        <p class="mt-2 text-sm leading-6 text-slate-500">أدخلي البريد الإلكتروني وكلمة المرور للمتابعة إلى لوحة الإدارة.</p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf

        <div>
            <label for="email" class="mb-2 block text-sm font-semibold text-slate-700">البريد الإلكتروني</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" dir="ltr" placeholder="admin@example.com"
                class="w-full rounded-xl border-slate-200 bg-slate-50 px-4 py-3 text-left text-sm placeholder:text-slate-400 focus:border-sky-500 focus:bg-white focus:ring-sky-500">
            @error('email')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
        </div>

        <div>
            <div class="mb-2 flex items-center justify-between gap-3">
                <label for="password" class="block text-sm font-semibold text-slate-700">كلمة المرور</label>
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}" class="text-xs font-semibold text-sky-700 hover:text-sky-900">نسيتِ كلمة المرور؟</a>
                @endif
            </div>
            <input id="password" name="password" type="password" required autocomplete="current-password" placeholder="أدخلي كلمة المرور"
                class="w-full rounded-xl border-slate-200 bg-slate-50 px-4 py-3 text-sm placeholder:text-slate-400 focus:border-sky-500 focus:bg-white focus:ring-sky-500">
            @error('password')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
        </div>

        <label for="remember_me" class="flex cursor-pointer items-center gap-2 text-sm text-slate-600">
            <input id="remember_me" name="remember" type="checkbox" class="rounded border-slate-300 text-sky-600 focus:ring-sky-500">
            تذكريني على هذا الجهاز
        </label>

        <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-sky-600 px-4 py-3 text-sm font-bold text-white shadow-lg shadow-sky-200 transition hover:bg-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-500 focus:ring-offset-2">
            تسجيل الدخول
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </button>
    </form>

    <p class="mt-7 border-t border-slate-100 pt-5 text-center text-xs leading-5 text-slate-400">هذه الصفحة مخصصة للأدمن ومديري المراكز المسجلين فقط.</p>
</x-guest-layout>
