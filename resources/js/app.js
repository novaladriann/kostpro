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

Alpine.data('kpLogin', (roleLabel = '') => ({
    showPassword: false,
    submitting: false,
    defaultLabel: roleLabel ? `Masuk Sebagai ${roleLabel}` : 'Masuk ke KOSTPRO',
    observers: [],

    init() {
        const pwInput = document.getElementById('password');
        const submitBtn = document.getElementById('btn-submit');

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
    },

    destroy() {
        this.observers.forEach((obs) => obs.disconnect());
        this.observers = [];
    },
}));

/**
 * Fetch wrapper dengan AbortController timeout (default 20 detik, aman untuk cold-start TiDB Cloud).
 * Jika request melewati batas waktu, melempar Error dengan `isTimeout = true`.
 */
async function fetchWithTimeout(url, options = {}, timeoutMs = 20000) {
    const controller = new AbortController();
    const externalSignal = options.signal;
    let timedOut = false;

    const onExternalAbort = () => controller.abort();
    if (externalSignal) {
        if (externalSignal.aborted) {
            controller.abort();
        } else {
            externalSignal.addEventListener('abort', onExternalAbort, { once: true });
        }
    }

    const timer = window.setTimeout(() => {
        timedOut = true;
        controller.abort();
    }, timeoutMs);

    try {
        return await window.fetch(url, {
            ...options,
            signal: controller.signal,
        });
    } catch (error) {
        if (timedOut) {
            const timeoutErr = new Error('Permintaan melewati batas waktu.');
            timeoutErr.name = 'AbortError';
            timeoutErr.isTimeout = true;
            throw timeoutErr;
        }
        throw error;
    } finally {
        window.clearTimeout(timer);
        if (externalSignal) {
            externalSignal.removeEventListener('abort', onExternalAbort);
        }
    }
}

window.KostProUI = {
    toast(message, type = 'info', duration = 4000) {
        return Alpine.store('toast').add(message, type, duration);
    },
    dismissToast(id) {
        Alpine.store('toast').remove(id);
    },
    fetchWithTimeout,
    createSlowTimer(onSlow, delayMs = 4000) {
        const timer = window.setTimeout(() => {
            if (typeof onSlow === 'function') onSlow();
        }, delayMs);
        return {
            cancel() {
                window.clearTimeout(timer);
            },
        };
    },
};

Alpine.start();
