export function medicalCenters() {
    return {
        centers: [],
        search: '',
        city: '',
        cityOptions: [],
        filterOptionsLoaded: false,
        loading: false,
        saving: false,
        error: '',
        validationErrors: {},
        modalOpen: false,
        showPagePicker: false,
        pageChoice: 1,
        editingId: null,
        pagination: {
            current_page: 1,
            last_page: 1,
            next_page_url: null,
            prev_page_url: null,
            total: 0,
        },
        form: {
            name: '',
            city: '',
            address: '',
            phone: '',
            email: '',
            latitude: '',
            longitude: '',
            description: '',
            google_place_id: '',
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

            if (response.status === 204) return null;

            const payload = await response.json().catch(() => ({}));

            if (!response.ok) {
                if ([401, 419].includes(response.status)) {
                    window.location.href = '/login';
                }

                const requestError = new Error(payload.message || 'تعذر إكمال الطلب.');
                requestError.validationErrors = payload.errors || {};
                throw requestError;
            }

            return payload;
        },

        async load(url = null) {
            this.loading = true;
            this.error = '';

            try {
                if (!this.filterOptionsLoaded) {
                    const options = await this.request('/api/admin/filter-options');
                    this.cityOptions = options.data.cities;
                    this.filterOptionsLoaded = true;
                }
                if (!url) {
                    const query = new URLSearchParams();
                    if (this.search.trim()) query.set('search', this.search.trim());
                    if (this.city.trim()) query.set('city', this.city.trim());
                    url = `/api/admin/medical-centers${query.size ? `?${query}` : ''}`;
                }

                const page = await this.request(url);
                this.centers = page.data;
                this.pagination = page;
            } catch (error) {
                this.error = error.message;
            } finally {
                this.loading = false;
            }
        },

        nextPage() {
            if (this.pagination.last_page > 20) {
                this.pageChoice = Math.min(this.pagination.current_page + 1, this.pagination.last_page);
                this.showPagePicker = true;
                return;
            }

            if (this.pagination.next_page_url) this.load(this.pagination.next_page_url);
        },

        async goToPage() {
            const page = Number(this.pageChoice);

            if (!Number.isInteger(page) || page < 1 || page > this.pagination.last_page) {
                this.error = `اختاري رقم صفحة من 1 إلى ${this.pagination.last_page}.`;
                return;
            }

            const query = new URLSearchParams();
            if (this.search.trim()) query.set('search', this.search.trim());
            if (this.city.trim()) query.set('city', this.city.trim());
            query.set('page', String(page));

            this.showPagePicker = false;
            await this.load(`/api/admin/medical-centers?${query}`);
        },

        clearFilters() {
            this.search = '';
            this.city = '';
            this.load();
        },

        openCreate() {
            this.editingId = null;
            this.form = this.emptyForm();
            this.validationErrors = {};
            this.error = '';
            this.modalOpen = true;
        },

        openEdit(center) {
            this.editingId = center.id;
            this.form = {
                name: center.name ?? '',
                city: center.city ?? '',
                address: center.address ?? '',
                phone: center.phone ?? '',
                email: center.email ?? '',
                latitude: center.latitude ?? '',
                longitude: center.longitude ?? '',
                description: center.description ?? '',
                google_place_id: center.google_place_id ?? '',
            };
            this.validationErrors = {};
            this.error = '';
            this.modalOpen = true;
        },

        emptyForm() {
            return {
                name: '', city: '', address: '', phone: '', email: '',
                latitude: '', longitude: '', description: '', google_place_id: '',
            };
        },

        async save() {
            this.saving = true;
            this.error = '';
            this.validationErrors = {};

            const payload = { ...this.form };
            for (const key of ['phone', 'email', 'latitude', 'longitude', 'description', 'google_place_id']) {
                if (payload[key] === '') payload[key] = null;
            }

            try {
                const editing = this.editingId !== null;
                await this.request(
                    editing ? `/api/admin/medical-centers/${this.editingId}` : '/api/admin/medical-centers',
                    {
                        method: editing ? 'PUT' : 'POST',
                        body: JSON.stringify(payload),
                    },
                );
                this.modalOpen = false;
                await this.load();
            } catch (error) {
                this.error = error.message;
                this.validationErrors = error.validationErrors || {};
            } finally {
                this.saving = false;
            }
        },

        async remove(center) {
            if (!window.confirm(document.documentElement.lang === 'en' ? `Delete ${center.name}?` : `هل تريد حذف ${center.name}؟`)) return;

            this.error = '';
            try {
                await this.request(`/api/admin/medical-centers/${center.id}`, { method: 'DELETE' });
                await this.load();
            } catch (error) {
                this.error = error.message;
            }
        },
    };
}
