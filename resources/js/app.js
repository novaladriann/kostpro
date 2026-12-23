import './bootstrap';
import Alpine from 'alpinejs';

window.Alpine = Alpine;

const VALID_TOAST_TYPES = new Set(['info', 'success', 'warning', 'error']);

Alpine.store('toast', {
    items: [],
    nextId: 1,

    add(message, type = 'info', duration = 4000) {
        if (!message) return null;

        const id = this.nextId++;
        const normalizedType = VALID_TOAST_TYPES.has(type) ? type : 'info';

        this.items.push({
            id,
            message: String(message),
            type: normalizedType,
        });

        if (this.items.length > 5) {
            this.items.shift();
        }

        if (duration > 0) {
            window.setTimeout(() => this.remove(id), duration);
        }

        return id;
    },

    remove(id) {
        this.items = this.items.filter((item) => item.id !== id);
    },

    clear() {
        this.items = [];
    },
});

Alpine.data('kpLogin', (roleLabel) => ({
    showPassword: false,
    submitting: false,
    defaultLabel: `Masuk Sebagai ${roleLabel}`,
    observers: [],

    init() {
        const pwInput = document.getElementById('password');
        const submitBtn = document.getElementById('btn-submit');
        const form = document.getElementById('login-form');
        const loginRoot = document.getElementById('login');

        if (pwInput) {
            this.showPassword = pwInput.type === 'text';
            const pwObserver = new MutationObserver(() => {
                this.showPassword = pwInput.type === 'text';
            });
            pwObserver.observe(pwInput, { attributes: true, attributeFilter: ['type'] });
            this.observers.push(pwObserver);
        }

        if (submitBtn) {
            this.submitting = submitBtn.disabled;
            const btnObserver = new MutationObserver(() => {
                this.submitting = submitBtn.disabled;
            });
            btnObserver.observe(submitBtn, { attributes: true, attributeFilter: ['disabled'] });
            this.observers.push(btnObserver);
        }

        // Untuk login penghuni (submit web biasa), aktifkan loading state setelah validasi terlewati.
        if (form && loginRoot && loginRoot.dataset.role === 'penghuni') {
            form.addEventListener('submit', (event) => {
                if (!event.defaultPrevented) {
                    this.submitting = true;
                }
            });
        }
    },

    destroy() {
        this.observers.forEach((obs) => obs.disconnect());
        this.observers = [];
    },
}));

window.KostProUI = {
    toast(message, type = 'info', duration = 4000) {
        return Alpine.store('toast').add(message, type, duration);
    },
    dismissToast(id) {
        Alpine.store('toast').remove(id);
    },
};

Alpine.start();
