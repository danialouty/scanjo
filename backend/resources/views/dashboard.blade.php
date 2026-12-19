@extends('layouts.admin')

@section('title', 'نظرة عامة')

@section('content')
<div x-data="adminOverview" x-init="load()" x-cloak class="space-y-6">
    <div x-show="error" role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" x-text="error"></div>

    <section class="grid gap-5 2xl:grid-cols-[1.6fr_1fr_1fr]">
        <article class="admin-card relative min-h-64 overflow-hidden p-6 sm:p-8">
            <div class="relative z-10 max-w-xl">
                <span class="inline-flex rounded-full bg-sky-50 px-3 py-1 text-xs font-bold text-sky-700">ملخص الرعاية الصحية</span>
                <h2 class="mt-4 text-2xl font-bold text-slate-950 sm:text-3xl">أهلًا {{ auth()->user()->name }}، يومك سعيد</h2>
                <p class="mt-2 max-w-lg leading-7 text-slate-500">تابعي نشاط المراكز والمواعيد والمدفوعات من مكان واحد، وكل الأرقام تتحدث من واجهة الإدارة.</p>
                <div class="mt-6 flex flex-wrap gap-2">
                    <a href="{{ route('admin.appointments') }}" class="rounded-xl bg-sky-600 px-4 py-2.5 text-sm font-bold text-white shadow-md shadow-sky-200 hover:bg-sky-700">مواعيد المرضى</a>
                    <a href="{{ route('admin.users') }}" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-bold text-slate-700 hover:bg-slate-50">إضافة مستخدم</a>
                </div>
            </div>
            <div class="absolute bottom-0 left-2 hidden h-44 w-44 items-center justify-center rounded-t-full bg-sky-50 sm:flex"><div class="flex h-28 w-28 items-center justify-center rounded-full bg-white shadow-lg"><svg class="h-16 w-16 text-sky-500" viewBox="0 0 64 64" fill="none"><path d="M32 7v50M7 32h50" stroke="currentColor" stroke-width="10" stroke-linecap="round"/><circle cx="32" cy="32" r="25" stroke="currentColor" stroke-opacity=".18" stroke-width="3"/></svg></div></div>
        </article>
        <article class="admin-card p-6">
            <div class="flex items-start justify-between"><div><h3 class="text-lg font-bold text-slate-950">المدفوعات الناجحة</h3><p class="mt-1 text-sm text-slate-500">آخر ٧ أيام · دينار أردني</p></div><span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700">مباشر</span></div>
            <div class="mt-7 flex h-28 items-end justify-between gap-2" aria-label="رسم مبسط للمدفوعات اليومية">
                <template x-for="(day, index) in paymentsByDay" :key="index"><div class="flex h-full flex-1 flex-col items-center justify-end gap-2"><div class="w-full max-w-7 rounded-t-full bg-sky-500 transition-all" :style="`height:${barHeight(day.amount)}`" :title="`${day.amount.toLocaleString(portalLocale)} د.أ`"></div><span class="text-[11px] text-slate-500" x-text="day.label"></span></div></template>
            </div>
            <a href="{{ route('admin.payments') }}" class="mt-5 inline-flex text-sm font-bold text-sky-700">عرض كل حركات الدفع ←</a>
        </article>
        <article class="admin-card p-6">
            <div class="flex items-start justify-between"><div><h3 class="text-lg font-bold text-slate-950">حالة الأجهزة</h3><p class="mt-1 text-sm text-slate-500">الأجهزة المسجلة في المراكز</p></div><span class="flex h-10 w-10 items-center justify-center rounded-xl bg-violet-50 text-xl text-violet-600">⌕</span></div>
            <div class="mt-7 space-y-4">
                <template x-for="item in [{key:'available',label:'متاحة',color:'bg-emerald-400'},{key:'maintenance',label:'تحت الصيانة',color:'bg-amber-400'},{key:'unavailable',label:'غير متاحة',color:'bg-rose-400'}]" :key="item.key"><div><div class="mb-1.5 flex justify-between text-sm"><span class="text-slate-600" x-text="item.label"></span><strong x-text="deviceStatuses[item.key].toLocaleString(portalLocale)"></strong></div><div class="h-2 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full" :class="item.color" :style="`width:${devicePercent(item.key)}%`"></div></div></div></template>
            </div>
            <a href="{{ route('admin.devices') }}" class="mt-5 inline-flex text-sm font-bold text-sky-700">إدارة الأجهزة ←</a>
        </article>
    </section>

    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="الإحصائيات الرئيسية">
        @php($cards = [
            ['key' => 'centers', 'label' => 'المراكز الطبية', 'route' => 'admin.centers', 'tone' => 'bg-sky-50 text-sky-700', 'icon' => '＋'],
            ['key' => 'patients', 'label' => 'المرضى المسجلون', 'route' => 'admin.patients', 'tone' => 'bg-violet-50 text-violet-700', 'icon' => '♙'],
            ['key' => 'todayAppointments', 'label' => 'مواعيد اليوم', 'route' => 'admin.appointments', 'tone' => 'bg-cyan-50 text-cyan-700', 'icon' => '▦'],
            ['key' => 'pendingAppointments', 'label' => 'بانتظار التأكيد', 'route' => 'admin.appointments', 'tone' => 'bg-amber-50 text-amber-700', 'icon' => '◷'],
            ['key' => 'devices', 'label' => 'الأجهزة الطبية', 'route' => 'admin.devices', 'tone' => 'bg-teal-50 text-teal-700', 'icon' => '▤'],
            ['key' => 'payments', 'label' => 'حركات الدفع', 'route' => 'admin.payments', 'tone' => 'bg-emerald-50 text-emerald-700', 'icon' => 'د.أ'],
        ])
        @foreach($cards as $card)
        <article class="admin-card p-5 transition hover:-translate-y-0.5 hover:shadow-lg">
            <div class="flex items-start justify-between"><div><p class="text-sm font-semibold text-slate-500">{{ $card['label'] }}</p><p class="mt-3 text-3xl font-bold text-slate-950" x-text="(statistics.{{ $card['key'] }} || 0).toLocaleString(portalLocale)">—</p></div><span class="flex h-12 w-12 items-center justify-center rounded-2xl {{ $card['tone'] }} font-bold">{{ $card['icon'] }}</span></div>
            <a href="{{ route($card['route']) }}" class="mt-4 inline-flex text-xs font-bold text-sky-700">عرض التفاصيل ←</a>
        </article>
        @endforeach
    </section>

    <section class="grid gap-5 2xl:grid-cols-[1.55fr_1fr]">
        <article class="admin-card overflow-hidden">
            <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-5 sm:px-7"><div><h3 class="text-lg font-bold text-slate-950">أحدث مواعيد المرضى</h3><p class="mt-1 text-sm text-slate-500">آخر المواعيد المسجلة عبر API</p></div><a href="{{ route('admin.appointments') }}" class="shrink-0 text-sm font-bold text-sky-700">كل المواعيد ←</a></div>
            <div class="overflow-x-auto"><table class="min-w-full divide-y divide-slate-100 text-right text-sm"><thead class="bg-slate-50/80 text-xs font-bold text-slate-500"><tr><th class="px-5 py-3.5">المريض</th><th class="px-5 py-3.5">الإجراء الطبي</th><th class="px-5 py-3.5">المركز</th><th class="px-5 py-3.5">وقت الموعد</th><th class="px-5 py-3.5">الحالة</th></tr></thead><tbody class="divide-y divide-slate-100">
                <template x-for="appointment in recentAppointments" :key="appointment.id"><tr class="hover:bg-sky-50/40"><td class="whitespace-nowrap px-5 py-4 font-semibold text-slate-800" x-text="appointment.patient?.user?.name || 'مريض غير محدد'"></td><td class="whitespace-nowrap px-5 py-4 text-slate-600" x-text="appointment.procedure?.name || 'غير محدد'"></td><td class="whitespace-nowrap px-5 py-4 text-slate-600" x-text="appointment.slot?.center_device?.medical_center?.name || 'غير محدد'"></td><td class="whitespace-nowrap px-5 py-4 text-slate-600" x-text="formatDate(appointment.slot?.starts_at)"></td><td class="whitespace-nowrap px-5 py-4"><span class="rounded-full px-2.5 py-1 text-xs font-bold ring-1 ring-inset" :class="statusClass(appointment.status)" x-text="statusLabel(appointment.status)"></span></td></tr></template>
                <tr x-show="loading"><td colspan="5" class="px-5 py-12 text-center text-slate-500">جارٍ تحميل البيانات…</td></tr><tr x-show="!loading && recentAppointments.length===0"><td colspan="5" class="px-5 py-12 text-center text-slate-500">لا توجد مواعيد لعرضها.</td></tr>
            </tbody></table></div>
        </article>
        <article class="admin-card overflow-hidden">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-5"><div><h3 class="text-lg font-bold text-slate-950">آخر حركات الدفع</h3><p class="mt-1 text-sm text-slate-500">معاملات المرضى الأخيرة</p></div><a href="{{ route('admin.payments') }}" class="text-sm font-bold text-sky-700">عرض الكل ←</a></div>
            <div class="divide-y divide-slate-100"><template x-for="payment in recentPayments" :key="payment.id"><div class="flex items-center gap-3 px-5 py-4"><span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-sky-50 font-bold text-sky-600">د.أ</span><div class="min-w-0 flex-1"><p class="truncate text-sm font-bold text-slate-800" x-text="payment.appointment?.patient?.user?.name || 'مريض'"></p><p class="mt-1 truncate text-xs text-slate-500" x-text="payment.transaction_reference || payment.appointment?.procedure?.name || 'دفعة طبية'"></p></div><div class="text-left"><p class="text-sm font-bold text-slate-900" x-text="`${Number(payment.amount).toLocaleString(portalLocale)} ${payment.currency || 'JOD'}`"></p><p class="mt-1 text-xs" :class="payment.status==='successful' ? 'text-emerald-600' : 'text-amber-600'" x-text="payment.status==='successful' ? 'ناجحة' : payment.status==='failed' ? 'فاشلة' : payment.status==='refunded' ? 'مستردة' : 'قيد الانتظار'"></p></div></div></template><div x-show="!loading && recentPayments.length===0" class="p-8 text-center text-sm text-slate-500">لا توجد مدفوعات لعرضها.</div></div>
        </article>
    </section>
</div>
@endsection
