@extends('layouts.admin')

@section('title', 'إدارة المراكز الطبية')

@section('content')

    <div x-data="medicalCenters" x-init="load()" x-cloak class="py-8">
        <div class="mx-auto max-w-7xl space-y-5 px-4 sm:px-6 lg:px-8">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm text-gray-500">أضيفي المراكز الطبية وحدّثي بياناتها ومعلومات التواصل.</p>
                <button type="button" @click="openCreate()" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">
                    إضافة مركز
                </button>
            </div>

            <div x-show="error" role="alert" class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" x-text="error"></div>

            <section class="rounded-lg bg-white p-4 shadow-sm sm:p-6">
                <div class="mb-5 grid gap-3 sm:grid-cols-[minmax(0,1fr)_16rem_auto]">
                    <label class="block">
                        <span class="mb-1 block text-sm font-medium text-gray-700">بحث</span>
                        <input type="search" x-model="search" @input.debounce.350ms="load()" placeholder="اسم المركز أو المدينة أو العنوان"
                            class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </label>
                    <label class="block">
                        <span class="mb-1 block text-sm font-medium text-gray-700">تصفية حسب المدينة</span>
                        <select x-model="city" @change="load()" class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">كل المدن</option>
                            <template x-for="option in cityOptions" :key="option"><option :value="option" x-text="option"></option></template>
                        </select>
                    </label>
                    <button type="button" @click="clearFilters()" class="self-end rounded-md border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">مسح الفلاتر</button>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-right text-xs tracking-wide text-gray-500">
                            <tr>
                                <th scope="col" class="px-4 py-3">المركز</th>
                                <th scope="col" class="px-4 py-3">المدينة</th>
                                <th scope="col" class="px-4 py-3">الهاتف</th>
                                <th scope="col" class="px-4 py-3">البريد الإلكتروني</th>
                                <th scope="col" class="px-4 py-3">الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            <template x-for="center in centers" :key="center.id">
                                <tr>
                                    <td class="whitespace-nowrap px-4 py-3 font-medium text-gray-900" x-text="center.name"></td>
                                    <td class="whitespace-nowrap px-4 py-3 text-gray-600" x-text="center.city"></td>
                                    <td class="whitespace-nowrap px-4 py-3 text-gray-600" x-text="center.phone || '—'"></td>
                                    <td class="whitespace-nowrap px-4 py-3 text-gray-600" x-text="center.email || '—'"></td>
                                    <td class="whitespace-nowrap px-4 py-3">
                                        <button type="button" @click="openEdit(center)" class="font-medium text-indigo-600 hover:text-indigo-800">تعديل</button>
                                        <button type="button" @click="remove(center)" class="mr-4 font-medium text-red-600 hover:text-red-800">حذف</button>
                                    </td>
                                </tr>
                            </template>
                            <tr x-show="!loading && centers.length === 0">
                                <td colspan="5" class="px-4 py-10 text-center text-gray-500">لا توجد مراكز طبية مطابقة.</td>
                            </tr>
                            <tr x-show="loading">
                                <td colspan="5" class="px-4 py-10 text-center text-gray-500">جارٍ تحميل المراكز…</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="mt-4 flex items-center justify-between border-t border-gray-100 pt-4 text-sm text-gray-600">
                    <span x-text="`الصفحة ${pagination.current_page} من ${pagination.last_page} · ${pagination.total} مركز`"></span>
                    <div class="flex gap-2">
                        <button type="button" @click="load(pagination.prev_page_url)" :disabled="!pagination.prev_page_url || loading"
                            class="rounded-md border border-gray-300 px-3 py-1.5 disabled:cursor-not-allowed disabled:opacity-50">السابق</button>
                        <div class="relative" @click.outside="showPagePicker = false">
                            <button type="button" @click="nextPage()" :disabled="!pagination.next_page_url || loading"
                            class="rounded-md border border-gray-300 px-3 py-1.5 disabled:cursor-not-allowed disabled:opacity-50">التالي</button>
                            <div x-show="showPagePicker" x-transition class="absolute bottom-full left-0 z-20 mb-2 w-64 max-w-[calc(100vw-2rem)] rounded-lg border border-gray-200 bg-white p-4 shadow-lg">
                                <label class="block text-sm font-medium text-gray-700" for="page-choice">الانتقال إلى صفحة</label>
                                <div class="mt-2 flex gap-2">
                                    <input id="page-choice" type="number" min="1" :max="pagination.last_page" x-model.number="pageChoice"
                                        @keydown.enter.prevent="goToPage()" class="w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    <button type="button" @click="goToPage()" class="rounded-md bg-indigo-600 px-3 py-2 text-sm font-semibold text-white hover:bg-indigo-500">اذهب</button>
                                </div>
                                <p class="mt-2 text-xs text-gray-500" x-text="`اختاري صفحة من 1 إلى ${pagination.last_page}.`"></p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <div x-show="modalOpen" @keydown.escape.window="modalOpen = false" class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-gray-900/50 p-4" role="dialog" aria-modal="true" aria-labelledby="center-form-title">
            <div @click.outside="modalOpen = false" class="my-8 w-full max-w-2xl rounded-lg bg-white shadow-xl">
                <form @submit.prevent="save()">
                    <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4">
                        <h3 id="center-form-title" class="text-lg font-semibold text-gray-900" x-text="editingId ? 'تعديل بيانات المركز' : 'إضافة مركز طبي'"></h3>
                        <button type="button" @click="modalOpen = false" aria-label="إغلاق" class="text-2xl leading-none text-gray-400 hover:text-gray-700">&times;</button>
                    </div>

                    <div class="grid gap-4 px-6 py-5 sm:grid-cols-2">
                        <label class="block sm:col-span-2">
                            <span class="mb-1 block text-sm font-medium text-gray-700">اسم المركز *</span>
                            <input x-model="form.name" required maxlength="255" class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <span x-show="validationErrors.name" class="mt-1 block text-sm text-red-600" x-text="validationErrors.name?.[0]"></span>
                        </label>
                        <label class="block">
                            <span class="mb-1 block text-sm font-medium text-gray-700">المدينة *</span>
                            <input x-model="form.city" required maxlength="255" class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <span x-show="validationErrors.city" class="mt-1 block text-sm text-red-600" x-text="validationErrors.city?.[0]"></span>
                        </label>
                        <label class="block">
                            <span class="mb-1 block text-sm font-medium text-gray-700">رقم الهاتف</span>
                            <input x-model="form.phone" maxlength="255" class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        </label>
                        <label class="block sm:col-span-2">
                            <span class="mb-1 block text-sm font-medium text-gray-700">العنوان *</span>
                            <input x-model="form.address" required maxlength="255" class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <span x-show="validationErrors.address" class="mt-1 block text-sm text-red-600" x-text="validationErrors.address?.[0]"></span>
                        </label>
                        <label class="block sm:col-span-2">
                            <span class="mb-1 block text-sm font-medium text-gray-700">البريد الإلكتروني</span>
                            <input type="email" x-model="form.email" maxlength="255" class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <span x-show="validationErrors.email" class="mt-1 block text-sm text-red-600" x-text="validationErrors.email?.[0]"></span>
                        </label>
                        <label class="block">
                            <span class="mb-1 block text-sm font-medium text-gray-700">خط العرض</span>
                            <input type="number" step="any" min="-90" max="90" x-model="form.latitude" class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <span x-show="validationErrors.latitude" class="mt-1 block text-sm text-red-600" x-text="validationErrors.latitude?.[0]"></span>
                        </label>
                        <label class="block">
                            <span class="mb-1 block text-sm font-medium text-gray-700">خط الطول</span>
                            <input type="number" step="any" min="-180" max="180" x-model="form.longitude" class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <span x-show="validationErrors.longitude" class="mt-1 block text-sm text-red-600" x-text="validationErrors.longitude?.[0]"></span>
                        </label>
                        <label class="block sm:col-span-2">
                            <span class="mb-1 block text-sm font-medium text-gray-700">معرّف المكان في خرائط Google</span>
                            <input x-model.trim="form.google_place_id" dir="ltr" maxlength="255" class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <span x-show="validationErrors.google_place_id" class="mt-1 block text-sm text-red-600" x-text="validationErrors.google_place_id?.[0]"></span>
                        </label>
                        <label class="block sm:col-span-2">
                            <span class="mb-1 block text-sm font-medium text-gray-700">الوصف</span>
                            <textarea x-model="form.description" rows="3" class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"></textarea>
                        </label>
                    </div>

                    <div class="flex justify-end gap-3 border-t border-gray-200 px-6 py-4">
                        <button type="button" @click="modalOpen = false" class="rounded-md border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">إلغاء</button>
                        <button type="submit" :disabled="saving" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500 disabled:opacity-60" x-text="saving ? 'جارٍ الحفظ…' : 'حفظ المركز'"></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
