@php
    $bulanId = \App\Services\LaporanKeuanganService::BULAN_INDONESIA;
    $ringkasan = $laporan['ringkasan'] ?? [];
    $pemasukan = $laporan['rincian_pemasukan'] ?? [];
    $tunggakan = $laporan['daftar_tunggakan'] ?? [];

    $formatRp = fn (float|int|string|null $val) => 'Rp ' . number_format((float) ($val ?? 0), 0, ',', '.');

    $tanggalCetakPendek = $tanggalCetak->day
        . ' ' . ($bulanId[$tanggalCetak->month] ?? $tanggalCetak->format('F'))
        . ' ' . $tanggalCetak->year;
    $tanggalCetakLengkap = $tanggalCetakPendek . ', ' . $tanggalCetak->format('H:i') . ' WIB';

    $kota = $kotaKost ?? \App\Support\Terbilang::ekstrakKota($alamatKost ?? null);
    $tempatTanggal = $kota ? ($kota . ', ' . $tanggalCetakPendek) : $tanggalCetakPendek;
    $pengelola = $namaPemilik ?? 'Pemilik Kost';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Keuangan {{ $laporan['periode_label'] }} - {{ $namaKost }}</title>
    <style>
        @page { margin: 40px 42px 46px; }
        * { box-sizing: border-box; }
        body {
            font-family: DejaVu Sans, Helvetica, Arial, sans-serif;
            font-size: 9.5pt;
            line-height: 1.45;
            color: #111111;
            background: #FFFFFF;
            margin: 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }

        /* Kop Laporan Rata Tengah Klasik */
        .kop {
            text-align: center;
            padding-bottom: 10px;
            border-bottom: 2px solid #000000;
        }
        .kop-subline {
            height: 2px;
            border-bottom: 0.75px solid #000000;
            margin-bottom: 16px;
        }
        .kop-nama {
            font-size: 14pt;
            font-weight: bold;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            color: #111111;
            margin: 0 0 3px 0;
        }
        .kop-alamat {
            font-size: 9pt;
            color: #444444;
            margin: 0;
        }
        .doc-heading {
            text-align: center;
            margin: 0 0 18px 0;
        }
        .doc-title {
            font-size: 12pt;
            font-weight: bold;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #111111;
            margin: 0 0 3px 0;
        }
        .doc-period {
            font-size: 9.5pt;
            color: #444444;
            margin: 0;
        }

        /* Judul Bagian */
        .sec-title {
            font-size: 9.5pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #111111;
            margin: 18px 0 7px 0;
        }
        .sec-title--first {
            margin-top: 0;
        }

        /* Tabel Akuntansi Monokrom */
        .acc-tbl {
            border-top: 1px solid #000000;
            border-bottom: 1px solid #000000;
        }
        .acc-tbl th {
            background: #F2F2F2;
            color: #111111;
            font-size: 8.5pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            text-align: left;
            padding: 7px 7px;
            border-top: 1px solid #000000;
            border-bottom: 1px solid #000000;
            border-left: 0.5px solid #999999;
            border-right: 0.5px solid #999999;
        }
        .acc-tbl th:first-child { border-left: 1px solid #000000; }
        .acc-tbl th:last-child { border-right: 1px solid #000000; }
        .acc-tbl td {
            font-size: 9pt;
            color: #111111;
            padding: 6px 7px;
            border-bottom: 0.5px solid #999999;
            border-left: 0.5px solid #999999;
            border-right: 0.5px solid #999999;
            vertical-align: top;
        }
        .acc-tbl td:first-child { border-left: 1px solid #000000; }
        .acc-tbl td:last-child { border-right: 1px solid #000000; }

        .acc-tbl tr.total-row td {
            font-weight: bold;
            background: #F2F2F2;
            color: #111111;
            padding: 7px 7px;
            border-top: 1px solid #000000;
            border-bottom: 3px double #000000;
        }

        .num {
            text-align: right;
            white-space: nowrap;
        }
        .center {
            text-align: center;
        }
        .nowrap {
            white-space: nowrap;
        }
        .mono {
            font-family: DejaVu Sans Mono, monospace;
            font-size: 8.4pt;
            white-space: nowrap;
        }

        .empty-note {
            border: 0.75px solid #999999;
            padding: 10px 12px;
            font-size: 9pt;
            font-style: italic;
            color: #444444;
            text-align: center;
        }

        /* Blok Pengesahan & Catatan Kaki */
        .sign-wrap {
            margin-top: 28px;
            page-break-inside: avoid;
        }
        .sign-tbl td {
            vertical-align: bottom;
        }
        .foot-note {
            font-size: 8pt;
            color: #444444;
            line-height: 1.45;
        }
        .sign-col {
            width: 38%;
            text-align: center;
            font-size: 9.2pt;
            color: #111111;
        }
        .sign-place {
            margin: 0 0 2px 0;
        }
        .sign-role {
            margin: 0;
        }
        .sign-space {
            height: 56px;
        }
        .sign-name {
            display: inline-block;
            min-width: 150px;
            padding-top: 3px;
            border-top: 0.75px solid #000000;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <!-- Kop Laporan -->
    <div class="kop">
        <p class="kop-nama">{{ strtoupper($namaKost) }}</p>
        @if (!empty($alamatKost))
            <p class="kop-alamat">{{ $alamatKost }}</p>
        @endif
    </div>
    <div class="kop-subline"></div>

    <div class="doc-heading">
        <p class="doc-title">LAPORAN KEUANGAN</p>
        <p class="doc-period">Periode: {{ $laporan['periode_label'] }}</p>
    </div>

    <!-- Bagian I — Ikhtisar Keuangan -->
    <p class="sec-title sec-title--first">I. Ikhtisar Keuangan</p>
    <table class="acc-tbl">
        <thead>
            <tr>
                <th style="width: 68%;">Uraian</th>
                <th class="num" style="width: 32%;">Jumlah</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Total Pemasukan Terverifikasi</td>
                <td class="num"><strong>{{ $formatRp($ringkasan['total_pemasukan'] ?? 0) }}</strong></td>
            </tr>
            <tr>
                <td>Jumlah Transaksi Terverifikasi</td>
                <td class="num">{{ $ringkasan['jumlah_transaksi'] ?? 0 }} Transaksi</td>
            </tr>
            <tr>
                <td>Total Sisa Tagihan Aktif</td>
                <td class="num"><strong>{{ $formatRp($ringkasan['total_tunggakan'] ?? 0) }}</strong></td>
            </tr>
            <tr>
                <td>Jumlah Kamar Menunggak</td>
                <td class="num">{{ $ringkasan['jumlah_kamar_menunggak'] ?? 0 }} Kamar</td>
            </tr>
        </tbody>
    </table>

    <!-- Bagian II — Rincian Pemasukan Terverifikasi -->
    <p class="sec-title">II. Rincian Pemasukan Terverifikasi</p>
    @if (count($pemasukan) > 0)
        <table class="acc-tbl">
            <thead>
                <tr>
                    <th class="center" style="width: 5%;">No</th>
                    <th style="width: 17%;">Tanggal</th>
                    <th style="width: 12%;">Referensi</th>
                    <th style="width: 22%;">Nama Penghuni</th>
                    <th style="width: 12%;">Kamar</th>
                    <th style="width: 10%;">Jenis</th>
                    <th style="width: 9%;">Metode</th>
                    <th class="num" style="width: 13%;">Nominal</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($pemasukan as $idx => $item)
                    <tr>
                        <td class="center nowrap">{{ $idx + 1 }}</td>
                        <td class="nowrap">{{ $item['tanggal_bayar_label'] }}</td>
                        <td class="mono">{{ $item['nomor_referensi'] }}</td>
                        <td>{{ $item['nama_penghuni'] }}</td>
                        <td class="nowrap">{{ $item['no_kamar'] }} (Lt. {{ $item['lantai'] }})</td>
                        <td class="nowrap">{{ $item['jenis_label'] }}</td>
                        <td class="nowrap">{{ $item['metode_pembayaran'] }}</td>
                        <td class="num">{{ $formatRp($item['jumlah']) }}</td>
                    </tr>
                @endforeach
                <tr class="total-row">
                    <td colspan="7">TOTAL PEMASUKAN</td>
                    <td class="num">{{ $formatRp($ringkasan['total_pemasukan'] ?? 0) }}</td>
                </tr>
            </tbody>
        </table>
    @else
        <div class="empty-note">Belum ada transaksi pemasukan terverifikasi pada periode {{ $laporan['periode_label'] }}.</div>
    @endif

    <!-- Bagian III — Daftar Tunggakan Aktif -->
    <p class="sec-title">III. Daftar Tunggakan Aktif</p>
    @if (count($tunggakan) > 0)
        <table class="acc-tbl">
            <thead>
                <tr>
                    <th class="center" style="width: 6%;">No</th>
                    <th style="width: 15%;">Kamar</th>
                    <th style="width: 31%;">Nama Penghuni</th>
                    <th style="width: 18%;">Jatuh Tempo</th>
                    <th style="width: 14%;">Status</th>
                    <th class="num" style="width: 16%;">Sisa Tagihan</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($tunggakan as $idx => $row)
                    <tr>
                        <td class="center nowrap">{{ $idx + 1 }}</td>
                        <td class="nowrap">{{ $row['no_kamar'] }} (Lt. {{ $row['lantai'] }})</td>
                        <td>{{ $row['nama_penghuni'] }}</td>
                        <td class="nowrap">{{ $row['jatuh_tempo_label'] }}</td>
                        <td class="nowrap">{{ $row['status_label'] }}</td>
                        <td class="num">{{ $formatRp($row['sisa_tagihan']) }}</td>
                    </tr>
                @endforeach
                <tr class="total-row">
                    <td colspan="5">TOTAL SISA TAGIHAN</td>
                    <td class="num">{{ $formatRp($ringkasan['total_tunggakan'] ?? 0) }}</td>
                </tr>
            </tbody>
        </table>
    @else
        <div class="empty-note">Tidak ada kamar aktif yang memiliki sisa tagihan pada saat laporan ini dicetak.</div>
    @endif

    <!-- Blok Pengesahan & Catatan Kaki -->
    <div class="sign-wrap">
        <table class="sign-tbl">
            <tr>
                <td style="width: 62%; padding-right: 20px;">
                    <p class="foot-note">
                        Dicetak otomatis dari sistem KOSTPRO pada {{ $tanggalCetakLengkap }}.<br>
                        Pemasukan yang dicatat hanya mencakup pembayaran berstatus Terverifikasi.
                    </p>
                </td>
                <td class="sign-col">
                    <p class="sign-place">{{ $tempatTanggal }}</p>
                    <p class="sign-role">Pengelola / Pemilik Kost,</p>
                    <div class="sign-space"></div>
                    <span class="sign-name">{{ $pengelola }}</span>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
