@php
    $user = auth()->user();
    $namaPenghuni = $penghuni?->nama_penghuni ?? $user?->name ?? 'Penghuni';
    $defaultTab = ($errors->any() || session('active_tab') === 'komplain') ? 'komplain' : 'pembayaran';

    $formatRupiah = fn (float|int|null $nominal) => 'Rp ' . number_format((float) ($nominal ?? 0), 0, ',', '.');
    $formatNoKamar = fn (?string $no) => $no !== null && ctype_digit($no) ? str_pad($no, 2, '0', STR_PAD_LEFT) : ($no ?? '-');

    $statusTagihanMap = [
        'sudah_lunas' => ['label' => 'Sudah Lunas', 'class' => 'kp-badge--lunas'],
        'belum_lunas' => ['label' => 'Belum Lunas', 'class' => 'kp-badge--belum-lunas'],
        'belum_bayar' => ['label' => 'Belum Bayar', 'class' => 'kp-badge--terisi'],
        'terlambat' => ['label' => 'Terlambat', 'class' => 'kp-badge--terlambat'],
        'belum_diatur' => ['label' => 'Skema Belum Diatur', 'class' => 'kp-badge--neutral'],
    ];

    $statusVerifikasiMap = [
        'terverifikasi' => ['label' => 'Terverifikasi', 'class' => 'kp-badge--lunas'],
        'menunggu_verifikasi' => ['label' => 'Menunggu Verifikasi', 'class' => 'kp-badge--belum-lunas'],
        'ditolak' => ['label' => 'Ditolak', 'class' => 'kp-badge--terlambat'],
    ];

    $jenisPembayaranMap = [
        'dp' => 'DP (Uang Muka)',
        'cicilan' => 'Cicilan',
        'pelunasan' => 'Pelunasan',
    ];

    $statusKomplainMap = [
        'baru' => ['label' => 'Baru', 'class' => 'kp-badge--terisi'],
        'diproses' => ['label' => 'Diproses', 'class' => 'kp-badge--belum-lunas'],
        'selesai' => ['label' => 'Selesai', 'class' => 'kp-badge--lunas'],
        'ditolak' => ['label' => 'Ditolak', 'class' => 'kp-badge--terlambat'],
    ];

    $prioritasMap = [
        'tinggi' => ['label' => 'Tinggi', 'class' => 'kp-badge--terlambat'],
        'sedang' => ['label' => 'Sedang', 'class' => 'kp-badge--belum-lunas'],
        'rendah' => ['label' => 'Rendah', 'class' => 'kp-badge--lunas'],
    ];

    $kategoriMap = [
        'fasilitas' => 'Fasilitas',
        'listrik' => 'Listrik',
        'air' => 'Air',
        'kebersihan' => 'Kebersihan',
        'keamanan' => 'Keamanan',
        'lainnya' => 'Lainnya',
    ];

    $statusTagihanInfo = $statusTagihanMap[$ringkasanTagihan['status_tagihan'] ?? 'belum_diatur']
        ?? $statusTagihanMap['belum_diatur'];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Penghuni - KOSTPRO</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/portal-penghuni.css') }}?v={{ filemtime(public_path('css/portal-penghuni.css')) }}">
    @vite(['resources/js/app.js'])
