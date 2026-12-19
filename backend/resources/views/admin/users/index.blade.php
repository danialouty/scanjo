@extends('layouts.admin')

@section('title', 'مدراء المركز')

@section('content')
    <div x-data="adminUsers" x-init="load()" x-cloak class="space-y-5">
        <section class="flex flex-wrap items-end justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <div>
                <h2 class="text-lg font-bold text-slate-950">مدراء المركز</h2>
                <p class="mt-1 text-sm text-slate-500">هذه القائمة تعرض مديري المراكز فقط، ويمكن البحث عنهم أو اختيار مركز محدد.</p>
            </div>
            @if (auth()->user()->role === 'super_admin')
                <button type="button" @click="openCreate()" class="rounded-xl bg-slate-950 px-4 py-2.5 text-sm font-bold text-white hover:bg-slate-800">إضافة مدير مركز</button>
            @endif
        </section>

        <div x-show="success" role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" x-text="success"></div>
        <div x-show="error" role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" x-text="error"></div>

        <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                <label class="block"><span class="mb-1 block text-xs font-semibold text-slate-600">بحث بالاسم أو البريد أو المركز</span><input type="search" x-model="search" @input.debounce.350ms="load()" placeholder="اسم المدير أو بريده أو اسم المركز" class="w-full rounded-xl border-slate-200 text-sm shadow-sm focus:border-cyan-500 focus:ring-cyan-500"></label>
                <label class="block"><span class="mb-1 block text-xs font-semibold text-slate-600">المركز الذي يديره</span><select x-model="centerFilter" @change="load()" class="w-full rounded-xl border-slate-200 text-sm"><option value="">كل المراكز</option><template x-for="center in centers" :key="center.id"><option :value="center.id" x-text="center.name"></option></template></select></label>
                <div class="flex items-end"><button type="button" @click="clearFilters()" class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50">مسح البحث والفلاتر</button></div>
            </div>

            <div class="mt-5 overflow-x-auto rounded-xl border border-slate-100">
                <table class="min-w-full divide-y divide-slate-100 text-right text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold text-slate-500">
                        <tr><th class="px-4 py-3">اسم المدير</th><th class="px-4 py-3">البريد الإلكتروني</th><th class="px-4 py-3">المركز</th><th class="px-4 py-3">تاريخ الإضافة</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-for="user in rows" :key="user.id">
                            <tr class="hover:bg-slate-50/80">
                                <td class="whitespace-nowrap px-4 py-3.5 font-semibold text-slate-800" x-text="user.name"></td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-slate-600" x-text="user.email"></td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-slate-600" x-text="user.managed_medical_centers?.map(center => center.name).join('، ') || '—'"></td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-slate-500" x-text="new Date(user.created_at).toLocaleDateString(portalLocale)"></td>
                            </tr>
                        </template>
                        <tr x-show="!loading && rows.length === 0"><td colspan="4" class="px-4 py-12 text-center text-slate-500">لا يوجد مدراء مراكز مطابقون. جرّبي تغيير البحث أو اختيار مركز آخر.</td></tr>
                        <tr x-show="loading"><td colspan="4" class="px-4 py-12 text-center text-slate-500">جارٍ تحميل مدراء المراكز…</td></tr>
                    </tbody>
                </table>
            </div>
            <div class="mt-4 flex items-center justify-between text-sm text-slate-600">
                <span x-text="`الصفحة ${pagination.current_page} من ${pagination.last_page} · ${pagination.total} مدير مركز`"></span>
                <div class="flex gap-2">
                    <button type="button" @click="load(pagination.prev_page_url)" :disabled="!pagination.prev_page_url || loading" class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold disabled:opacity-50">السابق</button>
                    <div class="relative" @click.outside="showPagePicker = false">
                        <button type="button" @click="nextPage()" :disabled="!pagination.next_page_url || loading" class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold disabled:opacity-50">التالي</button>
                        <div x-show="showPagePicker" x-transition class="absolute bottom-full left-0 z-20 mb-2 w-64 max-w-[calc(100vw-2rem)] rounded-xl border border-slate-200 bg-white p-4 shadow-xl">
                            <label for="users-page-choice" class="text-xs font-semibold text-slate-700">الانتقال إلى صفحة</label>
                            <div class="mt-2 flex gap-2">
                                <input id="users-page-choice" type="number" min="1" :max="pagination.last_page" x-model.number="pageChoice" @keydown.enter.prevent="goToPage()" class="w-full rounded-lg border-slate-200 text-sm">
                                <button type="button" @click="goToPage()" class="rounded-lg bg-slate-950 px-3 text-xs font-bold text-white">اذهب</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <div x-show="modalOpen" @keydown.escape.window="modalOpen = false" class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-950/50 p-4" role="dialog" aria-modal="true" aria-labelledby="user-form-title">
            <div @click.outside="modalOpen = false" class="my-8 max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white shadow-2xl">
                <form @submit.prevent="save()">
                    <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                        <div><h3 id="user-form-title" class="font-bold text-slate-950">إضافة مدير مركز</h3><p class="mt-1 text-xs text-slate-500">اختاري المركز الذي سيتولى إدارته.</p></div>
                        <button type="button" @click="modalOpen = false" aria-label="إغلاق" class="text-2xl text-slate-400 hover:text-slate-700">&times;</button>
                    </div>
                    <div class="grid gap-4 px-6 py-5 sm:grid-cols-2">
                        <label class="block"><span class="mb-1 block text-sm font-medium">الاسم *</span><input x-model="form.name" required maxlength="255" class="w-full rounded-xl border-slate-200 text-sm"><span class="mt-1 block text-xs text-rose-600" x-text="fieldError('name')"></span></label>
                        <label class="block"><span class="mb-1 block text-sm font-medium">البريد الإلكتروني *</span><input type="email" x-model="form.email" required class="w-full rounded-xl border-slate-200 text-sm"><span class="mt-1 block text-xs text-rose-600" x-text="fieldError('email')"></span></label>
                        <label class="block"><span class="mb-1 block text-sm font-medium">كلمة المرور *</span><input type="password" x-model="form.password" required minlength="8" class="w-full rounded-xl border-slate-200 text-sm"><span class="mt-1 block text-xs text-rose-600" x-text="fieldError('password')"></span></label>
                        <label class="block"><span class="mb-1 block text-sm font-medium">تأكيد كلمة المرور *</span><input type="password" x-model="form.password_confirmation" required minlength="8" class="w-full rounded-xl border-slate-200 text-sm"></label>
                        <label class="block sm:col-span-2"><span class="mb-1 block text-sm font-medium">المركز الذي سيديره *</span><select x-model="form.medical_center_id" required class="w-full rounded-xl border-slate-200 text-sm"><option value="">اختاري المركز</option><template x-for="center in centers" :key="center.id"><option :value="center.id" x-text="center.name"></option></template></select><span class="mt-1 block text-xs text-rose-600" x-text="fieldError('medical_center_id')"></span></label>
                    </div>
                    <div class="flex justify-end gap-3 border-t border-slate-100 px-6 py-4">
                        <button type="button" @click="modalOpen = false" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600">إلغاء</button>
                        <button type="submit" :disabled="saving" class="rounded-xl bg-cyan-600 px-4 py-2 text-sm font-bold text-white disabled:opacity-60" x-text="saving ? 'جارٍ الحفظ…' : 'إنشاء الحساب'"></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
