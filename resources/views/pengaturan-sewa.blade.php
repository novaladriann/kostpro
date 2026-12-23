@extends('layouts.dashboard')

@section('title', 'Pengaturan')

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

    $profilBag = $errors->getBag('profilKost');
    $passwordBag = $errors->getBag('passwordUpdate');

    $savedProfil = [
        'nama_kost' => (string) ($profilKost?->nama_kost ?? ''),
        'alamat' => (string) ($profilKost?->alamat ?? ''),
        'deskripsi' => (string) ($profilKost?->deskripsi ?? ''),
        'fasilitas' => (string) ($profilKost?->fasilitas ?? ''),
    ];
    $initialProfil = [
        'nama_kost' => (string) old('nama_kost', $savedProfil['nama_kost']),
        'alamat' => (string) old('alamat', $savedProfil['alamat']),
        'deskripsi' => (string) old('deskripsi', $savedProfil['deskripsi']),
        'fasilitas' => (string) old('fasilitas', $savedProfil['fasilitas']),
    ];
    $profilUpdatedLabel = $profilKost?->updated_at
        ? $profilKost->updated_at->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB'
        : 'Belum pernah diperbarui';

    $requestedTab = request()->query('tab');
    $defaultTab = match (true) {
        $passwordBag->any() || session('active_tab') === 'keamanan' || $requestedTab === 'keamanan' => 'keamanan',
        $profilBag->any() || session('active_tab') === 'profil' || $requestedTab === 'profil' => 'profil',
        default => 'aturan',
    };
@endphp

