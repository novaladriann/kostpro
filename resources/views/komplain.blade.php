@extends('layouts.dashboard')

@section('title', 'Komplain & Kerusakan')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/komplain.css') }}?v={{ filemtime(public_path('css/komplain.css')) }}">
@endpush

@section('content')
    <!-- Ikon tambahan khusus halaman Komplain -->
    <svg width="0" height="0" style="position:absolute" aria-hidden="true">
        <symbol id="i-search" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></symbol>
        <symbol id="i-clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></symbol>
        <symbol id="i-alert" viewBox="0 0 24 24"><path d="M12 3 2 20h20L12 3z"/><path d="M12 10v4M12 17h.01"/></symbol>
        <symbol id="i-eye" viewBox="0 0 24 24"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></symbol>
    </svg>

    <div class="km" x-data="komplainPage()" @keydown.escape.window="closeModals()">

        <!-- Judul halaman & tombol tambah -->
        <section class="page-head page-head--plain">
            <span class="tile"><svg class="i" aria-hidden="true"><use href="#i-tools"/></svg></span>
            <div class="page-head-text">
                <h1>Komplain &amp; Kerusakan</h1>
                <p>Kelola laporan fasilitas dari penghuni dan pantau progres penanganannya.</p>
            </div>
            <div class="page-head-actions">
                <button type="button" class="km-btn-primary" @click="openCreateModal($event)">
                    <svg class="i" aria-hidden="true"><use href="#i-plus"/></svg>
                    <span>Catat Komplain</span>
                </button>
            </div>
        </section>

        <!-- Bar Ringkasan KPI Interaktif -->
        <section class="km-kpis" aria-label="Ringkasan status komplain">
            <button
                type="button"
                class="km-kpi"
                :class="{ 'is-active': filters.status === '' }"
                :aria-pressed="(filters.status === '').toString()"
                @click="toggleStatusKpi('')"
            >
                <span>
                    <span class="km-kpi-label">Total Laporan</span>
                    <span class="km-kpi-value" x-text="summary.total">0</span>
                    <span class="km-kpi-hint">Semua status</span>
                </span>
                <span class="km-kpi-ico" aria-hidden="true"><svg class="i"><use href="#i-clip"/></svg></span>
            </button>

            <button
                type="button"
                class="km-kpi km-kpi--baru"
                :class="{ 'is-active': filters.status === 'baru' }"
                :aria-pressed="(filters.status === 'baru').toString()"
                @click="toggleStatusKpi('baru')"
            >
                <span>
                    <span class="km-kpi-label">Baru</span>
                    <span class="km-kpi-value" x-text="summary.baru">0</span>
                    <span class="km-kpi-hint">Menunggu ditinjau</span>
                </span>
                <span class="km-kpi-ico" aria-hidden="true"><svg class="i"><use href="#i-alert"/></svg></span>
            </button>

            <button
                type="button"
                class="km-kpi km-kpi--diproses"
                :class="{ 'is-active': filters.status === 'diproses' }"
                :aria-pressed="(filters.status === 'diproses').toString()"
                @click="toggleStatusKpi('diproses')"
            >
                <span>
                    <span class="km-kpi-label">Diproses</span>
                    <span class="km-kpi-value" x-text="summary.diproses">0</span>
                    <span class="km-kpi-hint">Sedang ditangani</span>
                </span>
                <span class="km-kpi-ico" aria-hidden="true"><svg class="i"><use href="#i-clock"/></svg></span>
            </button>

            <button
                type="button"
                class="km-kpi km-kpi--selesai"
                :class="{ 'is-active': filters.status === 'selesai' }"
                :aria-pressed="(filters.status === 'selesai').toString()"
                @click="toggleStatusKpi('selesai')"
            >
                <span>
                    <span class="km-kpi-label">Selesai</span>
                    <span class="km-kpi-value" x-text="summary.selesai">0</span>
                    <span class="km-kpi-hint">Sudah terselesaikan</span>
                </span>
                <span class="km-kpi-ico" aria-hidden="true"><svg class="i"><use href="#i-check"/></svg></span>
            </button>
        </section>

        <!-- Toolbar Pencarian & Filter -->
        <section class="card km-toolbar" aria-label="Filter komplain">
            <div class="km-search">
                <svg class="i" aria-hidden="true"><use href="#i-search"/></svg>
                <label for="km-search-input" style="position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0,0,0,0)">Cari komplain</label>
                <input
                    id="km-search-input"
                    type="search"
                    class="km-input"
                    placeholder="Cari judul, deskripsi, atau nomor kamar..."
                    x-model="filters.search"
                    @input.debounce.300ms="applyFilters()"
                >
            </div>

            <select class="km-select" aria-label="Filter status" x-model="filters.status" @change="applyFilters()">
                <option value="">Semua Status</option>
                <option value="baru">Baru</option>
                <option value="diproses">Diproses</option>
                <option value="selesai">Selesai</option>
                <option value="ditolak">Ditolak</option>
            </select>

            <select class="km-select" aria-label="Filter prioritas" x-model="filters.prioritas" @change="applyFilters()">
                <option value="">Semua Prioritas</option>
                <option value="tinggi">Tinggi</option>
                <option value="sedang">Sedang</option>
                <option value="rendah">Rendah</option>
            </select>

            <select class="km-select" aria-label="Filter kategori" x-model="filters.kategori" @change="applyFilters()">
                <option value="">Semua Kategori</option>
                <option value="fasilitas">Fasilitas</option>
                <option value="listrik">Listrik</option>
                <option value="air">Air</option>
                <option value="kebersihan">Kebersihan</option>
                <option value="keamanan">Keamanan</option>
                <option value="lainnya">Lainnya</option>
            </select>

            <button
                type="button"
                class="km-btn-secondary"
                x-show="hasActiveFilters"
                x-cloak
                @click="resetFilters()"
            >
                Reset
            </button>
        </section>

        <!-- Error Banner -->
        <div class="km-error" role="alert" x-show="error && !loading" x-cloak>
            <span x-text="error"></span>
            <button type="button" class="km-btn-secondary" @click="loadKomplain()">Coba Lagi</button>
        </div>

        <!-- Daftar Komplain -->
        <section class="card km-table-card" aria-label="Daftar komplain">
            <!-- Status Loading Skeleton -->
            <div class="km-skeleton-list" x-show="loading" aria-busy="true" aria-label="Memuat data komplain">
                <p class="kp-slow-notice" role="status" x-show="slowLoading" x-cloak>
                    Masih memuat data, mohon tunggu sebentar...
                </p>
                <template x-for="n in 4" :key="n">
                    <div class="km-skeleton-row">
                        <span class="kp-skeleton kp-skeleton--text"></span>
                        <span class="kp-skeleton kp-skeleton--text"></span>
                        <span class="kp-skeleton kp-skeleton--text"></span>
                        <span class="kp-skeleton kp-skeleton--text"></span>
                        <span class="kp-skeleton kp-skeleton--text"></span>
                    </div>
                </template>
            </div>

            <!-- Empty State -->
            <div class="kp-empty" x-show="!loading && !error && items.length === 0" x-cloak style="border:0">
                <span class="kp-empty-ico" aria-hidden="true"><svg class="i"><use href="#i-tools"/></svg></span>
                <p class="kp-empty-title" x-text="hasActiveFilters ? 'Komplain tidak ditemukan' : 'Belum ada laporan komplain'"></p>
                <p class="kp-empty-desc" x-text="hasActiveFilters ? 'Ubah kata kunci pencarian atau reset filter untuk melihat laporan lainnya.' : 'Catat laporan kerusakan atau keluhan penghuni agar progres perbaikannya mudah dipantau.'"></p>
                <div class="kp-empty-actions">
                    <button type="button" class="km-btn-secondary" x-show="hasActiveFilters" @click="resetFilters()">
                        Reset Filter
                    </button>
                    <button type="button" class="km-btn-primary" @click="openCreateModal($event)">
                        <svg class="i" aria-hidden="true"><use href="#i-plus"/></svg>
                        <span>Catat Komplain</span>
                    </button>
                </div>
            </div>

            <!-- Tabel Desktop (>= 960px) -->
            <div class="km-table-wrap" x-show="!loading && !error && items.length > 0" x-cloak>
                <table class="km-table">
                    <thead>
                        <tr>
                            <th>Kamar &amp; Penghuni</th>
                            <th>Laporan</th>
                            <th>Prioritas</th>
                            <th>Status</th>
                            <th>Tanggal Lapor</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="item in items" :key="item.id_komplain">
                            <tr>
                                <td>
                                    <div class="km-room-cell">
                                        <span class="km-room-pill" x-text="formatNoKamar(item.kamar?.no_kamar)"></span>
                                        <div class="km-room-meta">
                                            <b x-text="`Kamar ${formatNoKamar(item.kamar?.no_kamar)}`"></b>
                                            <small x-text="item.penghuni?.nama_penghuni || 'Tidak tertaut penghuni'"></small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="km-title-cell">
                                        <b x-text="item.judul"></b>
                                        <div class="km-title-meta">
                                            <span class="km-cat" x-text="kategoriLabel(item.kategori)"></span>
                                            <span class="km-desc-preview" x-text="item.deskripsi"></span>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="kp-badge" :class="prioritasBadgeClass(item.prioritas)" x-text="prioritasLabel(item.prioritas)"></span>
                                </td>
                                <td>
                                    <span class="kp-badge" :class="statusBadgeClass(item.status)" x-text="statusLabel(item.status)"></span>
                                </td>
                                <td class="km-date-cell">
                                    <span x-text="formatDate(item.tanggal_lapor)"></span>
                                    <small x-show="item.tanggal_selesai" x-text="`Selesai: ${formatDate(item.tanggal_selesai)}`"></small>
                                </td>
                                <td>
                                    <div class="km-actions">
                                        <button type="button" class="km-btn-action" @click="openDetailModal(item, $event)">
                                            <svg class="i" aria-hidden="true"><use href="#i-eye"/></svg>
                                            <span>Detail</span>
                                        </button>
                                        <button
                                            type="button"
                                            class="km-btn-icon-danger"
                                            :aria-label="`Hapus komplain ${item.judul}`"
                                            @click="confirmDelete(item, $event)"
                                        >
                                            <svg class="i" aria-hidden="true"><use href="#i-trash"/></svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <!-- Kartu Mobile (< 960px) -->
            <div class="km-cards" x-show="!loading && !error && items.length > 0" x-cloak>
                <template x-for="item in items" :key="`card-${item.id_komplain}`">
                    <article class="km-card">
                        <div class="km-card-top">
                            <div class="km-room-cell">
                                <span class="km-room-pill" x-text="formatNoKamar(item.kamar?.no_kamar)"></span>
                                <div class="km-room-meta">
                                    <b x-text="`Kamar ${formatNoKamar(item.kamar?.no_kamar)}`"></b>
                                    <small x-text="item.penghuni?.nama_penghuni || 'Tidak tertaut penghuni'"></small>
                                </div>
                            </div>
                            <span class="kp-badge" :class="statusBadgeClass(item.status)" x-text="statusLabel(item.status)"></span>
                        </div>

                        <div>
                            <p class="km-card-title" x-text="item.judul"></p>
                            <p class="km-card-desc" x-text="item.deskripsi"></p>
                        </div>

                        <div class="km-card-badges">
                            <span class="km-cat" x-text="kategoriLabel(item.kategori)"></span>
                            <span class="kp-badge" :class="prioritasBadgeClass(item.prioritas)" x-text="prioritasLabel(item.prioritas)"></span>
                        </div>

                        <div class="km-card-foot">
                            <span x-text="item.tanggal_selesai ? `Selesai ${formatDate(item.tanggal_selesai)}` : formatDate(item.tanggal_lapor)"></span>
                            <div class="km-actions">
                                <button type="button" class="km-btn-action" @click="openDetailModal(item, $event)">
                                    <span>Detail / Tangani</span>
                                </button>
                                <button
                                    type="button"
                                    class="km-btn-icon-danger"
                                    :aria-label="`Hapus komplain ${item.judul}`"
                                    @click="confirmDelete(item, $event)"
                                >
                                    <svg class="i" aria-hidden="true"><use href="#i-trash"/></svg>
                                </button>
                            </div>
                        </div>
                    </article>
                </template>
            </div>

            <!-- Pagination -->
            <div class="km-pagination" x-show="!loading && !error && pagination.last_page > 1" x-cloak>
                <span x-text="`Menampilkan ${pagination.from ?? 0}–${pagination.to ?? 0} dari ${pagination.total} komplain`"></span>
                <div class="km-page-btns">
                    <button
                        type="button"
                        class="km-btn-secondary"
                        :disabled="pagination.current_page <= 1"
                        @click="changePage(pagination.current_page - 1)"
                    >
                        Sebelumnya
                    </button>
                    <span x-text="`Hal. ${pagination.current_page} / ${pagination.last_page}`"></span>
                    <button
                        type="button"
                        class="km-btn-secondary"
                        :disabled="pagination.current_page >= pagination.last_page"
                        @click="changePage(pagination.current_page + 1)"
                    >
                        Berikutnya
                    </button>
                </div>
            </div>
        </section>

        <!-- Modal: Catat Komplain Baru -->
        <div
            class="km-modal-backdrop"
            role="dialog"
            aria-modal="true"
            aria-labelledby="km-create-title"
            x-show="createModal.open"
            x-cloak
            x-transition.opacity.duration.150ms
            @click.self="closeModals()"
        >
            <div class="km-modal-box" x-transition:enter="kp-tr-enter" x-transition:enter-start="kp-tr-enter-start" x-transition:enter-end="kp-tr-enter-end">
                <div class="km-modal-head">
                    <div>
                        <h2 id="km-create-title">Catat Komplain Baru</h2>
                        <p>Tambahkan laporan kerusakan atau keluhan penghuni kamar.</p>
                    </div>
                    <button type="button" class="icon-btn" aria-label="Tutup modal" @click="closeModals()">
                        <svg class="i" aria-hidden="true"><use href="#i-x"/></svg>
                    </button>
                </div>

                <form @submit.prevent="submitCreate()">
                    <div class="km-modal-body">
                        <div class="km-field">
                            <label for="km-create-kamar">Kamar <span class="km-req">*</span></label>
                            <select
                                id="km-create-kamar"
                                class="km-select"
                                x-ref="createKamar"
                                x-model="createModal.form.id_kamar"
                                required
                            >
                                <option value="">Pilih nomor kamar...</option>
                                <template x-for="room in rooms" :key="room.id_kamar">
                                    <option :value="room.id_kamar" x-text="roomOptionLabel(room)"></option>
                                </template>
                            </select>
                            <span class="km-field-error" x-show="firstError(createModal.errors, 'id_kamar')" x-text="firstError(createModal.errors, 'id_kamar')"></span>
                        </div>

                        <div class="km-field-grid">
                            <div class="km-field">
                                <label for="km-create-kategori">Kategori <span class="km-req">*</span></label>
                                <select id="km-create-kategori" class="km-select" x-model="createModal.form.kategori" required>
                                    <option value="fasilitas">Fasilitas</option>
                                    <option value="listrik">Listrik</option>
                                    <option value="air">Air</option>
                                    <option value="kebersihan">Kebersihan</option>
                                    <option value="keamanan">Keamanan</option>
                                    <option value="lainnya">Lainnya</option>
                                </select>
                                <span class="km-field-error" x-show="firstError(createModal.errors, 'kategori')" x-text="firstError(createModal.errors, 'kategori')"></span>
                            </div>

                            <div class="km-field">
                                <label for="km-create-prioritas">Prioritas <span class="km-req">*</span></label>
                                <select id="km-create-prioritas" class="km-select" x-model="createModal.form.prioritas" required>
                                    <option value="rendah">Rendah</option>
                                    <option value="sedang">Sedang</option>
                                    <option value="tinggi">Tinggi</option>
                                </select>
                                <span class="km-field-error" x-show="firstError(createModal.errors, 'prioritas')" x-text="firstError(createModal.errors, 'prioritas')"></span>
                            </div>
                        </div>

                        <div class="km-field">
                            <label for="km-create-judul">Judul Laporan <span class="km-req">*</span></label>
                            <input
                                id="km-create-judul"
                                type="text"
                                maxlength="150"
                                class="km-input"
                                placeholder="Contoh: Keran kamar mandi bocor"
                                x-model="createModal.form.judul"
                                required
                            >
                            <span class="km-field-error" x-show="firstError(createModal.errors, 'judul')" x-text="firstError(createModal.errors, 'judul')"></span>
                        </div>

                        <div class="km-field">
                            <label for="km-create-deskripsi">Deskripsi Masalah <span class="km-req">*</span></label>
                            <textarea
                                id="km-create-deskripsi"
                                class="km-textarea"
                                placeholder="Jelaskan lokasi atau kondisi kerusakan secara singkat..."
                                x-model="createModal.form.deskripsi"
                                required
                            ></textarea>
                            <span class="km-field-error" x-show="firstError(createModal.errors, 'deskripsi')" x-text="firstError(createModal.errors, 'deskripsi')"></span>
                        </div>
                    </div>

                    <div class="km-modal-foot">
                        <button type="button" class="km-btn-secondary" @click="closeModals()" :disabled="createModal.saving">
                            Batal
                        </button>
                        <button type="submit" class="km-btn-primary" :disabled="createModal.saving">
                            <span x-text="createModal.saving ? 'Menyimpan...' : 'Simpan Komplain'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal: Detail & Tindak Lanjut -->
        <div
            class="km-modal-backdrop"
            role="dialog"
            aria-modal="true"
            aria-labelledby="km-detail-title"
            x-show="detailModal.open"
            x-cloak
            x-transition.opacity.duration.150ms
            @click.self="closeModals()"
        >
            <div class="km-modal-box" x-transition:enter="kp-tr-enter" x-transition:enter-start="kp-tr-enter-start" x-transition:enter-end="kp-tr-enter-end">
                <div class="km-modal-head">
                    <div>
                        <h2 id="km-detail-title" x-text="detailModal.item?.judul || 'Detail Komplain'"></h2>
                        <p x-text="`Kamar ${formatNoKamar(detailModal.item?.kamar?.no_kamar)} • Dilaporkan ${formatDateTime(detailModal.item?.tanggal_lapor)}`"></p>
                    </div>
                    <button type="button" class="icon-btn" aria-label="Tutup modal" @click="closeModals()">
                        <svg class="i" aria-hidden="true"><use href="#i-x"/></svg>
                    </button>
                </div>

                <form @submit.prevent="submitStatus()">
                    <div class="km-modal-body">
                        <!-- Visual Progress Stepper -->
                        <ol
                            class="kp-stepper"
                            :class="{ 'kp-stepper--rejected': detailModal.status === 'ditolak' }"
                            aria-label="Progres penanganan komplain"
                        >
                            <li
                                class="kp-step is-done"
                                :class="{
                                    'is-line-rejected': detailModal.status === 'ditolak',
                                    'is-line-done': detailModal.status === 'diproses' || detailModal.status === 'selesai'
                                }"
                            >
                                <span class="kp-step-dot" aria-hidden="true">1</span>
                                <span class="kp-step-body">
                                    <b>Dilaporkan</b>
                                    <small class="num" x-text="formatDate(detailModal.item?.tanggal_lapor)"></small>
                                </span>
                            </li>

                            <template x-if="detailModal.status === 'ditolak'">
                                <li class="kp-step is-rejected" aria-current="step">
                                    <span class="kp-step-dot" aria-hidden="true">2</span>
                                    <span class="kp-step-body">
                                        <b>Ditolak</b>
                                        <small x-text="detailModal.catatan_penanganan ? 'Alasan tercatat di bawah' : 'Sertakan alasan penolakan'"></small>
                                    </span>
                                </li>
                            </template>

                            <template x-if="detailModal.status !== 'ditolak'">
                                <li
                                    class="kp-step"
                                    :class="{
                                        'is-done is-line-done': detailModal.status === 'selesai',
                                        'is-active': detailModal.status === 'diproses',
                                        'is-pending': detailModal.status === 'baru'
                                    }"
                                    :aria-current="detailModal.status === 'diproses' ? 'step' : false"
                                >
                                    <span class="kp-step-dot" aria-hidden="true">2</span>
                                    <span class="kp-step-body">
                                        <b>Diproses</b>
                                        <small x-text="detailModal.status === 'selesai' ? 'Selesai ditangani' : (detailModal.status === 'diproses' ? 'Sedang ditangani' : 'Menunggu antrean')"></small>
                                    </span>
                                </li>
                            </template>

                            <template x-if="detailModal.status !== 'ditolak'">
                                <li
                                    class="kp-step"
                                    :class="detailModal.status === 'selesai' ? 'is-done' : 'is-pending'"
                                    :aria-current="detailModal.status === 'selesai' ? 'step' : false"
                                >
                                    <span class="kp-step-dot" aria-hidden="true">3</span>
                                    <span class="kp-step-body">
                                        <b>Selesai</b>
                                        <small class="num" x-text="detailModal.item?.tanggal_selesai && detailModal.status === 'selesai' ? formatDate(detailModal.item.tanggal_selesai) : (detailModal.status === 'selesai' ? 'Tercatat saat disimpan' : 'Menunggu penyelesaian')"></small>
                                    </span>
                                </li>
                            </template>
                        </ol>

                        <div class="km-detail-grid">
                            <div class="km-detail-item">
                                <small>Penghuni</small>
                                <b x-text="detailModal.item?.penghuni?.nama_penghuni || 'Tidak tertaut penghuni'"></b>
                            </div>
                            <div class="km-detail-item">
                                <small>Kategori</small>
                                <b x-text="kategoriLabel(detailModal.item?.kategori)"></b>
                            </div>
                            <div class="km-detail-item">
                                <small>Prioritas</small>
                                <b x-text="prioritasLabel(detailModal.item?.prioritas)"></b>
                            </div>
                            <div class="km-detail-item">
                                <small>Tanggal Selesai</small>
                                <b x-text="detailModal.item?.tanggal_selesai ? formatDateTime(detailModal.item.tanggal_selesai) : 'Belum selesai'"></b>
                            </div>
                        </div>

                        <div class="km-field">
                            <label>Deskripsi Masalah</label>
                            <div class="km-detail-desc" x-text="detailModal.item?.deskripsi || '-'"></div>
                        </div>

                        <div class="km-field">
                            <label for="km-detail-status">Status Penanganan <span class="km-req">*</span></label>
                            <select id="km-detail-status" class="km-select" x-ref="detailStatus" x-model="detailModal.status" required>
                                <option value="baru">Baru</option>
                                <option value="diproses">Diproses</option>
                                <option value="selesai">Selesai</option>
                                <option value="ditolak">Ditolak</option>
                            </select>
                            <span class="km-field-error" x-show="firstError(detailModal.errors, 'status')" x-text="firstError(detailModal.errors, 'status')"></span>
                        </div>

                        <div class="km-field">
                            <label for="km-detail-catatan">Catatan Penanganan</label>
                            <textarea
                                id="km-detail-catatan"
                                class="km-textarea"
                                placeholder="Tuliskan hasil pengecekan, nama teknisi, atau alasan penolakan..."
                                x-model="detailModal.catatan_penanganan"
                            ></textarea>
                            <span class="km-field-error" x-show="firstError(detailModal.errors, 'catatan_penanganan')" x-text="firstError(detailModal.errors, 'catatan_penanganan')"></span>
                        </div>
                    </div>

                    <div class="km-modal-foot">
                        <button type="button" class="km-btn-secondary" @click="closeModals()" :disabled="detailModal.saving">
                            Tutup
                        </button>
                        <button type="submit" class="km-btn-primary" :disabled="detailModal.saving">
                            <span x-text="detailModal.saving ? 'Menyimpan...' : 'Simpan Status'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal: Konfirmasi Hapus -->
        <div
            class="km-modal-backdrop"
            role="alertdialog"
            aria-modal="true"
            aria-labelledby="km-delete-title"
            x-show="deleteModal.open"
            x-cloak
            x-transition.opacity.duration.150ms
            @click.self="closeModals()"
        >
            <div class="km-modal-box km-modal-box--sm" x-transition:enter="kp-tr-enter" x-transition:enter-start="kp-tr-enter-start" x-transition:enter-end="kp-tr-enter-end">
                <div class="km-modal-head">
                    <div>
                        <h2 id="km-delete-title">Hapus Komplain?</h2>
                        <p>Tindakan ini tidak dapat dibatalkan.</p>
                    </div>
                    <button type="button" class="icon-btn" aria-label="Tutup modal" @click="closeModals()">
                        <svg class="i" aria-hidden="true"><use href="#i-x"/></svg>
                    </button>
                </div>

                <div class="km-modal-body">
                    <p class="km-delete-text">
                        Laporan <b x-text="deleteModal.item?.judul"></b> pada
                        <b x-text="`Kamar ${formatNoKamar(deleteModal.item?.kamar?.no_kamar)}`"></b>
                        akan dihapus permanen.
                    </p>
                </div>

                <div class="km-modal-foot">
                    <button type="button" class="km-btn-secondary" x-ref="deleteCancel" @click="closeModals()" :disabled="deleteModal.deleting">
                        Batal
                    </button>
                    <button type="button" class="km-btn-danger" @click="executeDelete()" :disabled="deleteModal.deleting">
                        <span x-text="deleteModal.deleting ? 'Menghapus...' : 'Ya, Hapus'"></span>
                    </button>
                </div>
            </div>
        </div>

    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/komplain.js') }}?v={{ filemtime(public_path('js/komplain.js')) }}"></script>
@endpush
