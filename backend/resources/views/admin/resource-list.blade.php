@extends('layouts.admin')

@section('title', $title)

@section('content')
    <div x-data="adminTable({ endpoint: @js($endpoint), columns: @js($columns), filters: @js($filters ?? []), searchPlaceholder: @js($searchPlaceholder ?? null), editableStatus: @js($editableStatus ?? false) })" x-init="load()" x-cloak class="space-y-5">
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="mb-5 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h2 class="text-lg font-bold text-slate-950">{{ $title }}</h2>
                    <p class="mt-1 text-sm text-slate-500">البيانات تُحمّل مباشرة من واجهة API الخاصة بالإدارة.</p>
                </div>
                <p class="rounded-full bg-cyan-50 px-3 py-1.5 text-xs font-semibold text-cyan-800">{{ $title }} · API</p>
            </div>

            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                @if ($searchPlaceholder ?? false)
                    <label class="block">
                        <span class="mb-1 block text-xs font-semibold text-slate-600">بحث</span>
                        <input type="search" x-model="search" @input.debounce.350ms="load()" placeholder="{{ $searchPlaceholder }}" class="w-full rounded-xl border-slate-200 text-sm shadow-sm focus:border-cyan-500 focus:ring-cyan-500">
                    </label>
                @endif
                @foreach (($filters ?? []) as $filter)
                    <label class="block">
                        <span class="mb-1 block text-xs font-semibold text-slate-600">{{ $filter['label'] }}</span>
                        @if (($filter['type'] ?? '') === 'date')
                            <input type="date" x-model="filters['{{ $filter['name'] }}']" @change="load()" class="w-full rounded-xl border-slate-200 text-sm shadow-sm focus:border-cyan-500 focus:ring-cyan-500">
                        @else
                            <select x-model="filters['{{ $filter['name'] }}']" @change="load()" class="w-full rounded-xl border-slate-200 text-sm shadow-sm focus:border-cyan-500 focus:ring-cyan-500">
                                <option value="">الكل</option>
                                @foreach (($filter['options'] ?? []) as $option)
                                    <option value="{{ $option['value'] }}">{{ $option['label'] }}</option>
                                @endforeach
                            </select>
                        @endif
                    </label>
                @endforeach
                <div class="flex items-end"><button type="button" @click="clearFilters()" class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50">مسح البحث والفلاتر</button></div>
            </div>

            <div x-show="error" role="alert" class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" x-text="error"></div>

            <div class="mt-5 overflow-x-auto rounded-xl border border-slate-100">
                <table class="min-w-full divide-y divide-slate-100 text-right text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold text-slate-500">
                        <tr>
                            <template x-for="column in config.columns" :key="column.key">
                                <th scope="col" class="whitespace-nowrap px-4 py-3.5" x-text="column.label"></th>
                            </template>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        <template x-for="row in rows" :key="row.id">
                            <tr class="hover:bg-slate-50/80">
                                <template x-for="column in config.columns" :key="column.key">
                                    <td class="max-w-xs whitespace-nowrap px-4 py-3.5 text-slate-700">
                                        <select x-show="config.editableStatus && column.key === 'status'" :value="row.status" @change="updateStatus(row, $event.target.value)" class="rounded-lg border-slate-200 py-1.5 text-xs focus:border-cyan-500 focus:ring-cyan-500">
                                            <template x-for="option in statusOptions" :key="option.value">
                                                <option :value="option.value" x-text="option.label"></option>
                                            </template>
                                        </select>
                                        <span x-show="!(config.editableStatus && column.key === 'status')" class="block max-w-xs truncate" x-text="display(row, column)"></span>
                                    </td>
                                </template>
                            </tr>
                        </template>
                        <tr x-show="!loading && rows.length === 0">
                            <td :colspan="config.columns.length" class="px-4 py-12 text-center text-slate-500">لا توجد نتائج مطابقة. جرّبي تغيير البحث أو الفلاتر.</td>
                        </tr>
                        <tr x-show="loading">
                            <td :colspan="config.columns.length" class="px-4 py-12 text-center text-slate-500">جارٍ تحميل البيانات…</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="mt-4 flex flex-wrap items-center justify-between gap-3 text-sm text-slate-600">
                <span x-text="`الصفحة ${pagination.current_page} من ${pagination.last_page} · ${pagination.total} سجل`"></span>
                <div class="flex gap-2">
                    <button type="button" @click="load(pagination.prev_page_url)" :disabled="!pagination.prev_page_url || loading" class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold disabled:opacity-50">السابق</button>
                    <div class="relative" @click.outside="showPagePicker = false">
                        <button type="button" @click="nextPage()" :disabled="!pagination.next_page_url || loading" class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold disabled:opacity-50">التالي</button>
                        <div x-show="showPagePicker" x-transition class="absolute bottom-full left-0 z-20 mb-2 w-64 max-w-[calc(100vw-2rem)] rounded-xl border border-slate-200 bg-white p-4 shadow-xl">
                            <label for="admin-page-choice" class="text-xs font-semibold text-slate-700">الانتقال إلى صفحة</label>
                            <div class="mt-2 flex gap-2">
                                <input id="admin-page-choice" type="number" min="1" :max="pagination.last_page" x-model.number="pageChoice" @keydown.enter.prevent="goToPage()" class="w-full rounded-lg border-slate-200 text-sm">
                                <button type="button" @click="goToPage()" class="rounded-lg bg-slate-950 px-3 text-xs font-bold text-white">اذهب</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection
