export function adminUsers() {
    return {
        rows: [],
        search: '',
        centerFilter: '',
        centers: [],
        filterOptionsLoaded: false,
        loading: false,
        saving: false,
        modalOpen: false,
        showPagePicker: false,
        pageChoice: 1,
        error: '',
        success: '',
        validationErrors: {},
        pagination: { current_page: 1, last_page: 1, next_page_url: null, prev_page_url: null, total: 0 },
        form: {},

        emptyForm() {
            return {
                name: '', email: '', password: '', password_confirmation: '', role: 'admin', medical_center_id: '',
            };
        },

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
            const payload = await response.json().catch(() => ({}));
            if (!response.ok) {
                if ([401, 419].includes(response.status)) window.location.href = '/login';
                const error = new Error(payload.message || 'تعذر إكمال الطلب.');
                error.validationErrors = payload.errors || {};
                throw error;
            }
            return payload;
        },

        async load(url = null) {
            this.loading = true;
            this.error = '';
            try {
                if (!this.filterOptionsLoaded) {
                    const options = await this.request('/api/admin/filter-options');
                    this.centers = options.data.centers;
                    this.filterOptionsLoaded = true;
                }
                const query = new URLSearchParams();
                if (this.search.trim()) query.set('search', this.search.trim());
                if (this.centerFilter) query.set('center_id', this.centerFilter);
                url = url || `/api/admin/users${query.size ? `?${query}` : ''}`;
                const result = await this.request(url);
                this.rows = result.data;
                this.pagination = result;
            } catch (error) {
                this.error = error.message;
            } finally {
                this.loading = false;
            }
        },

        openCreate() {
            this.form = this.emptyForm();
            this.error = '';
            this.success = '';
            this.validationErrors = {};
            this.modalOpen = true;
        },

        fieldError(field) {
            return this.validationErrors[field]?.[0] || '';
        },

        async save() {
            this.saving = true;
            this.error = '';
            this.success = '';
            this.validationErrors = {};
            const payload = { ...this.form };
            try {
                await this.request('/api/admin/users', { method: 'POST', body: JSON.stringify(payload) });
                this.modalOpen = false;
                this.success = 'تم إنشاء المستخدم بنجاح.';
                await this.load();
            } catch (error) {
                this.error = error.message;
                this.validationErrors = error.validationErrors || {};
            } finally {
                this.saving = false;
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
            const query = new URLSearchParams({ page: String(page) });
            if (this.search.trim()) query.set('search', this.search.trim());
            if (this.centerFilter) query.set('center_id', this.centerFilter);
            this.load(`/api/admin/users?${query}`);
        },

        clearFilters() {
            this.search = '';
            this.centerFilter = '';
            this.load();
        },
    };
}
