import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';

window.Alpine = Alpine;
window.Chart = Chart;

Chart.defaults.font.family = "'Inter Variable', system-ui, sans-serif";
Chart.defaults.color = '#475569';

// Dialog konfirmasi global
Alpine.data('confirmDialog', () => ({
    open: false,
    title: '',
    message: '',
    button: 'Ya, lanjutkan',
    danger: true,
    form: null,
    show(detail) {
        this.form = detail.form;
        this.title = detail.title || 'Konfirmasi';
        this.message = detail.message;
        this.button = detail.button || 'Ya, lanjutkan';
        this.danger = detail.danger !== false;
        this.open = true;
    },
    cancel() {
        this.open = false;
        this.form = null;
    },
    accept() {
        const form = this.form;
        this.open = false;
        if (form) {
            form.dataset.confirmed = '1';
            form.requestSubmit();
        }
    },
}));

// Indikator loading global
Alpine.data('loadingOverlay', () => ({
    on: false,
    init() {
        window.addEventListener('app-loading', (e) => (this.on = !!e.detail));
        window.addEventListener('pageshow', () => (this.on = false));
    },
}));

document.addEventListener('submit', (e) => {
    const form = e.target;
    if (!(form instanceof HTMLFormElement)) return;

    if (form.dataset.confirm && form.dataset.confirmed !== '1') {
        e.preventDefault();
        window.dispatchEvent(new CustomEvent('confirm-open', {
            detail: {
                form,
                message: form.dataset.confirm,
                title: form.dataset.confirmTitle,
                button: form.dataset.confirmButton,
                danger: form.dataset.confirmDanger !== 'false',
            },
        }));
        return;
    }

    if (e.defaultPrevented) return;
    delete form.dataset.confirmed;
    if (form.dataset.noLoading === undefined) {
        window.dispatchEvent(new CustomEvent('app-loading', { detail: true }));
        setTimeout(() => form.querySelectorAll('button[type=submit]').forEach((b) => (b.disabled = true)), 0);
    }
});

Alpine.start();