</head>
<body class="portal-body">

    <!-- Sprite Ikon SVG -->
    <svg width="0" height="0" style="position:absolute" aria-hidden="true">
        <symbol id="i-home" viewBox="0 0 24 24"><path d="M4 11l8-7 8 7v9H4zM10 20v-6h4v6"/></symbol>
        <symbol id="i-door" viewBox="0 0 24 24"><path d="M6 21V4a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v17M3 21h18M14 12v1"/></symbol>
        <symbol id="i-receipt" viewBox="0 0 24 24"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2zM9 8h6M9 12h6"/></symbol>
        <symbol id="i-tools" viewBox="0 0 24 24"><path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.7 2.7-2.3-.7-.7-2.3z"/></symbol>
        <symbol id="i-plus" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></symbol>
        <symbol id="i-logout" viewBox="0 0 24 24"><path d="M15 4h4v16h-4M10 8l-4 4 4 4M6 12h10"/></symbol>
        <symbol id="i-x" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6 6 18"/></symbol>
        <symbol id="i-check" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/></symbol>
        <symbol id="i-alert" viewBox="0 0 24 24"><path d="M12 3 2 20h20L12 3z"/><path d="M12 10v4M12 17h.01"/></symbol>
        <symbol id="i-printer" viewBox="0 0 24 24"><path d="M6 9V4h12v5M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="7" rx="1"/></symbol>
    </svg>

    <!-- Top Header Ringkas -->
    <header class="pp-header">
        <div class="pp-header-inner">
            <div class="pp-brand">
                <span class="pp-brand-logo" aria-hidden="true">
                    <svg class="i"><use href="#i-home"/></svg>
                </span>
                <span class="pp-brand-text">
                    <b>KOSTPRO</b>
                    <small>Portal Penghuni</small>
                </span>
            </div>

            <div class="pp-header-right">
                <div class="pp-greeting">
                    <span>Halo, selamat datang</span>
                    <b>{{ $namaPenghuni }}</b>
                </div>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="pp-logout-btn">
                        <svg class="i" aria-hidden="true"><use href="#i-logout"/></svg>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </div>
    </header>

    <main
        class="pp-main"
        x-data="portalPenghuniApp(@js($defaultTab), @js($errors->any()))"
        @keydown.escape.window="closeModal()"
    >
        <!-- Sapaan Utama -->
        <section class="pp-mobile-greet">
            <h1>Halo, {{ $namaPenghuni }}</h1>
            <p>Pantau informasi kamar, riwayat pembayaran, dan status laporan kerusakan Anda.</p>
        </section>

        @if (session('success'))
            <div class="pp-flash pp-flash--success" role="status">
                <svg class="i" aria-hidden="true"><use href="#i-check"/></svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if (session('error'))
            <div class="pp-flash pp-flash--error" role="alert">
                <svg class="i" aria-hidden="true"><use href="#i-alert"/></svg>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        <!-- Hero Kartu Kamar & Status Tagihan -->
        @if ($penghunianAktif && $penghunianAktif->kamar)
            @php
                $kamar = $penghunianAktif->kamar;
                $noKamarFormatted = $formatNoKamar($kamar->no_kamar);
                $lantai = $kamar->lantai ?? (is_numeric($kamar->no_kamar) && ((int) $kamar->no_kamar <= 9 || (int) $kamar->no_kamar === 21) ? 1 : 2);
                $skemaAktif = $ringkasanTagihan['skema_sewa'] ?? $penghunianAktif->skema_sewa;
                $skemaLabel = $skemaAktif ? ucfirst($skemaAktif) : 'Belum diatur';
                $tanggalMulaiLabel = $penghunianAktif->tanggal_mulai
                    ? $penghunianAktif->tanggal_mulai->format('d M Y')
                    : '-';
                $tenggatLabel = $ringkasanTagihan['jatuh_tempo']
                    ? \Carbon\Carbon::parse($ringkasanTagihan['jatuh_tempo'])->format('d M Y')
                    : '-';
            @endphp
            <section class="pp-card pp-hero" aria-label="Informasi kamar dan tagihan aktif">
                <div class="pp-hero-top">
                    <div class="pp-room-head">
                        <span class="pp-room-icon" aria-hidden="true">
                            <svg class="i"><use href="#i-door"/></svg>
                        </span>
                        <div>
                            <h2 class="pp-room-title">Kamar {{ $noKamarFormatted }}</h2>
                            <div class="pp-room-sub">
                                <span>Lantai {{ $lantai }}</span>
                                @if ($kamar->tipe_kamar)
                                    <span>&bull; {{ $kamar->tipe_kamar }}</span>
                                @endif
                                @if ($penghunianAktif->penyewa_utama)
                                    <span class="pp-role-chip">Penyewa Utama</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <span class="kp-badge {{ $statusTagihanInfo['class'] }}">
                        {{ $statusTagihanInfo['label'] }}
                    </span>
                </div>

                <div class="pp-hero-meta">
                    <span>Skema Sewa: <b>{{ $skemaLabel }}</b></span>
                    <span>Mulai Huni: <b>{{ $tanggalMulaiLabel }}</b></span>
                    <span>Total Tagihan: <b class="num">{{ $formatRupiah($ringkasanTagihan['total_tagihan'] ?? 0) }}</b></span>
                </div>

                <div class="pp-stats">
                    <div class="pp-stat pp-stat--green">
                        <small>Total Terbayar</small>
                        <b class="num">{{ $formatRupiah($ringkasanTagihan['total_terbayar'] ?? 0) }}</b>
                    </div>
                    <div class="pp-stat {{ ($ringkasanTagihan['sisa_tagihan'] ?? 0) > 0 ? 'pp-stat--red' : '' }}">
                        <small>Sisa Tagihan</small>
                        <b class="num">{{ $formatRupiah($ringkasanTagihan['sisa_tagihan'] ?? 0) }}</b>
                    </div>
                    <div class="pp-stat">
                        <small>Tenggat Pembayaran</small>
                        <b class="num">{{ $tenggatLabel }}</b>
                    </div>
                </div>
            </section>
        @else
            <section class="kp-empty" aria-label="Belum ada kamar aktif">
                <span class="kp-empty-ico" aria-hidden="true">
                    <svg class="i"><use href="#i-door"/></svg>
                </span>
                <p class="kp-empty-title">Belum Ada Penghunian Aktif</p>
                <p class="kp-empty-desc">
                    Akun Anda belum terhubung ke kamar aktif. Hubungi pemilik kost untuk mengaktifkan data kamar dan jadwal tagihan Anda.
                </p>
            </section>
        @endif

        <!-- Tab Interaktif Alpine.js -->
        <section class="pp-card pp-tabs-shell" aria-label="Menu informasi penghuni">
            <div class="pp-tablist" role="tablist" aria-label="Pilih tab informasi">
                <button
                    id="tab-pembayaran"
                    type="button"
                    role="tab"
                    class="pp-tab"
                    aria-controls="panel-pembayaran"
                    :aria-selected="(activeTab === 'pembayaran').toString()"
                    @click="activeTab = 'pembayaran'"
                >
                    <svg class="i" aria-hidden="true"><use href="#i-receipt"/></svg>
                    <span>Riwayat Pembayaran</span>
                    <span class="pp-tab-count num">{{ $riwayatPembayaran->count() }}</span>
                </button>

                <button
                    id="tab-komplain"
                    type="button"
                    role="tab"
                    class="pp-tab"
                    aria-controls="panel-komplain"
                    :aria-selected="(activeTab === 'komplain').toString()"
                    @click="activeTab = 'komplain'"
                >
                    <svg class="i" aria-hidden="true"><use href="#i-tools"/></svg>
                    <span>Komplain &amp; Kerusakan</span>
                    <span class="pp-tab-count num">{{ $daftarKomplain->count() }}</span>
                </button>
            </div>

            <!-- Tab 1: Riwayat Pembayaran -->
            <div
                id="panel-pembayaran"
                class="pp-panel"
                role="tabpanel"
                aria-labelledby="tab-pembayaran"
                x-show="activeTab === 'pembayaran'"
            >
                <div class="pp-panel-head">
                    <div>
                        <h2>Riwayat Pembayaran</h2>
                        <p>Catatan DP, cicilan, dan pelunasan untuk masa sewa aktif Anda.</p>
                    </div>
                </div>

                @if ($riwayatPembayaran->isEmpty())
                    <div class="kp-empty">
                        <span class="kp-empty-ico" aria-hidden="true">
                            <svg class="i"><use href="#i-receipt"/></svg>
                        </span>
                        <p class="kp-empty-title">Belum Ada Riwayat Pembayaran</p>
                        <p class="kp-empty-desc">
                            Riwayat transaksi DP, cicilan, dan pelunasan Anda akan muncul di sini setelah dicatat oleh pemilik kost.
                        </p>
                    </div>
                @else
                    <div class="pp-pay-list">
                        @foreach ($riwayatPembayaran as $item)
                            @php
                                $statusVerif = $statusVerifikasiMap[$item->status] ?? ['label' => ucfirst((string) $item->status), 'class' => 'kp-badge--neutral'];
                                $jenisLabel = $jenisPembayaranMap[$item->jenis_pembayaran] ?? ucfirst((string) $item->jenis_pembayaran);
                                $tglBayar = $item->tanggal_bayar
                                    ? \Carbon\Carbon::parse($item->tanggal_bayar)->format('d M Y')
                                    : ($item->created_at?->format('d M Y') ?? '-');
                                $metodeClean = trim((string) preg_replace('/^DP\s*-\s*/i', '', (string) ($item->metode_pembayaran ?? '')));
                                $metodeLabel = match (strtolower($metodeClean)) {
                                    'qris' => 'QRIS',
                                    'va', 'virtual account' => 'Virtual Account',
                                    'e-wallet', 'ewallet' => 'E-Wallet',
                                    '' => '',
                                    default => ucwords(strtolower($metodeClean)),
                                };
                            @endphp
                            <article class="pp-pay-item">
                                <div class="pp-pay-left">
                                    <span class="pp-pay-type">{{ $jenisLabel }}</span>
                                    <span class="pp-pay-meta num">
                                        {{ $tglBayar }}
                                        @if ($metodeLabel !== '')
                                            &bull; Metode: {{ $metodeLabel }}
                                        @endif
                                    </span>
                                </div>
                                <div class="pp-pay-right">
                                    <span class="pp-pay-amount num">{{ $formatRupiah($item->jumlah) }}</span>
                                    <div class="pp-pay-actions">
                                        <span class="kp-badge {{ $statusVerif['class'] }}">{{ $statusVerif['label'] }}</span>
                                        @if ($item->status === 'terverifikasi')
                                            <a
                                                href="{{ route('pembayaran.struk', ['id' => $item->id_pembayaran]) }}"
                                                target="_blank"
                                                rel="noopener"
                                                class="pp-struk-btn"
                                                aria-label="Cetak Struk PDF {{ $jenisLabel }} tanggal {{ $tglBayar }}"
                                            >
                                                <svg class="i" aria-hidden="true"><use href="#i-printer"/></svg>
                                                <span>Struk PDF</span>
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- Tab 2: Komplain & Kerusakan -->
            <div
                id="panel-komplain"
                class="pp-panel"
                role="tabpanel"
                aria-labelledby="tab-komplain"
                x-show="activeTab === 'komplain'"
                x-cloak
            >
                <div class="pp-panel-head">
                    <div>
                        <h2>Komplain &amp; Kerusakan</h2>
                        <p>Laporkan kendala fasilitas kamar dan pantau tindak lanjut dari pemilik.</p>
                    </div>

                    @if ($penghunianAktif)
                        <button type="button" class="pp-btn-primary" @click="openModal($event)">
                            <svg class="i" aria-hidden="true"><use href="#i-plus"/></svg>
                            <span>Kirim Laporan</span>
                        </button>
                    @endif
                </div>

                @if ($daftarKomplain->isEmpty())
                    <div class="kp-empty">
                        <span class="kp-empty-ico" aria-hidden="true">
                            <svg class="i"><use href="#i-tools"/></svg>
                        </span>
                        <p class="kp-empty-title">Belum Ada Laporan Komplain</p>
                        <p class="kp-empty-desc">
                            @if ($penghunianAktif)
                                Ada kerusakan fasilitas di kamar Anda? Kirim laporan agar segera ditindaklanjuti pemilik kost.
                            @else
                                Fitur pengiriman laporan tersedia setelah Anda memiliki penghunian kamar aktif.
                            @endif
                        </p>
                        @if ($penghunianAktif)
                            <button type="button" class="pp-btn-primary" @click="openModal($event)">
                                <svg class="i" aria-hidden="true"><use href="#i-plus"/></svg>
                                <span>Kirim Laporan Pertama</span>
                            </button>
                        @endif
                    </div>
                @else
                    <div class="pp-km-list">
                        @foreach ($daftarKomplain as $komplain)
                            @php
                                $stKm = $statusKomplainMap[$komplain->status] ?? ['label' => ucfirst((string) $komplain->status), 'class' => 'kp-badge--neutral'];
                                $prKm = $prioritasMap[$komplain->prioritas] ?? ['label' => ucfirst((string) $komplain->prioritas), 'class' => 'kp-badge--neutral'];
                                $katLabel = $kategoriMap[$komplain->kategori] ?? ucfirst((string) $komplain->kategori);
                            @endphp
                            <article class="pp-km-item">
                                <div class="pp-km-top">
                                    <h3 class="pp-km-title">{{ $komplain->judul }}</h3>
                                    <div class="pp-km-badges">
                                        <span class="pp-cat">{{ $katLabel }}</span>
                                        <span class="kp-badge {{ $prKm['class'] }}">{{ $prKm['label'] }}</span>
                                        <span class="kp-badge {{ $stKm['class'] }}">{{ $stKm['label'] }}</span>
                                    </div>
                                </div>

                                <p class="pp-km-desc">{{ $komplain->deskripsi }}</p>

                                @php
                                    $isRejected = $komplain->status === 'ditolak';
                                    $isProcessing = $komplain->status === 'diproses';
                                    $isDone = $komplain->status === 'selesai';
                                    $tglLaporShort = $komplain->tanggal_lapor?->timezone('Asia/Jakarta')->format('d M Y') ?? '-';
                                    $tglSelesaiShort = $komplain->tanggal_selesai?->timezone('Asia/Jakarta')->format('d M Y');
                                @endphp
                                <ol class="kp-stepper {{ $isRejected ? 'kp-stepper--rejected' : '' }}" aria-label="Progres penanganan komplain">
                                    <li class="kp-step is-done {{ $isRejected ? 'is-line-rejected' : (($isProcessing || $isDone) ? 'is-line-done' : '') }}">
                                        <span class="kp-step-dot" aria-hidden="true">1</span>
                                        <span class="kp-step-body">
                                            <b>Dilaporkan</b>
                                            <small class="num">{{ $tglLaporShort }}</small>
                                        </span>
                                    </li>

                                    @if ($isRejected)
                                        <li class="kp-step is-rejected" aria-current="step">
                                            <span class="kp-step-dot" aria-hidden="true">2</span>
                                            <span class="kp-step-body">
                                                <b>Ditolak</b>
                                                <small>{{ !empty($komplain->catatan_penanganan) ? 'Lihat catatan di bawah' : 'Tidak dapat diproses' }}</small>
                                            </span>
                                        </li>
                                    @else
                                        <li class="kp-step {{ $isDone ? 'is-done is-line-done' : ($isProcessing ? 'is-active' : 'is-pending') }}" @if ($isProcessing) aria-current="step" @endif>
                                            <span class="kp-step-dot" aria-hidden="true">2</span>
                                            <span class="kp-step-body">
                                                <b>Diproses</b>
                                                <small>{{ $isDone ? 'Selesai ditangani' : ($isProcessing ? 'Sedang ditangani' : 'Menunggu antrean') }}</small>
                                            </span>
                                        </li>
                                        <li class="kp-step {{ $isDone ? 'is-done' : 'is-pending' }}" @if ($isDone) aria-current="step" @endif>
                                            <span class="kp-step-dot" aria-hidden="true">3</span>
                                            <span class="kp-step-body">
                                                <b>Selesai</b>
                                                <small class="num">{{ $tglSelesaiShort ?: 'Menunggu penyelesaian' }}</small>
                                            </span>
                                        </li>
                                    @endif
                                </ol>

                                @if (!empty($komplain->catatan_penanganan))
                                    <div class="pp-km-note {{ $isRejected ? 'pp-km-note--rejected' : '' }}">
                                        <small>{{ $isRejected ? 'Alasan Penolakan Pemilik' : 'Catatan Penanganan Pemilik' }}</small>
                                        <p>{{ $komplain->catatan_penanganan }}</p>
                                    </div>
                                @endif

                                <div class="pp-km-foot num">
                                    <span>Dilaporkan: {{ $komplain->tanggal_lapor?->timezone('Asia/Jakarta')->format('d M Y, H:i') ?? '-' }} WIB</span>
                                    @if ($komplain->tanggal_selesai)
                                        <span>Selesai: {{ $komplain->tanggal_selesai->timezone('Asia/Jakarta')->format('d M Y') }}</span>
                                    @endif
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        <!-- Modal Kirim Laporan Komplain -->
        <div
            class="pp-modal-backdrop"
            role="dialog"
            aria-modal="true"
            aria-labelledby="pp-modal-title"
            x-show="modalOpen"
            x-cloak
            x-transition.opacity.duration.150ms
            @click.self="closeModal()"
        >
            <div
                class="pp-modal-box"
                x-transition:enter="kp-tr-enter"
                x-transition:enter-start="kp-tr-enter-start"
                x-transition:enter-end="kp-tr-enter-end"
            >
                <div class="pp-modal-head">
                    <div>
                        <h2 id="pp-modal-title">Kirim Laporan Komplain</h2>
                        <p>Laporan akan otomatis ditautkan ke kamar aktif Anda.</p>
                    </div>
                    <button type="button" class="pp-icon-btn" aria-label="Tutup modal" @click="closeModal()">
                        <svg class="i" aria-hidden="true"><use href="#i-x"/></svg>
                    </button>
                </div>

                <form method="POST" action="{{ route('penghuni.komplain.store') }}" @submit="handleSubmit($event)">
                    @csrf
                    <div class="pp-modal-body">
                        <div class="pp-field">
                            <label for="pp-judul">Judul Laporan <span class="pp-req" aria-hidden="true">*</span></label>
                            <input
                                id="pp-judul"
                                name="judul"
                                type="text"
                                maxlength="150"
                                required
                                class="pp-input {{ $errors->has('judul') ? 'is-invalid' : '' }}"
                                placeholder="Contoh: AC kamar tidak dingin"
                                value="{{ old('judul') }}"
                                x-ref="judulInput"
                                aria-invalid="{{ $errors->has('judul') ? 'true' : 'false' }}"
                            >
                            @error('judul')
                                <span class="pp-error" role="alert">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="pp-field-grid">
                            <div class="pp-field">
                                <label for="pp-kategori">Kategori <span class="pp-req" aria-hidden="true">*</span></label>
                                <select
                                    id="pp-kategori"
                                    name="kategori"
                                    required
                                    class="pp-select {{ $errors->has('kategori') ? 'is-invalid' : '' }}"
                                    aria-invalid="{{ $errors->has('kategori') ? 'true' : 'false' }}"
                                >
                                    @foreach ($kategoriMap as $kode => $label)
                                        <option value="{{ $kode }}" @selected(old('kategori', 'fasilitas') === $kode)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('kategori')
                                    <span class="pp-error" role="alert">{{ $message }}</span>
                                @enderror
                            </div>

                            <div class="pp-field">
                                <label for="pp-prioritas">Prioritas <span class="pp-req" aria-hidden="true">*</span></label>
                                <select
                                    id="pp-prioritas"
                                    name="prioritas"
                                    required
                                    class="pp-select {{ $errors->has('prioritas') ? 'is-invalid' : '' }}"
                                    aria-invalid="{{ $errors->has('prioritas') ? 'true' : 'false' }}"
                                >
                                    <option value="rendah" @selected(old('prioritas', 'sedang') === 'rendah')>Rendah</option>
                                    <option value="sedang" @selected(old('prioritas', 'sedang') === 'sedang')>Sedang</option>
                                    <option value="tinggi" @selected(old('prioritas', 'sedang') === 'tinggi')>Tinggi</option>
                                </select>
                                @error('prioritas')
                                    <span class="pp-error" role="alert">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>

                        <div class="pp-field">
                            <label for="pp-deskripsi">Deskripsi Masalah <span class="pp-req" aria-hidden="true">*</span></label>
                            <textarea
                                id="pp-deskripsi"
                                name="deskripsi"
                                required
                                class="pp-textarea {{ $errors->has('deskripsi') ? 'is-invalid' : '' }}"
                                placeholder="Ceritakan detail kerusakan atau keluhan agar mudah ditangani..."
                                aria-invalid="{{ $errors->has('deskripsi') ? 'true' : 'false' }}"
                            >{{ old('deskripsi') }}</textarea>
                            @error('deskripsi')
                                <span class="pp-error" role="alert">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <div class="pp-modal-foot">
                        <button type="button" class="pp-btn-secondary" @click="closeModal()" :disabled="submitting">
                            Batal
                        </button>
                        <button type="submit" class="pp-btn-primary" :disabled="submitting" :aria-busy="submitting.toString()">
                            <span class="pp-spinner" x-show="submitting" x-cloak aria-hidden="true"></span>
                            <span x-text="submitting ? 'Mengirim...' : 'Kirim Laporan'">Kirim Laporan</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <!-- Global Toast Notification Stack -->
    <div
        class="kp-toast-stack"
        aria-live="polite"
        aria-atomic="false"
        x-data
        @if (session('success'))
            x-init="$store.toast.add(@js(session('success')), 'success')"
        @elseif (session('error'))
            x-init="$store.toast.add(@js(session('error')), 'error')"
        @endif
    >
        <template x-for="item in $store.toast.items" :key="item.id">
            <div
                class="kp-toast"
                :class="`kp-toast--${item.type}`"
                role="status"
                x-transition:enter="kp-tr-enter"
                x-transition:enter-start="kp-tr-enter-start"
                x-transition:enter-end="kp-tr-enter-end"
                x-transition:leave="kp-tr-leave"
                x-transition:leave-start="kp-tr-leave-start"
                x-transition:leave-end="kp-tr-leave-end"
            >
                <span class="kp-toast-msg" x-text="item.message"></span>
                <button
                    type="button"
                    class="kp-toast-close"
                    aria-label="Tutup notifikasi"
                    @click="$store.toast.remove(item.id)"
                >
                    <svg class="i" aria-hidden="true"><use href="#i-x"/></svg>
                </button>
            </div>
        </template>
    </div>

    <script>
        (function () {
            "use strict";

            function registerPortal() {
                window.Alpine.data("portalPenghuniApp", (defaultTab, openOnErrors) => ({
                    activeTab: defaultTab || "pembayaran",
                    modalOpen: Boolean(openOnErrors),
                    submitting: false,
                    lastOpener: null,

                    init() {
                        this.$watch("modalOpen", (open) => {
                            document.body.classList.toggle("modal-open", open);
                        });
                        if (this.modalOpen) {
                            document.body.classList.add("modal-open");
                            this.$nextTick(() => this.$refs.judulInput?.focus());
                        }
                    },

                    openModal(event) {
                        this.lastOpener = event?.currentTarget || document.activeElement;
                        this.modalOpen = true;
                        this.$nextTick(() => this.$refs.judulInput?.focus());
                    },

                    closeModal() {
                        if (!this.modalOpen || this.submitting) return;
                        this.modalOpen = false;
                        const opener = this.lastOpener;
                        this.lastOpener = null;
                        this.$nextTick(() => {
                            if (opener && document.body.contains(opener)) {
                                opener.focus();
                            }
                        });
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
                registerPortal();
            } else {
                document.addEventListener("alpine:init", registerPortal);
            }
        })();
    </script>
</body>
</html>
