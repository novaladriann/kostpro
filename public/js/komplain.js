// Halaman Komplain & Kerusakan — Alpine.js component
// Memakai token Bearer dari localStorage seperti halaman Denah, Pembayaran, dan Penghuni.
(function () {
    "use strict";

    const KATEGORI_LABELS = {
        fasilitas: "Fasilitas",
        listrik: "Listrik",
        air: "Air",
        kebersihan: "Kebersihan",
        keamanan: "Keamanan",
        lainnya: "Lainnya",
    };

    const PRIORITAS_LABELS = {
        rendah: "Rendah",
        sedang: "Sedang",
        tinggi: "Tinggi",
    };

    const STATUS_LABELS = {
        baru: "Baru",
        diproses: "Diproses",
        selesai: "Selesai",
        ditolak: "Ditolak",
    };

    function notify(message, type = "info") {
        window.KostProUI?.toast(message, type);
    }

    function registerComponent() {
        window.Alpine.data("komplainPage", () => ({
            items: [],
            rooms: [],
            summary: {
                total: 0,
                baru: 0,
                diproses: 0,
                selesai: 0,
                ditolak: 0,
            },
            pagination: {
                total: 0,
                per_page: 10,
                current_page: 1,
                last_page: 1,
                from: null,
                to: null,
            },
            loading: true,
            slowLoading: false,
            error: "",
            filters: {
                search: "",
                status: "",
                prioritas: "",
                kategori: "",
                page: 1,
            },
            createModal: {
                open: false,
                saving: false,
                errors: {},
                form: {
                    id_kamar: "",
                    kategori: "fasilitas",
                    prioritas: "sedang",
                    judul: "",
                    deskripsi: "",
                },
            },
            detailModal: {
                open: false,
                saving: false,
                item: null,
                status: "baru",
                catatan_penanganan: "",
                errors: {},
            },
            deleteModal: {
                open: false,
                deleting: false,
                item: null,
            },
            lastOpener: null,

            get hasActiveFilters() {
                return Boolean(
                    this.filters.search.trim() ||
                        this.filters.status ||
                        this.filters.prioritas ||
                        this.filters.kategori
                );
            },

            get anyModalOpen() {
                return (
                    this.createModal.open ||
                    this.detailModal.open ||
                    this.deleteModal.open
                );
            },

            async init() {
                this.$watch("anyModalOpen", (open) => {
                    document.body.classList.toggle("modal-open", open);
                });

                await Promise.all([this.loadKomplain(), this.loadRooms()]);
            },

            async apiFetch(url, options = {}) {
                const token = localStorage.getItem("token") || "";
                const headers = {
                    Accept: "application/json",
                    ...(options.body ? { "Content-Type": "application/json" } : {}),
                    ...(token ? { Authorization: `Bearer ${token}` } : {}),
                    ...(options.headers || {}),
                };

                const fetcher = window.KostProUI?.fetchWithTimeout
                    ? (u, o) => window.KostProUI.fetchWithTimeout(u, o, 12000)
                    : fetch;

                const response = await fetcher(url, { ...options, headers });

                if (response.status === 401) {
                    localStorage.removeItem("token");
                    window.location.href = "/login";
                    return { ok: false, status: 401, data: {} };
                }

                const data = await response.json().catch(() => ({}));
                return { ok: response.ok, status: response.status, data };
            },

            async loadRooms() {
                try {
                    const res = await this.apiFetch("/api/kamar");
                    if (res.ok && Array.isArray(res.data?.data)) {
                        this.rooms = res.data.data;
                    }
                } catch {
                    // Biarkan daftar kamar kosong; pengguna akan melihat pesan saat membuka form.
                }
            },

            async loadKomplain() {
                this.loading = true;
                this.slowLoading = false;
                this.error = "";

                const slowTimer = window.KostProUI?.createSlowTimer
                    ? window.KostProUI.createSlowTimer(() => {
                        if (this.loading) this.slowLoading = true;
                    }, 4000)
                    : { cancel() {} };

                const params = new URLSearchParams();
                if (this.filters.search.trim()) params.set("search", this.filters.search.trim());
                if (this.filters.status) params.set("status", this.filters.status);
                if (this.filters.prioritas) params.set("prioritas", this.filters.prioritas);
                if (this.filters.kategori) params.set("kategori", this.filters.kategori);
                params.set("page", String(this.filters.page));
                params.set("per_page", "10");

                try {
                    const res = await this.apiFetch(`/api/komplain?${params.toString()}`);
                    if (!res.ok) {
                        if (res.status === 401) return;
                        throw new Error(res.data?.message || "Gagal memuat data komplain.");
                    }

                    this.items = Array.isArray(res.data?.data) ? res.data.data : [];
                    if (res.data?.summary) {
                        this.summary = {
                            total: Number(res.data.summary.total ?? 0),
                            baru: Number(res.data.summary.baru ?? 0),
                            diproses: Number(res.data.summary.diproses ?? 0),
                            selesai: Number(res.data.summary.selesai ?? 0),
                            ditolak: Number(res.data.summary.ditolak ?? 0),
                        };
                    }
                    if (res.data?.pagination) {
                        this.pagination = res.data.pagination;
                    }
                } catch (err) {
                    this.error = err?.isTimeout || err?.name === "AbortError"
                        ? "Server terlalu lama merespons. Periksa koneksi Anda lalu klik Coba Lagi."
                        : (err?.message || "Terjadi kesalahan saat memuat daftar komplain.");
                } finally {
                    slowTimer.cancel();
                    this.slowLoading = false;
                    this.loading = false;
                }
            },

            toggleStatusKpi(status) {
                if (!status) {
                    this.filters.status = "";
                } else {
                    this.filters.status = this.filters.status === status ? "" : status;
                }
                this.filters.page = 1;
                this.loadKomplain();
            },

            applyFilters() {
                this.filters.page = 1;
                this.loadKomplain();
            },

            resetFilters() {
                this.filters = {
                    search: "",
                    status: "",
                    prioritas: "",
                    kategori: "",
                    page: 1,
                };
                this.loadKomplain();
            },

            changePage(page) {
                const target = Number(page);
                if (target < 1 || target > this.pagination.last_page || target === this.pagination.current_page) {
                    return;
                }
                this.filters.page = target;
                this.loadKomplain();
            },

            openCreateModal(event) {
                this.lastOpener = event?.currentTarget || document.activeElement;
                this.createModal.errors = {};
                this.createModal.form = {
                    id_kamar: "",
                    kategori: "fasilitas",
                    prioritas: "sedang",
                    judul: "",
                    deskripsi: "",
                };
                this.createModal.open = true;

                this.$nextTick(() => {
                    this.$refs.createKamar?.focus();
                });
            },

            async submitCreate() {
                if (this.createModal.saving) return;
                this.createModal.saving = true;
                this.createModal.errors = {};

                try {
                    const payload = {
                        id_kamar: this.createModal.form.id_kamar
                            ? Number(this.createModal.form.id_kamar)
                            : "",
                        kategori: this.createModal.form.kategori,
                        prioritas: this.createModal.form.prioritas,
                        judul: this.createModal.form.judul.trim(),
                        deskripsi: this.createModal.form.deskripsi.trim(),
                    };

                    const res = await this.apiFetch("/api/komplain", {
                        method: "POST",
                        body: JSON.stringify(payload),
                    });

                    if (!res.ok) {
                        if (res.status === 401) return;
                        this.createModal.errors = res.data?.error?.details || {};
                        notify(res.data?.message || "Gagal menyimpan komplain.", "error");
                        return;
                    }

                    this.createModal.open = false;
                    notify(res.data?.message || "Komplain berhasil dicatat.", "success");
                    this.filters.page = 1;
                    await this.loadKomplain();
                    this.restoreFocus();
                } catch {
                    notify("Koneksi gagal. Tidak dapat menyimpan komplain.", "error");
                } finally {
                    this.createModal.saving = false;
                }
            },

            openDetailModal(item, event) {
                this.lastOpener = event?.currentTarget || document.activeElement;
                this.detailModal.item = item;
                this.detailModal.status = item.status || "baru";
                this.detailModal.catatan_penanganan = item.catatan_penanganan || "";
                this.detailModal.errors = {};
                this.detailModal.open = true;

                this.$nextTick(() => {
                    this.$refs.detailStatus?.focus();
                });
            },

            async submitStatus() {
                if (this.detailModal.saving || !this.detailModal.item) return;
                this.detailModal.saving = true;
                this.detailModal.errors = {};

                try {
                    const id = this.detailModal.item.id_komplain;
                    const res = await this.apiFetch(`/api/komplain/${id}/status`, {
                        method: "PATCH",
                        body: JSON.stringify({
                            status: this.detailModal.status,
                            catatan_penanganan: this.detailModal.catatan_penanganan.trim() || null,
                        }),
                    });

                    if (!res.ok) {
                        if (res.status === 401) return;
                        this.detailModal.errors = res.data?.error?.details || {};
                        notify(res.data?.message || "Gagal memperbarui status komplain.", "error");
                        return;
                    }

                    this.detailModal.open = false;
                    notify(res.data?.message || "Status komplain berhasil diperbarui.", "success");
                    await this.loadKomplain();
                    this.restoreFocus();
                } catch {
                    notify("Koneksi gagal. Status komplain belum diperbarui.", "error");
                } finally {
                    this.detailModal.saving = false;
                }
            },

            confirmDelete(item, event) {
                this.lastOpener = event?.currentTarget || document.activeElement;
                this.deleteModal.item = item;
                this.deleteModal.open = true;

                this.$nextTick(() => {
                    this.$refs.deleteCancel?.focus();
                });
            },

            async executeDelete() {
                if (this.deleteModal.deleting || !this.deleteModal.item) return;
                this.deleteModal.deleting = true;

                try {
                    const id = this.deleteModal.item.id_komplain;
                    const res = await this.apiFetch(`/api/komplain/${id}`, {
                        method: "DELETE",
                    });

                    if (!res.ok) {
                        if (res.status === 401) return;
                        notify(res.data?.message || "Gagal menghapus komplain.", "error");
                        return;
                    }

                    this.deleteModal.open = false;
                    this.deleteModal.item = null;
                    notify(res.data?.message || "Data komplain berhasil dihapus.", "success");

                    if (this.items.length === 1 && this.filters.page > 1) {
                        this.filters.page -= 1;
                    }
                    await this.loadKomplain();
                    this.restoreFocus();
                } catch {
                    notify("Koneksi gagal. Data komplain belum dihapus.", "error");
                } finally {
                    this.deleteModal.deleting = false;
                }
            },

            closeModals() {
                if (!this.anyModalOpen) return;
                if (this.createModal.saving || this.detailModal.saving || this.deleteModal.deleting) {
                    return;
                }
                this.createModal.open = false;
                this.detailModal.open = false;
                this.deleteModal.open = false;
                this.restoreFocus();
            },

            restoreFocus() {
                const opener = this.lastOpener;
                this.lastOpener = null;
                this.$nextTick(() => {
                    if (opener && document.body.contains(opener)) {
                        opener.focus();
                    }
                });
            },

            firstError(errors, field) {
                const val = errors?.[field];
                return Array.isArray(val) ? val[0] : val || "";
            },

            kategoriLabel(kategori) {
                return KATEGORI_LABELS[kategori] || kategori || "-";
            },

            prioritasLabel(prioritas) {
                return PRIORITAS_LABELS[prioritas] || prioritas || "-";
            },

            statusLabel(status) {
                return STATUS_LABELS[status] || status || "-";
            },

            statusBadgeClass(status) {
                return {
                    baru: "kp-badge--terisi",
                    diproses: "kp-badge--belum-lunas",
                    selesai: "kp-badge--lunas",
                    ditolak: "kp-badge--terlambat",
                }[status] || "kp-badge--neutral";
            },

            prioritasBadgeClass(prioritas) {
                return {
                    tinggi: "kp-badge--terlambat",
                    sedang: "kp-badge--belum-lunas",
                    rendah: "kp-badge--kosong",
                }[prioritas] || "kp-badge--neutral";
            },

            formatNoKamar(no) {
                const value = String(no ?? "-");
                return /^\d+$/.test(value) ? value.padStart(2, "0") : value;
            },

            roomOptionLabel(room) {
                const no = this.formatNoKamar(room.no_kamar);
                const penghuni = Array.isArray(room.penghunian_aktif) && room.penghunian_aktif.length
                    ? room.penghunian_aktif
                        .map((p) => p.penghuni?.nama_penghuni)
                        .filter(Boolean)
                        .join(", ")
                    : "Kosong";
                return `Kamar ${no} — ${penghuni}`;
            },

            formatDate(value) {
                if (!value) return "-";
                const date = new Date(value);
                if (Number.isNaN(date.getTime())) return String(value).slice(0, 10);
                return date.toLocaleDateString("id-ID", {
                    day: "2-digit",
                    month: "short",
                    year: "numeric",
                });
            },

            formatDateTime(value) {
                if (!value) return "-";
                const date = new Date(value);
                if (Number.isNaN(date.getTime())) return String(value);
                return date.toLocaleString("id-ID", {
                    day: "2-digit",
                    month: "short",
                    year: "numeric",
                    hour: "2-digit",
                    minute: "2-digit",
                });
            },
        }));
    }

    if (window.Alpine) {
        registerComponent();
    } else {
        document.addEventListener("alpine:init", registerComponent);
    }
})();
