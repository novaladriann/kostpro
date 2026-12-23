@extends('layouts.dashboard')

@section('title', 'Pengaturan Sewa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pengaturan-sewa.css') }}?v={{ filemtime(public_path('css/pengaturan-sewa.css')) }}">
@endpush

@php
    $savedRaw = $pengaturan?->dp_minimum_tahunan;
    $savedDisplay = $savedRaw !== null
        ? (str_contains((string) $savedRaw, '.') ? rtrim(rtrim((string) $savedRaw, '0'), '.') : (string) $savedRaw)
        : '';
    $initialValue = (string) old('dp_minimum_tahunan', $savedDisplay);
    $savedNumeric = $savedRaw !== null ? (float) $savedRaw : null;
    $savedFormatted = $savedNumeric !== null
        ? 'Rp ' . number_format($savedNumeric, fmod($savedNumeric, 1.0) == 0.0 ? 0 : 2, ',', '.')
        : 'Belum diatur';
    $updatedAtLabel = $pengaturan?->updated_at
        ? $pengaturan->updated_at->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB'
        : 'Belum pernah diperbarui';
    $hasError = $errors->has('dp_minimum_tahunan');
@endphp

@section('content')
    <svg width="0" height="0" style="position:absolute" aria-hidden="true">
        <symbol id="i-clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></symbol>
        <symbol id="i-alert" viewBox="0 0 24 24"><path d="M12 3 2 20h20L12 3z"/><path d="M12 10v4M12 17h.01"/></symbol>
    </svg>

    <div class="ps">
        <!-- Judul Halaman -->
        <section class="page-head page-head--plain">
            <span class="tile"><svg class="i" aria-hidden="true"><use href="#i-gear"/></svg></span>
            <div class="page-head-text">
                <h1>Pengaturan Sewa</h1>
                <p>Kelola kebijakan DP minimum untuk skema sewa tahunan KOSTPRO.</p>
            </div>
        </section>

        <div class="ps-grid">
            <!-- Kolom Utama: Form Pengaturan -->
            <section
                class="card ps-card"
                aria-labelledby="ps-form-title"
                x-data="pengaturanSewaForm(@js($savedDisplay), @js($initialValue))"
            >
                <div class="ps-card-head">
                    <div>
                        <h2 id="ps-form-title">Ketentuan DP Minimum Tahunan</h2>
                        <p>Nominal minimum uang muka yang wajib dibayarkan penghuni saat memilih skema sewa tahunan.</p>
                    </div>
                    <span class="kp-badge kp-badge--belum-lunas" x-show="isDirty" x-cloak>
                        Belum disimpan
                    </span>
                </div>

                <form
                    method="POST"
                    action="{{ route('pengaturan-sewa.update') }}"
                    @submit="handleSubmit($event)"
                >
                    @csrf
                    @method('PUT')

                    <div class="ps-card-body">
                        @if (session('success'))
                            <div class="ps-alert" role="status" x-data="{ visible: true }" x-show="visible" x-cloak>
                                <svg class="i" aria-hidden="true"><use href="#i-check"/></svg>
                                <span class="ps-alert-text">{{ session('success') }}</span>
                                <button type="button" class="ps-alert-close" aria-label="Tutup pesan" @click="visible = false">
                                    <svg class="i" aria-hidden="true"><use href="#i-x"/></svg>
                                </button>
                            </div>
                        @endif

                        <div class="ps-field">
                            <label class="ps-label" for="dp_minimum_tahunan">
                                <span>DP Minimum Tahunan <span class="ps-req" aria-hidden="true">*</span></span>
                            </label>

                            <div class="ps-input-group {{ $hasError ? 'is-invalid' : '' }}" :class="{ 'is-invalid': isInvalidClient }">
                                <span class="ps-prefix" aria-hidden="true">Rp</span>
                                <input
                                    id="dp_minimum_tahunan"
                                    name="dp_minimum_tahunan"
                                    type="number"
                                    inputmode="decimal"
                                    step="0.01"
                                    min="0.01"
                                    required
                                    class="ps-input"
                                    placeholder="Contoh: 500000"
                                    value="{{ $initialValue }}"
                                    x-ref="dpInput"
                                    x-model="value"
                                    aria-invalid="{{ $hasError ? 'true' : 'false' }}"
                                    aria-describedby="dp-preview dp-help{{ $hasError ? ' dp-error' : '' }}"
                                >
                            </div>

                            <div id="dp-preview" class="ps-preview" :class="{ 'is-invalid': isInvalidClient }" aria-live="polite">
                                <span>Pratinjau nominal</span>
                                <strong x-text="formattedPreview">{{ $savedFormatted }}</strong>
                            </div>

                            @error('dp_minimum_tahunan')
                                <p id="dp-error" class="ps-error" role="alert">
                                    <svg class="i" aria-hidden="true"><use href="#i-alert"/></svg>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror

                            <p id="dp-help" class="ps-help">
                                Masukkan nominal angka lebih dari 0 (maksimal 2 angka desimal, tanpa titik pemisah ribuan).
                            </p>
                        </div>

                        <!-- Quick Preset Nominal -->
                        <div class="ps-presets-block">
                            <span class="ps-presets-label">Pilih cepat nominal umum:</span>
                            <div class="ps-presets" role="group" aria-label="Preset nominal DP minimum tahunan">
                                <template x-for="preset in presets" :key="preset">
                                    <button
                                        type="button"
                                        class="ps-preset"
                                        :class="{ 'is-selected': isPresetActive(preset) }"
                                        :aria-pressed="isPresetActive(preset).toString()"
                                        @click="applyPreset(preset)"
                                        x-text="formatRupiah(preset)"
                                    ></button>
                                </template>
                            </div>
                        </div>
                    </div>

                    <div class="ps-card-foot">
                        <button
                            type="button"
                            class="ps-btn-secondary"
                            x-show="isDirty"
                            x-cloak
                            :disabled="submitting"
                            @click="resetForm()"
                        >
                            Batal / Reset
                        </button>
                        <button
                            type="submit"
                            class="ps-btn-primary"
                            :disabled="submitting"
                            :aria-busy="submitting.toString()"
                        >
                            <span class="ps-spinner" x-show="submitting" x-cloak aria-hidden="true"></span>
                            <span x-text="submitting ? 'Menyimpan...' : 'Simpan Pengaturan'">Simpan Pengaturan</span>
                        </button>
                    </div>
                </form>
            </section>

            <!-- Kolom Samping: Nilai Aktif & Panduan Dampak -->
            <aside class="ps-aside" aria-label="Ringkasan dan panduan aturan sewa">
                <section class="card ps-summary">
                    <div class="ps-summary-top">
                        <span class="ps-summary-label">Nilai Aktif Saat Ini</span>
                        <span class="kp-badge {{ $savedNumeric !== null ? 'kp-badge--lunas' : 'kp-badge--neutral' }}">
                            {{ $savedNumeric !== null ? 'Aktif' : 'Belum Diatur' }}
                        </span>
                    </div>
                    <div class="ps-summary-val">{{ $savedFormatted }}</div>
                    <div class="ps-summary-meta">
                        <svg class="i" aria-hidden="true"><use href="#i-clock"/></svg>
                        <span>Terakhir diperbarui: {{ $updatedAtLabel }}</span>
                    </div>
                </section>

                <section class="card ps-guide">
                    <h3>Dampak Aturan Ini</h3>
                    <ul class="ps-guide-list">
                        <li>
                            <span class="ps-guide-bullet" aria-hidden="true">1</span>
                            <span>Dipakai sebagai batas minimum saat mencatat <b>DP skema sewa tahunan</b> di halaman Data Penyewa dan Pembayaran.</span>
                        </li>
                        <li>
                            <span class="ps-guide-bullet" aria-hidden="true">2</span>
                            <span>Pembayaran DP tahunan di bawah nominal ini otomatis ditolak oleh validasi sistem.</span>
                        </li>
                        <li>
                            <span class="ps-guide-bullet" aria-hidden="true">3</span>
                            <span>Perubahan nominal tidak mengubah data pembayaran DP yang sudah tercatat sebelumnya.</span>
                        </li>
                    </ul>

                    <div class="ps-guide-links">
                        <a href="{{ route('pembayaran') }}" class="ps-link">
                            <svg class="i" aria-hidden="true"><use href="#i-receipt"/></svg>
                            Pembayaran &amp; Tagihan
                        </a>
                        <a href="{{ route('penghuni') }}" class="ps-link">
                            <svg class="i" aria-hidden="true"><use href="#i-idcard"/></svg>
                            Data Penyewa
                        </a>
                    </div>
                </section>
            </aside>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            "use strict";

            function registerForm() {
                window.Alpine.data("pengaturanSewaForm", (savedValue, initialValue) => ({
                    savedValue: String(savedValue ?? ""),
                    value: String(initialValue ?? ""),
                    presets: [500000, 1000000, 1500000, 2000000],
                    submitting: false,

                    parseNumber(raw) {
                        if (raw === null || raw === undefined || String(raw).trim() === "") {
                            return null;
                        }
                        const num = Number(raw);
                        return Number.isFinite(num) ? num : NaN;
                    },

                    get numericValue() {
                        return this.parseNumber(this.value);
                    },

                    get isInvalidClient() {
                        const num = this.numericValue;
                        if (num === null) return false;
                        return Number.isNaN(num) || num <= 0;
                    },

                    get isDirty() {
                        const current = this.parseNumber(this.value);
                        const saved = this.parseNumber(this.savedValue);

                        if (current !== null && saved !== null && !Number.isNaN(current) && !Number.isNaN(saved)) {
                            return Math.round(current * 100) !== Math.round(saved * 100);
                        }

                        return String(this.value).trim() !== String(this.savedValue).trim();
                    },

                    get formattedPreview() {
                        const num = this.numericValue;
                        if (num === null) return "Belum diisi";
                        if (Number.isNaN(num) || num <= 0) return "Nominal harus lebih dari Rp 0";
                        return this.formatRupiah(num);
                    },

                    formatRupiah(num) {
                        const hasDecimals = Math.abs(num % 1) > 0;
                        return "Rp " + new Intl.NumberFormat("id-ID", {
                            minimumFractionDigits: hasDecimals ? 2 : 0,
                            maximumFractionDigits: 2,
                        }).format(num);
                    },

                    isPresetActive(amount) {
                        const num = this.numericValue;
                        return num !== null && !Number.isNaN(num) && Math.round(num * 100) === amount * 100;
                    },

                    applyPreset(amount) {
                        this.value = String(amount);
                        this.$nextTick(() => this.$refs.dpInput?.focus());
                    },

                    resetForm() {
                        this.value = this.savedValue;
                        this.$nextTick(() => this.$refs.dpInput?.focus());
                    },

                    handleSubmit(event) {
                        if (this.submitting) {
                            event.preventDefault();
                            return;
                        }
                        this.submitting = true;
                    },
                }));
            }

            if (window.Alpine) {
                registerForm();
            } else {
                document.addEventListener("alpine:init", registerForm);
            }
        })();
    </script>
@endpush
