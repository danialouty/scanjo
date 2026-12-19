export function adminOverview() {
    return {
        loading: false,
        error: '',
        statistics: { centers: 0, patients: 0, devices: 0, payments: 0, todayAppointments: 0, pendingAppointments: 0 },
        recentAppointments: [],
        recentPayments: [],
        paymentsByDay: [],
        deviceStatuses: { available: 0, maintenance: 0, unavailable: 0 },

        async load() {
            this.loading = true;
            this.error = '';
            try {
                const response = await fetch('/api/admin/dashboard', {
                    credentials: 'same-origin',
                    headers: { Accept: 'application/json' },
                });
                const payload = await response.json().catch(() => ({}));
                if (!response.ok) {
                    if ([401, 419].includes(response.status)) window.location.href = '/login';
                    throw new Error(payload.message || 'تعذر تحميل ملخص لوحة التحكم.');
                }
                this.statistics = payload.data.statistics;
                this.recentAppointments = payload.data.recent_appointments;
                this.recentPayments = payload.data.recent_payments;
                this.paymentsByDay = payload.data.payments_by_day;
                this.deviceStatuses = payload.data.device_statuses;
            } catch (error) {
                this.error = error.message;
            } finally {
                this.loading = false;
            }
        },

        statusLabel(status) {
            return ({ pending: 'بانتظار التأكيد', confirmed: 'مؤكد', rejected: 'مرفوض', cancelled: 'ملغي', completed: 'مكتمل' })[status] || status;
        },

        statusClass(status) {
            return ({
                pending: 'bg-amber-50 text-amber-700 ring-amber-600/20',
                confirmed: 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
                rejected: 'bg-rose-50 text-rose-700 ring-rose-600/20',
                cancelled: 'bg-slate-100 text-slate-600 ring-slate-500/20',
                completed: 'bg-sky-50 text-sky-700 ring-sky-600/20',
            })[status] || 'bg-slate-100 text-slate-600 ring-slate-500/20';
        },

        formatDate(value) {
            return value ? new Date(value).toLocaleString(this.portalLocale || document.documentElement.lang + '-JO') : 'غير محدد';
        },

        barHeight(amount) {
            const max = Math.max(...this.paymentsByDay.map((item) => item.amount), 1);
            return `${Math.max(8, Math.round((amount / max) * 100))}%`;
        },

        devicePercent(status) {
            const total = Object.values(this.deviceStatuses).reduce((sum, value) => sum + value, 0);
            return total ? Math.round((this.deviceStatuses[status] / total) * 100) : 0;
        },
    };
}
