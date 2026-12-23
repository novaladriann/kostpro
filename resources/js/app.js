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

const BULAN_PENDEK = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

Alpine.data('kpNotifikasi', () => ({
    open: false,
    loading: false,
    loaded: false,
    lastFetchedAt: 0,
    total: 0,
    komplainBaru: { count: 0, items: [] },
    pembayaranTerlambat: { count: 0, items: [] },

    init() {
        this.muatRingkasan();
    },

    toggle() {
        this.open = !this.open;
        if (this.open && (!this.loaded || Date.now() - this.lastFetchedAt > 60000)) {
            this.muatRingkasan();
        }
    },

    async muatRingkasan() {
        const token = window.localStorage?.getItem('token');
        if (!token || this.loading) {
            this.loaded = true;
            return;
        }

        this.loading = true;
        try {
            const res = await fetchWithTimeout('/api/notifikasi/ringkasan', {
                headers: {
                    Accept: 'application/json',
                    Authorization: `Bearer ${token}`,
                },
            });

            if (!res.ok) return;
            const json = await res.json().catch(() => null);
            const data = json?.data;
            if (!data) return;

            this.total = Number(data.total_notifikasi) || 0;
            this.komplainBaru = {
                count: Number(data.komplain_baru?.count) || 0,
                items: Array.isArray(data.komplain_baru?.items) ? data.komplain_baru.items : [],
            };
            this.pembayaranTerlambat = {
                count: Number(data.pembayaran_terlambat?.count) || 0,
                items: Array.isArray(data.pembayaran_terlambat?.items) ? data.pembayaran_terlambat.items : [],
            };
            this.lastFetchedAt = Date.now();
        } catch (_) {
            // Gagal secara tenang agar tidak mengganggu halaman aktif
        } finally {
            this.loading = false;
            this.loaded = true;
        }
    },

    fmtKamar(no) {
        const s = String(no ?? '-');
        return /^\d+$/.test(s) ? s.padStart(2, '0') : s;
    },

    fmtRp(val) {
        return 'Rp ' + Math.round(Number(val) || 0).toLocaleString('id-ID');
    },

    fmtTanggal(iso) {
        if (!iso) return '-';
        const [y, m, d] = String(iso).slice(0, 10).split('-');
        return y && BULAN_PENDEK[Number(m) - 1] ? `${Number(d)} ${BULAN_PENDEK[Number(m) - 1]} ${y}` : '-';
    },

    labelPrioritas(p) {
        return { tinggi: 'Prioritas Tinggi', sedang: 'Prioritas Sedang', rendah: 'Prioritas Rendah' }[p] || 'Baru';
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