@section('content')
    <svg width="0" height="0" style="position:absolute" aria-hidden="true">
        <symbol id="i-clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></symbol>
        <symbol id="i-alert" viewBox="0 0 24 24"><path d="M12 3 2 20h20L12 3z"/><path d="M12 10v4M12 17h.01"/></symbol>
        <symbol id="i-eye" viewBox="0 0 24 24"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></symbol>
        <symbol id="i-eye-off" viewBox="0 0 24 24"><path d="M17.94 17.94A10.9 10.9 0 0 1 12 19c-6.5 0-10-7-10-7a18.5 18.5 0 0 1 5.06-5.94M9.9 4.24A10.6 10.6 0 0 1 12 5c6.5 0 10 7 10 7a18.5 18.5 0 0 1-2.16 3.19M1 1l22 22"/></symbol>
        <symbol id="i-shield" viewBox="0 0 24 24"><path d="M12 3 4 6v6c0 5 3.5 8.5 8 10 4.5-1.5 8-5 8-10V6l-8-3z"/></symbol>
    </svg>

    <div class="ps" x-data="{ tab: @js($defaultTab) }">
        <!-- Judul Halaman -->
        <section class="page-head page-head--plain">
            <span class="tile"><svg class="i" aria-hidden="true"><use href="#i-settings"/></svg></span>
            <div class="page-head-text">
                <h1>Pengaturan</h1>
                <p>Kelola aturan sewa tahunan, identitas profil kost, dan keamanan akun pemilik KOSTPRO.</p>
            </div>
        </section>

        @if (session('success'))
            <div class="ps-alert" role="status" x-data="{ visible: true }" x-show="visible">
                <svg class="i" aria-hidden="true"><use href="#i-check"/></svg>
                <span class="ps-alert-text">{{ session('success') }}</span>
                <button type="button" class="ps-alert-close" aria-label="Tutup pesan" @click="visible = false">
                    <svg class="i" aria-hidden="true"><use href="#i-x"/></svg>
                </button>
            </div>
        @endif

        <!-- Navigasi 3 Tab -->
        <div class="ps-tabs" role="tablist" aria-label="Kategori pengaturan">
            <button
                id="tab-aturan"
                type="button"
                role="tab"
                class="ps-tab"
                aria-controls="panel-aturan"
                :aria-selected="(tab === 'aturan').toString()"
                @click="tab = 'aturan'"
            >
                <svg class="i" aria-hidden="true"><use href="#i-sliders"/></svg>
                <span>Aturan Sewa</span>
            </button>
            <button
                id="tab-profil"
                type="button"
                role="tab"
                class="ps-tab"
                aria-controls="panel-profil"
                :aria-selected="(tab === 'profil').toString()"
                @click="tab = 'profil'"
            >
                <svg class="i" aria-hidden="true"><use href="#i-building"/></svg>
                <span>Profil Kost</span>
            </button>
            <button
                id="tab-keamanan"
                type="button"
                role="tab"
                class="ps-tab"
                aria-controls="panel-keamanan"
                :aria-selected="(tab === 'keamanan').toString()"
                @click="tab = 'keamanan'"
            >
                <svg class="i" aria-hidden="true"><use href="#i-key"/></svg>
                <span>Keamanan Akun</span>
            </button>
        </div>

        <!-- ==================== TAB 1: ATURAN SEWA ==================== -->
        <div id="panel-aturan" role="tabpanel" aria-labelledby="tab-aturan" x-show="tab === 'aturan'">
            <div class="ps-grid">
                <!-- Kolom Utama: Form Pengaturan DP Minimum -->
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

        <!-- ==================== TAB 2: PROFIL KOST ==================== -->
        <div id="panel-profil" role="tabpanel" aria-labelledby="tab-profil" x-show="tab === 'profil'" x-cloak>
            <div class="ps-grid" x-data="profilKostForm(@js($savedProfil), @js($initialProfil))">
                <section class="card ps-card" aria-labelledby="ps-profil-title">
                    <div class="ps-card-head">
                        <div>
                            <h2 id="ps-profil-title">Identitas &amp; Profil Kost</h2>
                            <p>Perbarui nama properti, alamat, deskripsi, dan fasilitas yang ditampilkan di sidebar, dashboard, serta kuitansi PDF.</p>
                        </div>
                        <span class="kp-badge kp-badge--belum-lunas" x-show="isDirty" x-cloak>
                            Belum disimpan
                        </span>
                    </div>

                    <form
                        method="POST"
                        action="{{ route('pengaturan-sewa.profil-kost.update') }}"
                        @submit="handleSubmit($event)"
                    >
                        @csrf
                        @method('PUT')

                        <div class="ps-card-body">
                            <div class="ps-field">
                                <label class="ps-label" for="nama_kost">
                                    <span>Nama Kost <span class="ps-req" aria-hidden="true">*</span></span>
                                </label>
                                <input
                                    id="nama_kost"
                                    name="nama_kost"
                                    type="text"
                                    maxlength="100"
                                    required
                                    class="ps-text-input {{ $profilBag->has('nama_kost') ? 'is-invalid' : '' }}"
                                    placeholder="Contoh: Kost Griya Harmoni"
                                    x-model="form.nama_kost"
                                    aria-invalid="{{ $profilBag->has('nama_kost') ? 'true' : 'false' }}"
                                >
                                @if ($profilBag->has('nama_kost'))
                                    <p class="ps-error" role="alert">
                                        <svg class="i" aria-hidden="true"><use href="#i-alert"/></svg>
                                        <span>{{ $profilBag->first('nama_kost') }}</span>
                                    </p>
                                @endif
                            </div>

                            <div class="ps-field">
                                <label class="ps-label" for="alamat">
                                    <span>Alamat Properti</span>
                                </label>
                                <textarea
                                    id="alamat"
                                    name="alamat"
                                    maxlength="500"
                                    rows="2"
                                    class="ps-textarea {{ $profilBag->has('alamat') ? 'is-invalid' : '' }}"
                                    placeholder="Contoh: Jl. Siliwangi No. 45, Cirebon"
                                    x-model="form.alamat"
                                    aria-invalid="{{ $profilBag->has('alamat') ? 'true' : 'false' }}"
                                ></textarea>
                                @if ($profilBag->has('alamat'))
                                    <p class="ps-error" role="alert">
                                        <svg class="i" aria-hidden="true"><use href="#i-alert"/></svg>
                                        <span>{{ $profilBag->first('alamat') }}</span>
                                    </p>
                                @endif
                            </div>

                            <div class="ps-field">
                                <label class="ps-label" for="deskripsi">
                                    <span>Deskripsi Singkat</span>
                                </label>
                                <textarea
                                    id="deskripsi"
                                    name="deskripsi"
                                    maxlength="1000"
                                    rows="3"
                                    class="ps-textarea {{ $profilBag->has('deskripsi') ? 'is-invalid' : '' }}"
                                    placeholder="Ceritakan keunggulan dan lingkungan kost Anda..."
                                    x-model="form.deskripsi"
                                    aria-invalid="{{ $profilBag->has('deskripsi') ? 'true' : 'false' }}"
                                ></textarea>
                                @if ($profilBag->has('deskripsi'))
                                    <p class="ps-error" role="alert">
                                        <svg class="i" aria-hidden="true"><use href="#i-alert"/></svg>
                                        <span>{{ $profilBag->first('deskripsi') }}</span>
                                    </p>
                                @endif
                            </div>

                            <div class="ps-field">
                                <label class="ps-label" for="fasilitas">
                                    <span>Fasilitas Umum</span>
                                </label>
                                <textarea
                                    id="fasilitas"
                                    name="fasilitas"
                                    maxlength="1000"
                                    rows="2"
                                    class="ps-textarea {{ $profilBag->has('fasilitas') ? 'is-invalid' : '' }}"
                                    placeholder="Contoh: WiFi kencang, Parkir motor, Dapur bersama, CCTV 24 jam"
                                    x-model="form.fasilitas"
                                    aria-invalid="{{ $profilBag->has('fasilitas') ? 'true' : 'false' }}"
                                ></textarea>
                                @if ($profilBag->has('fasilitas'))
                                    <p class="ps-error" role="alert">
                                        <svg class="i" aria-hidden="true"><use href="#i-alert"/></svg>
                                        <span>{{ $profilBag->first('fasilitas') }}</span>
                                    </p>
                                @endif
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
                                <span x-text="submitting ? 'Menyimpan...' : 'Simpan Profil Kost'">Simpan Profil Kost</span>
                            </button>
                        </div>
                    </form>
                </section>

                <aside class="ps-aside" aria-label="Pratinjau identitas kost">
                    <section class="card ps-summary">
                        <div class="ps-summary-top">
                            <span class="ps-summary-label">Pratinjau Identitas</span>
                            <span class="kp-badge kp-badge--lunas">Dinamis</span>
                        </div>
                        <div class="ps-profil-preview-name" x-text="form.nama_kost.trim() || 'KOSTPRO'">{{ $savedProfil['nama_kost'] ?: 'KOSTPRO' }}</div>
                        <p class="ps-help" x-text="form.alamat.trim() || 'Alamat properti belum diisi.'">{{ $savedProfil['alamat'] ?: 'Alamat properti belum diisi.' }}</p>
                        <div class="ps-summary-meta">
                            <svg class="i" aria-hidden="true"><use href="#i-clock"/></svg>
                            <span>Terakhir diperbarui: {{ $profilUpdatedLabel }}</span>
                        </div>
                    </section>

                    <section class="card ps-guide">
                        <h3>Lokasi Tampil Otomatis</h3>
                        <ul class="ps-guide-list">
                            <li>
                                <span class="ps-guide-bullet" aria-hidden="true">1</span>
                                <span><b>Sidebar &amp; Dashboard</b> langsung menampilkan nama kost terbaru dan jumlah kamar aktual.</span>
                            </li>
                            <li>
                                <span class="ps-guide-bullet" aria-hidden="true">2</span>
                                <span><b>Header Kuitansi PDF</b> otomatis memuat nama properti dan alamat ini pada setiap struk pembayaran.</span>
                            </li>
                        </ul>
                    </section>
                </aside>
            </div>
        </div>

        <!-- ==================== TAB 3: KEAMANAN AKUN ==================== -->
        <div id="panel-keamanan" role="tabpanel" aria-labelledby="tab-keamanan" x-show="tab === 'keamanan'" x-cloak>
            <div class="ps-grid" x-data="passwordUpdateForm()">
                <section class="card ps-card" aria-labelledby="ps-pass-title">
                    <div class="ps-card-head">
                        <div>
                            <h2 id="ps-pass-title">Ubah Kata Sandi Akun</h2>
                            <p>Gunakan kata sandi yang kuat dan unik untuk melindungi akses akun pemilik kost Anda.</p>
                        </div>
                    </div>

                    <form
                        method="POST"
                        action="{{ route('akun.password.update') }}"
                        @submit="handleSubmit($event)"
                    >
                        @csrf
                        @method('PUT')

                        <div class="ps-card-body">
                            <div class="ps-field">
                                <label class="ps-label" for="owner_current_password">
                                    <span>Kata Sandi Saat Ini <span class="ps-req" aria-hidden="true">*</span></span>
                                </label>
                                <div class="ps-pw-wrap">
                                    <input
                                        id="owner_current_password"
                                        name="current_password"
                                        :type="showCurrent ? 'text' : 'password'"
                                        autocomplete="current-password"
                                        required
                                        class="ps-text-input ps-text-input--pw {{ $passwordBag->has('current_password') ? 'is-invalid' : '' }}"
                                        placeholder="Masukkan kata sandi saat ini"
                                        aria-invalid="{{ $passwordBag->has('current_password') ? 'true' : 'false' }}"
                                    >
                                    <button type="button" class="ps-pw-toggle" :aria-label="showCurrent ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'" @click="showCurrent = !showCurrent">
                                        <svg class="i" x-show="!showCurrent" aria-hidden="true"><use href="#i-eye"/></svg>
                                        <svg class="i" x-show="showCurrent" x-cloak aria-hidden="true"><use href="#i-eye-off"/></svg>
                                    </button>
                                </div>
                                @if ($passwordBag->has('current_password'))
                                    <p class="ps-error" role="alert">
                                        <svg class="i" aria-hidden="true"><use href="#i-alert"/></svg>
                                        <span>{{ $passwordBag->first('current_password') }}</span>
                                    </p>
                                @endif
                            </div>

                            <div class="ps-field">
                                <label class="ps-label" for="owner_new_password">
                                    <span>Kata Sandi Baru <span class="ps-req" aria-hidden="true">*</span></span>
                                </label>
                                <div class="ps-pw-wrap">
                                    <input
                                        id="owner_new_password"
                                        name="password"
                                        :type="showNew ? 'text' : 'password'"
                                        autocomplete="new-password"
                                        minlength="8"
                                        required
                                        class="ps-text-input ps-text-input--pw {{ $passwordBag->has('password') ? 'is-invalid' : '' }}"
                                        placeholder="Minimal 8 karakter"
                                        aria-invalid="{{ $passwordBag->has('password') ? 'true' : 'false' }}"
                                    >
                                    <button type="button" class="ps-pw-toggle" :aria-label="showNew ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'" @click="showNew = !showNew">
                                        <svg class="i" x-show="!showNew" aria-hidden="true"><use href="#i-eye"/></svg>
                                        <svg class="i" x-show="showNew" x-cloak aria-hidden="true"><use href="#i-eye-off"/></svg>
                                    </button>
                                </div>
                                @if ($passwordBag->has('password'))
                                    <p class="ps-error" role="alert">
                                        <svg class="i" aria-hidden="true"><use href="#i-alert"/></svg>
                                        <span>{{ $passwordBag->first('password') }}</span>
                                    </p>
                                @endif
                                <p class="ps-help">Minimal 8 karakter. Disarankan menggabungkan huruf besar, kecil, dan angka.</p>
                            </div>

                            <div class="ps-field">
                                <label class="ps-label" for="owner_password_confirmation">
                                    <span>Konfirmasi Kata Sandi Baru <span class="ps-req" aria-hidden="true">*</span></span>
                                </label>
                                <div class="ps-pw-wrap">
                                    <input
                                        id="owner_password_confirmation"
                                        name="password_confirmation"
                                        :type="showConfirm ? 'text' : 'password'"
                                        autocomplete="new-password"
                                        minlength="8"
                                        required
                                        class="ps-text-input ps-text-input--pw"
                                        placeholder="Ulangi kata sandi baru"
                                    >
                                    <button type="button" class="ps-pw-toggle" :aria-label="showConfirm ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'" @click="showConfirm = !showConfirm">
                                        <svg class="i" x-show="!showConfirm" aria-hidden="true"><use href="#i-eye"/></svg>
                                        <svg class="i" x-show="showConfirm" x-cloak aria-hidden="true"><use href="#i-eye-off"/></svg>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="ps-card-foot">
                            <button
                                type="submit"
                                class="ps-btn-primary"
                                :disabled="submitting"
                                :aria-busy="submitting.toString()"
                            >
                                <span class="ps-spinner" x-show="submitting" x-cloak aria-hidden="true"></span>
                                <span x-text="submitting ? 'Memperbarui...' : 'Perbarui Kata Sandi'">Perbarui Kata Sandi</span>
                            </button>
                        </div>
                    </form>
                </section>

                <aside class="ps-aside" aria-label="Panduan keamanan akun">
                    <section class="card ps-guide">
                        <h3>Tips Keamanan Akun</h3>
                        <ul class="ps-guide-list">
                            <li>
                                <span class="ps-guide-bullet" aria-hidden="true">1</span>
                                <span>Ganti kata sandi bawaan segera setelah akun pertama kali digunakan.</span>
                            </li>
                            <li>
                                <span class="ps-guide-bullet" aria-hidden="true">2</span>
                                <span>Sesi aktif Anda otomatis diperbarui setelah kata sandi diubah.</span>
                            </li>
                            <li>
                                <span class="ps-guide-bullet" aria-hidden="true">3</span>
                                <span>Jangan bagikan kredensial pemilik kepada pihak lain; penghuni memiliki akun portal tersendiri.</span>
                            </li>
                        </ul>
                    </section>
                </aside>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            "use strict";

            function registerForms() {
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

                window.Alpine.data("profilKostForm", (saved, initial) => ({
                    saved: { ...saved },
                    form: { ...initial },
                    submitting: false,

                    get isDirty() {
                        return (
                            String(this.form.nama_kost ?? "").trim() !== String(this.saved.nama_kost ?? "").trim() ||
                            String(this.form.alamat ?? "").trim() !== String(this.saved.alamat ?? "").trim() ||
                            String(this.form.deskripsi ?? "").trim() !== String(this.saved.deskripsi ?? "").trim() ||
                            String(this.form.fasilitas ?? "").trim() !== String(this.saved.fasilitas ?? "").trim()
                        );
                    },

                    resetForm() {
                        this.form = { ...this.saved };
                    },

                    handleSubmit(event) {
                        if (this.submitting) {
                            event.preventDefault();
                            return;
                        }
                        this.submitting = true;
                    },
                }));

                window.Alpine.data("passwordUpdateForm", () => ({
                    showCurrent: false,
                    showNew: false,
                    showConfirm: false,
                    submitting: false,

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
                registerForms();
            } else {
                document.addEventListener("alpine:init", registerForms);
            }
        })();
    </script>
@endpush
