@extends('layouts.dashboard')

@section('title', 'Laporan Keuangan')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/laporan.css') }}?v={{ filemtime(public_path('css/laporan.css')) }}">
@endpush

@php
    $ringkasan = $laporan['ringkasan'];
    $pemasukan = $laporan['rincian_pemasukan'];
    $tunggakan = $laporan['daftar_tunggakan'];
    $queryPeriode = ['bulan' => $laporan['bulan'], 'tahun' => $laporan['tahun']];
    $formatRp = fn (float|int $val) => 'Rp ' . number_format($val, 0, ',', '.');
@endphp

@section('content')
    <svg width="0" height="0" style="position:absolute" aria-hidden="true">
        <symbol id="i-download" viewBox="0 0 24 24"><path d="M12 3v12m0 0-4-4m4 4 4-4M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/></symbol>
        <symbol id="i-printer" viewBox="0 0 24 24"><path d="M6 9V4h12v5M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="7" rx="1"/></symbol>
        <symbol id="i-wallet" viewBox="0 0 24 24"><rect x="3" y="6" width="18" height="14" rx="2"/><path d="M3 10h18M16 14h2"/></symbol>
        <symbol id="i-alert" viewBox="0 0 24 24"><path d="M12 3 2 20h20zM12 10v4M12 17h.01"/></symbol>
        <symbol id="i-arrow-r" viewBox="0 0 24 24"><path d="M5 12h14m-5-5 5 5-5 5"/></symbol>
    </svg>

    <div class="lp" x-data="{ tab: 'pemasukan' }">
        <!-- Header Halaman -->
        <header class="lp-head">
            <span class="lp-tile" aria-hidden="true">
                <svg class="i"><use href="#i-report"/></svg>
            </span>
            <div class="lp-title">
                <h1>Laporan Keuangan</h1>
                <p>Rekap pemasukan terverifikasi periode <strong>{{ $laporan['periode_label'] }}</strong> dan pantauan tunggakan aktif.</p>
            </div>
        </header>

        <!-- Toolbar Filter & Export -->
        <section class="card lp-toolbar" aria-label="Filter periode dan ekspor laporan">
            <form method="GET" action="{{ route('laporan.index') }}" class="lp-filter-form">
                <div class="lp-field">
                    <label for="lp-bulan">Bulan</label>
                    <select id="lp-bulan" name="bulan" class="lp-select">
                        <option value="semua" @selected($laporan['bulan'] === 'semua')>Semua Bulan (1 Tahun)</option>
                        @foreach ($daftarBulan as $num => $namaBulan)
                            <option value="{{ $num }}" @selected((string) $laporan['bulan'] === (string) $num)>{{ $namaBulan }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="lp-field lp-field--year">
                    <label for="lp-tahun">Tahun</label>
                    <select id="lp-tahun" name="tahun" class="lp-select">
                        @foreach ($pilihanTahun as $th)
                            <option value="{{ $th }}" @selected((int) $laporan['tahun'] === (int) $th)>{{ $th }}</option>
                        @endforeach
                    </select>
                </div>

                <button type="submit" class="lp-btn lp-btn-apply">
                    <svg class="i" aria-hidden="true"><use href="#i-filter"/></svg>
                    <span>Terapkan</span>
                </button>
            </form>

            <div class="lp-export-actions">
                <a href="{{ route('laporan.export.csv', $queryPeriode) }}" class="lp-btn lp-btn-secondary">
                    <svg class="i" aria-hidden="true"><use href="#i-download"/></svg>
                    <span>Unduh CSV</span>
                </a>
                <a href="{{ route('laporan.export.pdf', $queryPeriode) }}" class="lp-btn lp-btn-primary">
                    <svg class="i" aria-hidden="true"><use href="#i-printer"/></svg>
                    <span>Unduh PDF</span>
                </a>
            </div>
        </section>

        <!-- 4 Kartu KPI -->
        <section class="lp-stats" aria-label="Ringkasan keuangan">
            <article class="card lp-stat lp-stat--green">
                <div class="lp-stat-top">
                    <span class="lp-stat-lbl">Total Pemasukan</span>
                    <span class="lp-stat-ico lp-stat-ico--green" aria-hidden="true">
                        <svg class="i"><use href="#i-wallet"/></svg>
                    </span>
                </div>
                <strong class="lp-stat-val lp-stat-val--green">{{ $formatRp($ringkasan['total_pemasukan']) }}</strong>
                <small class="lp-stat-sub">Terverifikasi &middot; {{ $laporan['periode_label'] }}</small>
            </article>

            <article class="card lp-stat">
                <div class="lp-stat-top">
                    <span class="lp-stat-lbl">Transaksi Terverifikasi</span>
                    <span class="lp-stat-ico lp-stat-ico--blue" aria-hidden="true">
                        <svg class="i"><use href="#i-check"/></svg>
                    </span>
                </div>
                <strong class="lp-stat-val">{{ $ringkasan['jumlah_transaksi'] }} <span>Transaksi</span></strong>
                <small class="lp-stat-sub">Pembayaran masuk tercatat sah</small>
            </article>

            <article class="card lp-stat {{ $ringkasan['total_tunggakan'] > 0 ? 'lp-stat--red' : 'lp-stat--green' }}">
                <div class="lp-stat-top">
                    <span class="lp-stat-lbl">Total Sisa Tagihan</span>
                    <span class="lp-stat-ico {{ $ringkasan['total_tunggakan'] > 0 ? 'lp-stat-ico--red' : 'lp-stat-ico--green' }}" aria-hidden="true">
                        <svg class="i"><use href="#i-alert"/></svg>
                    </span>
                </div>
                <strong class="lp-stat-val {{ $ringkasan['total_tunggakan'] > 0 ? 'lp-stat-val--red' : 'lp-stat-val--green' }}">
                    {{ $formatRp($ringkasan['total_tunggakan']) }}
                </strong>
                <small class="lp-stat-sub">Akumulasi tagihan aktif belum lunas</small>
            </article>

            <article class="card lp-stat {{ $ringkasan['jumlah_kamar_menunggak'] > 0 ? 'lp-stat--amber' : 'lp-stat--green' }}">
                <div class="lp-stat-top">
                    <span class="lp-stat-lbl">Kamar Menunggak</span>
                    <span class="lp-stat-ico {{ $ringkasan['jumlah_kamar_menunggak'] > 0 ? 'lp-stat-ico--amber' : 'lp-stat-ico--green' }}" aria-hidden="true">
                        <svg class="i"><use href="#i-door"/></svg>
                    </span>
                </div>
                <strong class="lp-stat-val">{{ $ringkasan['jumlah_kamar_menunggak'] }} <span>Kamar</span></strong>
                <small class="lp-stat-sub">Kamar aktif dengan sisa tagihan &gt; 0</small>
            </article>
        </section>

        <!-- Panel 2 Tab Alpine.js -->
        <section class="card lp-panel">
            <div class="lp-panel-head">
                <div class="lp-tabs" role="tablist" aria-label="Bagian laporan keuangan">
                    <button
                        type="button"
                        class="lp-tab"
                        role="tab"
                        :aria-selected="(tab === 'pemasukan').toString()"
                        @click="tab = 'pemasukan'"
                    >
                        <span>Rincian Pemasukan</span>
                        <span class="lp-tab-count">{{ count($pemasukan) }}</span>
                    </button>
                    <button
                        type="button"
                        class="lp-tab"
                        role="tab"
                        :aria-selected="(tab === 'tunggakan').toString()"
                        @click="tab = 'tunggakan'"
                    >
                        <span>Daftar Tunggakan Aktif</span>
                        <span class="lp-tab-count {{ count($tunggakan) > 0 ? 'lp-tab-count--warn' : '' }}">{{ count($tunggakan) }}</span>
                    </button>
                </div>

                <a
                    href="{{ route('pembayaran') }}"
                    class="lp-quick-link"
                    x-show="tab === 'tunggakan'"
                    x-cloak
                >
                    <span>Kelola di Pembayaran</span>
                    <svg class="i" aria-hidden="true"><use href="#i-arrow-r"/></svg>
                </a>
            </div>

            <!-- Tab 1: Rincian Pemasukan -->
            <div role="tabpanel" x-show="tab === 'pemasukan'">
                @if (count($pemasukan) > 0)
                    <div class="lp-table-wrap">
                        <table class="lp-table">
                            <thead>
                                <tr>
                                    <th class="col-no">No.</th>
                                    <th>Tanggal Bayar</th>
                                    <th>Referensi</th>
                                    <th>Penghuni</th>
                                    <th>Kamar</th>
                                    <th>Jenis</th>
                                    <th>Metode</th>
                                    <th class="ta-r">Nominal</th>
                                    <th class="ta-c">Struk</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($pemasukan as $idx => $item)
                                    <tr>
                                        <td class="col-no num">{{ $idx + 1 }}</td>
                                        <td class="num">{{ $item['tanggal_bayar_label'] }}</td>
                                        <td><code class="lp-ref">{{ $item['nomor_referensi'] }}</code></td>
                                        <td class="lp-tenant">{{ $item['nama_penghuni'] }}</td>
                                        <td>Kamar {{ $item['no_kamar'] }} <span class="lp-lt">Lt. {{ $item['lantai'] }}</span></td>
                                        <td><span class="kp-badge kp-badge--lunas">{{ $item['jenis_label'] }}</span></td>
                                        <td>{{ $item['metode_pembayaran'] }}</td>
                                        <td class="ta-r num lp-amount">{{ $formatRp($item['jumlah']) }}</td>
                                        <td class="ta-c">
                                            <a
                                                href="{{ route('pembayaran.struk', $item['id_pembayaran']) }}"
                                                target="_blank"
                                                rel="noopener"
                                                class="lp-btn-struk"
                                            >
                                                <svg class="i" aria-hidden="true"><use href="#i-printer"/></svg>
                                                <span>Struk PDF</span>
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr class="lp-total-row">
                                    <td colspan="7">Total Pemasukan Terverifikasi ({{ count($pemasukan) }} transaksi)</td>
                                    <td class="ta-r num">{{ $formatRp($ringkasan['total_pemasukan']) }}</td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                @else
                    <div class="lp-empty-wrap">
                        <div class="kp-empty">
                            <span class="kp-empty-ico" aria-hidden="true">
                                <svg class="i"><use href="#i-report"/></svg>
                            </span>
                            <b class="kp-empty-title">Belum ada pemasukan terverifikasi</b>
                            <p class="kp-empty-desc">
                                Tidak ditemukan transaksi pembayaran berstatus terverifikasi pada periode <strong>{{ $laporan['periode_label'] }}</strong>. Coba pilih bulan atau tahun lain.
                            </p>
                            <div class="kp-empty-actions">
                                <a href="{{ route('pembayaran') }}" class="lp-btn lp-btn-secondary">Buka Pembayaran &amp; Tagihan</a>
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            <!-- Tab 2: Daftar Tunggakan Aktif -->
            <div role="tabpanel" x-show="tab === 'tunggakan'" x-cloak>
                @if (count($tunggakan) > 0)
                    <div class="lp-table-wrap">
                        <table class="lp-table">
                            <thead>
                                <tr>
                                    <th class="col-no">No.</th>
                                    <th>Kamar</th>
                                    <th>Penghuni</th>
                                    <th>Jatuh Tempo</th>
                                    <th class="ta-c">Status</th>
                                    <th class="ta-r">Sisa Tagihan</th>
                                    <th class="ta-c">Tindak Lanjut</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($tunggakan as $idx => $row)
                                    <tr>
                                        <td class="col-no num">{{ $idx + 1 }}</td>
                                        <td>
                                            <strong>Kamar {{ $row['no_kamar'] }}</strong>
                                            <span class="lp-lt">Lt. {{ $row['lantai'] }}</span>
                                        </td>
                                        <td class="lp-tenant">{{ $row['nama_penghuni'] }}</td>
                                        <td class="num">{{ $row['jatuh_tempo_label'] }}</td>
                                        <td class="ta-c">
                                            <span class="kp-badge {{ $row['status'] === 'terlambat' ? 'kp-badge--terlambat' : 'kp-badge--belum-lunas' }}">
                                                {{ $row['status_label'] }}
                                            </span>
                                        </td>
                                        <td class="ta-r num lp-amount lp-amount--due">{{ $formatRp($row['sisa_tagihan']) }}</td>
                                        <td class="ta-c">
                                            <a href="{{ route('pembayaran') }}" class="lp-btn-struk">
                                                <span>Catat Bayar</span>
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr class="lp-total-row lp-total-row--due">
                                    <td colspan="5">Total Sisa Tagihan Aktif ({{ count($tunggakan) }} kamar)</td>
                                    <td class="ta-r num">{{ $formatRp($ringkasan['total_tunggakan']) }}</td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                @else
                    <div class="lp-empty-wrap">
                        <div class="kp-empty">
                            <span class="kp-empty-ico" aria-hidden="true">
                                <svg class="i"><use href="#i-check"/></svg>
                            </span>
                            <b class="kp-empty-title">Semua tagihan aktif dalam kondisi lunas</b>
                            <p class="kp-empty-desc">
                                Saat ini tidak ada kamar berpenghuni aktif yang memiliki sisa tagihan tertunggak.
                            </p>
                        </div>
                    </div>
                @endif
            </div>
        </section>
    </div>
@endsection
