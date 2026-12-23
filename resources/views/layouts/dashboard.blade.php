<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard') - KOSTPRO</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
    @stack('styles')
    @vite(['resources/js/app.js'])
</head>
<body class="app">

    @php
        $namaUser = auth()->user()?->name ?? 'Pemilik Kost';
        $inisialUser = mb_strtoupper(mb_substr(trim($namaUser), 0, 1)) ?: 'P';
        $subLabelUser = strcasecmp(trim($namaUser), 'Pemilik Kost') === 0
            ? (auth()->user()?->email ?? 'Admin Properti')
            : 'Pemilik Kost';
    @endphp

    <!-- Banner Peringatan Koneksi Terputus (Global) -->
    <div id="offline-banner" class="offline-banner" style="display: none; background: #fee2e2; color: #991b1b; padding: 10px 16px; text-align: center; font-weight: 600; position: sticky; top: 0; z-index: 9999;">
        Koneksi terputus. Menunggu jaringan kembali...
    </div>

    <!-- Sprite ikon -->
    <svg width="0" height="0" style="position:absolute" aria-hidden="true">
        <symbol id="i-chart" viewBox="0 0 24 24"><path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/></symbol>
        <symbol id="i-home" viewBox="0 0 24 24"><path d="M4 11l8-7 8 7v9H4zM10 20v-6h4v6"/></symbol>
        <symbol id="i-menu" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></symbol>
        <symbol id="i-x" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6 6 18"/></symbol>
        <symbol id="i-grid" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></symbol>
        <symbol id="i-receipt" viewBox="0 0 24 24"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2zM9 8h6M9 12h6"/></symbol>
        <symbol id="i-report" viewBox="0 0 24 24"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M9 17v-3M12 17v-5M15 17v-2"/></symbol>
        <symbol id="i-tools" viewBox="0 0 24 24"><path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.7 2.7-2.3-.7-.7-2.3z"/></symbol>
        <symbol id="i-idcard" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="11" r="2"/><path d="M6 16c.5-2 5.5-2 6 0M14 10h4M14 14h4"/></symbol>
        <symbol id="i-gear" viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33h.08a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82v.08a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></symbol>
        <symbol id="i-settings" viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33h.08a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82v.08a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></symbol>
        <symbol id="i-sliders" viewBox="0 0 24 24"><path d="M4 21v-7M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3M1 14h6M9 8h6M17 16h6"/></symbol>
        <symbol id="i-building" viewBox="0 0 24 24"><rect x="5" y="3" width="14" height="18" rx="1"/><path d="M9 7h2M13 7h2M9 11h2M13 11h2M9 15h2M13 15h2"/></symbol>
        <symbol id="i-door" viewBox="0 0 24 24"><path d="M6 21V4a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v17M3 21h18M14 12v1"/></symbol>
        <symbol id="i-key" viewBox="0 0 24 24"><circle cx="8" cy="15" r="4"/><path d="m11 12 9-9M16 8l3 3"/></symbol>
        <symbol id="i-clip" viewBox="0 0 24 24"><rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 3h6v3H9zM9 12h6M9 16h6"/></symbol>
        <symbol id="i-bell" viewBox="0 0 24 24"><path d="M6 16v-5a6 6 0 0 1 12 0v5l2 2H4zM10 21h4"/></symbol>
        <symbol id="i-pin" viewBox="0 0 24 24"><path d="M12 21s7-6 7-11a7 7 0 0 0-14 0c0 5 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/></symbol>
        <symbol id="i-chev" viewBox="0 0 24 24"><path d="m7 9 5 5 5-5"/></symbol>
        <symbol id="i-check" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/></symbol>
        <symbol id="i-userplus" viewBox="0 0 24 24"><circle cx="9" cy="8" r="4"/><path d="M2 21c0-4 3-6 7-6s7 2 7 6M19 8v6M16 11h6"/></symbol>
        <symbol id="i-snow" viewBox="0 0 24 24"><path d="M12 3v18M4 7.5l16 9M20 7.5l-16 9"/></symbol>
        <symbol id="i-shower" viewBox="0 0 24 24"><path d="M5 13a7 7 0 0 1 14 0zM8 17v2M12 17v2M16 17v2"/></symbol>
        <symbol id="i-plus" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></symbol>
        <symbol id="i-logout" viewBox="0 0 24 24"><path d="M15 4h4v16h-4M10 8l-4 4 4 4M6 12h10"/></symbol>
        <symbol id="i-filter" viewBox="0 0 24 24"><path d="M3 4h18l-7 8v8l-4-2v-6L3 4z"/></symbol>
        <symbol id="i-trash" viewBox="0 0 24 24"><path d="M3 6h18M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></symbol>
    </svg>

    <div class="shell" id="shell">

        <!-- ========== SIDEBAR (drawer di mobile) ========== -->
        <aside class="sidebar" id="sidebar" aria-label="Menu utama">
            <div class="brand">
                <span class="brand-logo"><svg class="i" aria-hidden="true"><use href="#i-home"/></svg></span>
                <span class="brand-text"><b>KOSTPRO</b><small>MANAJEMEN KOST</small></span>
                <button type="button" class="icon-btn sidebar-close" id="sidebar-close" aria-label="Tutup menu"><svg class="i" aria-hidden="true"><use href="#i-x"/></svg></button>
            </div>

            <a href="{{ route('pengaturan-sewa.index', ['tab' => 'profil']) }}" class="kost-switch">
                <svg class="i" aria-hidden="true"><use href="#i-building"/></svg>
                <span><b>{{ $profilKost->nama_kost ?? 'KOSTPRO' }}</b><small>{{ $jumlahKamarAktif ?? 0 }} Kamar Aktif</small></span>
            </a>

            <p class="nav-label">OPERASIONAL KOST</p>
            <nav class="nav" aria-label="Operasional kost">
                <a href="{{ route('dashboard') }}" class="nav-item {{ request()->routeIs('dashboard') ? 'is-active' : '' }}"><svg class="i" aria-hidden="true"><use href="#i-chart"/></svg>Dashboard</a>
                <a href="{{ route('denah') }}" class="nav-item {{ request()->routeIs('denah') ? 'is-active' : '' }}"><svg class="i" aria-hidden="true"><use href="#i-grid"/></svg>Denah &amp; Status Kamar</a>
                <a href="{{ route('penghuni') }}" class="nav-item {{ request()->routeIs('penghuni') ? 'is-active' : '' }}"><svg class="i" aria-hidden="true"><use href="#i-idcard"/></svg>Data Penyewa &amp; Arsip</a>
            </nav>

            <p class="nav-label">KEUANGAN &amp; LAYANAN</p>
            <nav class="nav" aria-label="Keuangan dan layanan">
                <a href="{{ route('pembayaran') }}" class="nav-item {{ request()->routeIs('pembayaran') ? 'is-active' : '' }}"><svg class="i" aria-hidden="true"><use href="#i-receipt"/></svg>Pembayaran &amp; Tagihan</a>
                <a href="{{ route('laporan.index') }}" class="nav-item {{ request()->routeIs('laporan.*') ? 'is-active' : '' }}"><svg class="i" aria-hidden="true"><use href="#i-report"/></svg>Laporan Keuangan</a>
                <a href="{{ route('komplain') }}" class="nav-item {{ request()->routeIs('komplain') ? 'is-active' : '' }}"><svg class="i" aria-hidden="true"><use href="#i-tools"/></svg>Komplain &amp; Kerusakan</a>
            </nav>

            <p class="nav-label">SISTEM</p>
            <nav class="nav" aria-label="Sistem">
                <a href="{{ route('pengaturan-sewa.index') }}" class="nav-item {{ request()->routeIs('pengaturan-sewa.*') ? 'is-active' : '' }}"><svg class="i" aria-hidden="true"><use href="#i-settings"/></svg>Pengaturan</a>
            </nav>

            <div class="sidebar-foot">
                <form method="POST" action="{{ url('/logout') }}">
                    @csrf
                    <button type="submit" class="nav-item nav-logout"><svg class="i" aria-hidden="true"><use href="#i-logout"/></svg>Keluar</button>
                </form>
            </div>
        </aside>
        <div class="overlay" id="overlay"></div>

        <!-- ========== AREA UTAMA ========== -->
        <div class="main">
            <header class="topbar">
                <button type="button" class="icon-btn hamburger" id="hamburger" aria-label="Buka menu" aria-controls="sidebar" aria-expanded="false">
                    <svg class="i" aria-hidden="true"><use href="#i-menu"/></svg>
                </button>

                <span class="topbar-title">@yield('title', 'Dashboard')</span>

                <div class="topbar-right">
                    <!-- Dropdown Notifikasi (Alpine.js -> GET /api/notifikasi/ringkasan) -->
                    <div class="kp-menu" x-data="kpNotifikasi()" @keydown.escape.window="open = false" @click.outside="open = false">
                        <button
                            type="button"
                            class="icon-btn bell"
                            :aria-label="total > 0 ? `Notifikasi (${total} belum ditangani)` : 'Notifikasi'"
                            aria-haspopup="true"
                            :aria-expanded="open.toString()"
                            @click="toggle()"
                        >
                            <svg class="i" aria-hidden="true"><use href="#i-bell"/></svg>
                            <span
                                class="bell-badge"
                                x-show="total > 0"
                                x-cloak
                                x-text="total > 99 ? '99+' : total"
                                aria-hidden="true"
                            ></span>
                        </button>

                        <div
                            class="kp-dropdown kp-dropdown--wide kp-notif-panel"
                            role="region"
                            aria-label="Ringkasan notifikasi"
                            x-show="open"
                            x-cloak
                            x-transition:enter="kp-tr-enter"
                            x-transition:enter-start="kp-tr-enter-start"
                            x-transition:enter-end="kp-tr-enter-end"
                            x-transition:leave="kp-tr-leave"
                            x-transition:leave-start="kp-tr-leave-start"
                            x-transition:leave-end="kp-tr-leave-end"
                        >
                            <div class="kp-dropdown-head kp-notif-head">
                                <div>
                                    <b>Notifikasi Operasional</b>
                                    <small x-text="total > 0 ? `${total} hal perlu perhatian` : 'Status operasional terkini'">Status operasional terkini</small>
                                </div>
                                <span class="kp-badge kp-badge--terlambat" x-show="total > 0" x-cloak x-text="total"></span>
                            </div>

                            <!-- Loading Skeleton -->
                            <div class="kp-notif-loading" x-show="loading && !loaded" aria-busy="true">
                                <span class="kp-skeleton kp-skeleton--text"></span>
                                <span class="kp-skeleton kp-skeleton--text" style="width: 78%"></span>
                                <span class="kp-skeleton kp-skeleton--text" style="width: 64%"></span>
                            </div>

                            <!-- Empty State -->
                            <div class="kp-notif-empty" x-show="loaded && total === 0" x-cloak>
                                <span class="kp-notif-empty-ico" aria-hidden="true">
                                    <svg class="i"><use href="#i-check"/></svg>
                                </span>
                                <b>Semua aman, belum ada notifikasi baru</b>
                                <small>Tidak ada tagihan terlambat maupun komplain baru saat ini.</small>
                            </div>

                            <!-- Daftar Notifikasi Riil -->
                            <div class="kp-notif-scroll" x-show="loaded && total > 0" x-cloak>
                                <div class="kp-notif-sec" x-show="pembayaranTerlambat.count > 0">
                                    <div class="kp-notif-sec-head">
                                        <span>Kamar Terlambat Bayar</span>
                                        <span class="kp-notif-count kp-notif-count--red" x-text="pembayaranTerlambat.count"></span>
                                    </div>
                                    <template x-for="item in pembayaranTerlambat.items" :key="`late-${item.id_kamar}`">
                                        <a href="{{ route('pembayaran') }}" class="kp-notif-item kp-notif-item--late" @click="open = false">
                                            <span class="kp-notif-dot kp-notif-dot--red" aria-hidden="true"></span>
                                            <span class="kp-notif-body">
                                                <b x-text="`Kamar ${fmtKamar(item.no_kamar)} · ${item.nama_penghuni}`"></b>
                                                <small x-text="`Jatuh tempo ${fmtTanggal(item.jatuh_tempo)} · Sisa ${fmtRp(item.sisa_tagihan)}`"></small>
                                            </span>
                                        </a>
                                    </template>
                                </div>

                                <div class="kp-notif-sec" x-show="komplainBaru.count > 0">
                                    <div class="kp-notif-sec-head">
                                        <span>Komplain Baru</span>
                                        <span class="kp-notif-count kp-notif-count--blue" x-text="komplainBaru.count"></span>
                                    </div>
                                    <template x-for="item in komplainBaru.items" :key="`km-${item.id_komplain}`">
                                        <a href="{{ route('komplain') }}" class="kp-notif-item" @click="open = false">
                                            <span class="kp-notif-dot" :class="item.prioritas === 'tinggi' ? 'kp-notif-dot--red' : ''" aria-hidden="true"></span>
                                            <span class="kp-notif-body">
                                                <b x-text="`Kamar ${fmtKamar(item.no_kamar)} · ${item.judul}`"></b>
                                                <small x-text="`${labelPrioritas(item.prioritas)} · ${fmtTanggal(item.tanggal_lapor)}`"></small>
                                            </span>
                                        </a>
                                    </template>
                                </div>
                            </div>

                            <div class="kp-notif-foot">
                                <a href="{{ route('pembayaran') }}" @click="open = false">Lihat Pembayaran</a>
                                <span aria-hidden="true">&middot;</span>
                                <a href="{{ route('komplain') }}" @click="open = false">Lihat Komplain</a>
                            </div>
                        </div>
                    </div>

                    <!-- Dropdown Profil Pemilik (Alpine.js) -->
                    <div class="kp-menu" x-data="{ open: false }" @keydown.escape.window="open = false" @click.outside="open = false">
                        <button
                            type="button"
                            class="user"
                            aria-haspopup="menu"
                            :aria-expanded="open.toString()"
                            @click="open = !open"
                        >
                            <span class="user-text">
                                <b>{{ $namaUser }}</b>
                                <small>{{ $subLabelUser }}</small>
                            </span>
                            <span class="avatar" aria-hidden="true">{{ $inisialUser }}</span>
                            <svg class="kp-chev i" :class="{ 'is-open': open }" aria-hidden="true"><use href="#i-chev"/></svg>
                        </button>

                        <div
                            class="kp-dropdown"
                            role="menu"
                            aria-label="Menu akun"
                            x-show="open"
                            x-cloak
                            x-transition:enter="kp-tr-enter"
                            x-transition:enter-start="kp-tr-enter-start"
                            x-transition:enter-end="kp-tr-enter-end"
                            x-transition:leave="kp-tr-leave"
                            x-transition:leave-start="kp-tr-leave-start"
                            x-transition:leave-end="kp-tr-leave-end"
                        >
                            <div class="kp-dropdown-head">
                                <b>{{ $namaUser }}</b>
                                <small>{{ auth()->user()?->email ?? 'Pemilik Kost' }}</small>
                            </div>
                            <a href="{{ route('pengaturan-sewa.index') }}" class="kp-dropdown-item" role="menuitem" @click="open = false">
                                <svg class="i" aria-hidden="true"><use href="#i-settings"/></svg>
                                Pengaturan
                            </a>
                            <a href="{{ route('pengaturan-sewa.index', ['tab' => 'keamanan']) }}" class="kp-dropdown-item" role="menuitem" @click="open = false">
                                <svg class="i" aria-hidden="true"><use href="#i-key"/></svg>
                                Ubah Kata Sandi
                            </a>
                            <div class="kp-dropdown-sep" role="separator"></div>
                            <form method="POST" action="{{ url('/logout') }}">
                                @csrf
                                <button type="submit" class="kp-dropdown-item kp-dropdown-item--danger nav-logout" role="menuitem">
                                    <svg class="i" aria-hidden="true"><use href="#i-logout"/></svg>
                                    Keluar
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <main class="content">
                @yield('content')
            </main>
        </div>
    </div>

    <!-- Global Toast Notification Stack (Alpine $store.toast + window.KostProUI.toast) -->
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

    <script src="{{ asset('js/network-status.js') }}"></script>
    <script src="{{ asset('js/dashboard.js') }}"></script>
    @stack('scripts')
</body>
</html>
