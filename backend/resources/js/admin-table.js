const labels = {
    pending: 'بانتظار التأكيد', confirmed: 'مؤكد', rejected: 'مرفوض', cancelled: 'ملغي', completed: 'مكتمل',
    successful: 'ناجح', failed: 'فاشل', refunded: 'مسترد', available: 'متاحة', booked: 'محجوزة', blocked: 'محجوبة',
    patient: 'مريض', admin: 'مدير', super_admin: 'مدير النظام', male: 'ذكر', female: 'أنثى',
    cash: 'نقدًا', card: 'بطاقة', online: 'إلكتروني',
};

export function adminTable(config) {
    return {
        config,
        rows: [],
        search: '',
        filters: Object.fromEntries((config.filters || []).map((filter) => [filter.name, ''])),
        statusOptions: (config.filters || []).find((filter) => filter.name === 'status')?.options || [],
        optionsLoaded: false,
        loading: false,
        error: '',
        showPagePicker: false,
        pageChoice: 1,
        pagination: { current_page: 1, last_page: 1, next_page_url: null, prev_page_url: null, total: 0 },

        async request(url, options = {}) {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
            const response = await fetch(url, {
                credentials: 'same-origin',
                ...options,
                headers: {
                    Accept: 'application/json',
                    ...(options.body ? { 'Content-Type': 'application/json' } : {}),
                    ...(csrfToken ? { 'X-CSRF-TOKEN': csrfToken } : {}),
                    ...options.headers,
                },
            });
            if (response.status === 204) return null;
            const payload = await response.json().catch(() => ({}));
            if (!response.ok) {
                if ([401, 419].includes(response.status)) window.location.href = '/login';
                throw new Error(payload.message || 'تعذر إكمال الطلب.');
            }
            return payload;
        },

        buildUrl(page = null) {
            const query = new URLSearchParams();
            if (this.config.searchPlaceholder && this.search.trim()) query.set('search', this.search.trim());
            for (const [key, value] of Object.entries(this.filters)) {
                if (value) query.set(key, value);
            }
            if (page) query.set('page', String(page));
            return `${this.config.endpoint}${query.size ? `?${query}` : ''}`;
        },

        async load(url = null) {
            this.loading = true;
            this.error = '';
            try {
                if (!this.optionsLoaded && (this.config.filters || []).some((filter) => filter.source)) {
                    const options = await this.request('/api/admin/filter-options');
                    for (const filter of this.config.filters) {
                        if (!filter.source) continue;
                        this.filters[filter.name] = this.filters[filter.name] || '';
                        filter.options = (options.data[filter.source] || []).map((option) => {
                            if (typeof option === 'object') return { value: option[filter.valueKey || 'id'], label: option[filter.labelKey || 'name'] };
                            return { value: option, label: option };
                        });
                    }
                    this.optionsLoaded = true;
                }
                const result = await this.request(url || this.buildUrl());
                this.rows = result.data;
                this.pagination = result;
            } catch (error) {
                this.error = error.message;
            } finally {
                this.loading = false;
            }
        },

        value(row, path) {
            return path.split('.').reduce((value, key) => value == null ? null : value[key], row);
        },

        display(row, column) {
            const value = this.value(row, column.key);
            if (value == null || value === '') return '—';
            if (column.format === 'status' || column.format === 'sex' || column.format === 'role') return labels[value] || value;
            if (column.format === 'date') return new Date(value).toLocaleString(this.portalLocale || document.documentElement.lang + '-JO');
            if (column.format === 'money') {
                return new Intl.NumberFormat(this.portalLocale || document.documentElement.lang + '-JO', { style: 'currency', currency: row.currency || 'JOD' }).format(Number(value));
            }
            return value;
        },

        async updateStatus(row, status) {
            this.error = '';
            try {
                await this.request(`${this.config.endpoint}/${row.id}`, {
                    method: 'PATCH',
                    body: JSON.stringify({ status }),
                });
                row.status = status;
            } catch (error) {
                await this.load();
                this.error = error.message;
            }
        },

        nextPage() {
            if (this.pagination.last_page > 20) {
                this.pageChoice = Math.min(this.pagination.current_page + 1, this.pagination.last_page);
                this.showPagePicker = true;
            } else if (this.pagination.next_page_url) {
                this.load(this.pagination.next_page_url);
            }
        },

        goToPage() {
            const page = Number(this.pageChoice);
            if (!Number.isInteger(page) || page < 1 || page > this.pagination.last_page) {
                this.error = `اختاري صفحة من 1 إلى ${this.pagination.last_page}.`;
                return;
            }
            this.showPagePicker = false;
            this.load(this.buildUrl(page));
        },

        clearFilters() {
            this.search = '';
            for (const key of Object.keys(this.filters)) this.filters[key] = '';
            this.load();
        },
    };
}
