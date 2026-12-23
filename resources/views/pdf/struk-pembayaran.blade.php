@php
    $penghunian = $detail['penghunian'] ?? [];
    $penghuni = $penghunian['penghuni'] ?? [];
    $kamar = $penghunian['kamar'] ?? [];
    $kos = $kamar['kos'] ?? [];

    $namaKost = $kos['nama_kost'] ?? 'KOSTPRO';
    $alamatKost = $kos['alamat'] ?? null;

    $noKamarRaw = $kamar['no_kamar'] ?? null;
    $noKamar = $noKamarRaw !== null && ctype_digit((string) $noKamarRaw)
        ? str_pad((string) $noKamarRaw, 2, '0', STR_PAD_LEFT)
        : ($noKamarRaw ?? '-');
    $lantai = $kamar['lantai'] ?? (is_numeric($noKamarRaw) && ((int) $noKamarRaw <= 9 || (int) $noKamarRaw === 21) ? 1 : 2);

    $bulanId = \App\Services\LaporanKeuanganService::BULAN_INDONESIA;

    $formatRp = fn (float|int|string|null $val) => 'Rp ' . number_format((float) ($val ?? 0), 0, ',', '.');

    $formatTanggalId = function (?string $val) use ($bulanId): string {
        if (!$val) {
            return '-';
        }
        $dt = \Carbon\Carbon::parse($val);
        return $dt->day . ' ' . ($bulanId[$dt->month] ?? $dt->format('F')) . ' ' . $dt->year;
    };

    $formatTanggalWaktuId = function (\Carbon\Carbon $dt) use ($bulanId): string {
        return $dt->day . ' ' . ($bulanId[$dt->month] ?? $dt->format('F')) . ' ' . $dt->year . ', ' . $dt->format('H:i') . ' WIB';
    };

    $formatMetode = function (?string $val): string {
        $clean = trim((string) preg_replace('/^DP\s*-\s*/i', '', (string) ($val ?? '')));
        if ($clean === '' || $clean === '-') {
            return '-';
        }
        $low = strtolower($clean);
        return match ($low) {
            'qris' => 'QRIS',
            'va', 'virtual account' => 'Virtual Account',
            'e-wallet', 'ewallet' => 'E-Wallet',
            default => ucwords($low),
        };
    };

    $enToIdMonths = [
        'January' => 'Januari', 'February' => 'Februari', 'March' => 'Maret',
        'April' => 'April', 'May' => 'Mei', 'June' => 'Juni',
        'July' => 'Juli', 'August' => 'Agustus', 'September' => 'September',
        'October' => 'Oktober', 'November' => 'November', 'December' => 'Desember',
    ];
    $periodeLabel = strtr((string) ($detail['periode_label'] ?? '-'), $enToIdMonths);

    $jenisLabelMap = [
        'dp' => 'DP (Uang Muka)',
        'cicilan' => 'Cicilan',
        'pelunasan' => 'Pelunasan',
    ];

    $nominal = (float) ($detail['jumlah'] ?? 0);
    $teksTerbilang = $terbilang ?? \App\Support\Terbilang::rupiah($nominal);

    $ringkasan = $detail['ringkasan_tagihan'] ?? [];
    $sisaTagihan = (float) ($ringkasan['sisa_tagihan'] ?? 0);
    $statusKey = (string) ($detail['status'] ?? 'terverifikasi');
    $statusLabel = match ($statusKey) {
        'terverifikasi' => 'Terverifikasi',
        'menunggu_verifikasi' => 'Menunggu Verifikasi',
        'ditolak' => 'Ditolak',
        default => ucfirst($statusKey),
    };

    $jenisPembayaran = $jenisLabelMap[$detail['jenis_pembayaran'] ?? ''] ?? ucfirst((string) ($detail['jenis_pembayaran'] ?? '-'));
    $skemaSewa = !empty($penghunian['skema_sewa']) ? ucfirst((string) $penghunian['skema_sewa']) : '-';
    $metode = $formatMetode($detail['metode_pembayaran'] ?? null);
    $nomorStruk = $detail['nomor_referensi'] ?? ('KP-' . str_pad((string) ($detail['id_pembayaran'] ?? 0), 5, '0', STR_PAD_LEFT));
    $tanggalBayarId = $formatTanggalId($detail['tanggal_bayar'] ?? null);
    $tanggalTtd = $tanggalBayarId !== '-' ? $tanggalBayarId : $formatTanggalId($tanggalCetak->toDateString());

    $kota = \App\Support\Terbilang::ekstrakKota($alamatKost);
    $tempatTanggal = $kota ? ($kota . ', ' . $tanggalTtd) : $tanggalTtd;
    $pengelola = $namaPemilik ?? 'Pengelola / Pemilik Kost';
    $perluMaterai = $nominal > 5000000;

    $isRangkaian = !empty($detail['is_rangkaian_awal']) && !empty($detail['rangkaian_pembayaran']);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kuitansi Pembayaran {{ $nomorStruk }} - {{ $namaKost }}</title>
    <style>
        @page { margin: 40px 44px 46px; }
        * { box-sizing: border-box; }
        body {
            font-family: DejaVu Sans, Helvetica, Arial, sans-serif;
            font-size: 9.8pt;
            line-height: 1.5;
            color: #111111;
            background: #FFFFFF;
            margin: 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }

        /* Kop Kuitansi Bergaris Ganda Hitam */
        .kop-tbl td {
            vertical-align: top;
            padding-bottom: 10px;
        }
        .kop-wrap {
            border-bottom: 2px solid #000000;
        }
        .kop-subline {
            height: 2px;
            border-bottom: 0.75px solid #000000;
            margin-bottom: 20px;
        }
        .kop-nama {
            font-size: 13.5pt;
            font-weight: bold;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: #111111;
            margin: 0 0 3px 0;
        }
        .kop-alamat {
            font-size: 8.8pt;
            color: #444444;
            margin: 0;
        }
        .kop-right {
            text-align: right;
        }
        .doc-title {
            font-size: 12.5pt;
            font-weight: bold;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #111111;
            margin: 0 0 4px 0;
        }
        .doc-meta {
            font-size: 9pt;
            color: #111111;
            margin: 1px 0;
        }

        /* Isi Kuitansi Klasik Key-Value */
        .kv-tbl td {
            padding: 6px 4px;
            vertical-align: top;
            font-size: 9.8pt;
        }
        .kv-lbl {
            width: 24%;
            color: #111111;
            white-space: nowrap;
        }
        .kv-sep {
            width: 3%;
            text-align: center;
        }
        .kv-val {
            width: 73%;
            color: #111111;
            border-bottom: 0.5px dotted #777777;
        }
        .terbilang-val {
            font-style: italic;
            font-weight: bold;
            background: #F5F5F5;
            border-bottom: 0.75px solid #000000;
            padding: 6px 8px;
        }

        /* Tabel Rincian / Ledger DP -> Lunas */
        .sec-title {
            font-size: 9pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #111111;
            margin: 22px 0 7px 0;
        }
        .acc-tbl {
            border-top: 1px solid #000000;
            border-bottom: 1px solid #000000;
        }
        .acc-tbl th {
            background: #F2F2F2;
            color: #111111;
            font-size: 8.4pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            text-align: left;
            padding: 6px 7px;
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
        .acc-tbl tr.is-current td {
            font-weight: bold;
            background: #F7F7F7;
        }
        .acc-tbl tr.total-row td {
            font-weight: bold;
            background: #F2F2F2;
            border-top: 1px solid #000000;
            border-bottom: 3px double #000000;
            padding: 7px;
        }
        .num {
            text-align: right;
            white-space: nowrap;
        }
        .nowrap {
            white-space: nowrap;
        }

        /* Blok Bawah Klasik Kuitansi (2 Kolom) */
        .bottom-wrap {
            margin-top: 26px;
            page-break-inside: avoid;
        }
        .bottom-tbl td {
            vertical-align: top;
        }
        .amount-col {
            width: 54%;
            padding-right: 20px;
        }
        .amount-box {
            display: inline-block;
            min-width: 240px;
            padding: 10px 16px;
            border: 1.5px solid #000000;
            background: #F5F5F5;
            font-size: 11.5pt;
            font-weight: bold;
            color: #111111;
            white-space: nowrap;
        }
        .sisa-note {
            margin: 8px 0 0 0;
            font-size: 8.8pt;
            color: #444444;
        }
        .sisa-note strong {
            color: #111111;
        }

        .sign-col {
            width: 46%;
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
            height: 58px;
            padding-top: 14px;
        }
        .materai-box {
            display: inline-block;
            padding: 4px 10px;
            border: 0.75px dashed #555555;
            font-size: 7.8pt;
            color: #444444;
        }
        .sign-name {
            display: inline-block;
            min-width: 165px;
            padding-top: 3px;
            border-top: 0.75px solid #000000;
            font-weight: bold;
        }

        .doc-footer {
            margin-top: 28px;
            padding-top: 8px;
            border-top: 0.75px solid #999999;
            font-size: 8pt;
            color: #444444;
        }
    </style>
</head>
<body>
    <!-- Kop Kuitansi -->
    <div class="kop-wrap">
        <table class="kop-tbl">
            <tr>
                <td style="width: 56%; padding-right: 12px;">
                    <p class="kop-nama">{{ strtoupper($namaKost) }}</p>
                    @if (!empty($alamatKost))
                        <p class="kop-alamat">{{ $alamatKost }}</p>
                    @endif
                </td>
                <td class="kop-right" style="width: 44%;">
                    <p class="doc-title">KUITANSI PEMBAYARAN</p>
                    <p class="doc-meta">No. <strong>{{ $nomorStruk }}</strong></p>
                    <p class="doc-meta">Tanggal: <strong>{{ $tanggalBayarId }}</strong></p>
                </td>
            </tr>
        </table>
    </div>
    <div class="kop-subline"></div>

    <!-- Isi Kuitansi Klasik -->
    <table class="kv-tbl">
        <tr>
            <td class="kv-lbl">Telah terima dari</td>
            <td class="kv-sep">:</td>
            <td class="kv-val">
                <strong>{{ $penghuni['nama_penghuni'] ?? '-' }}</strong>
                (Kamar {{ $noKamar }}, Lantai {{ $lantai }})
            </td>
        </tr>
        <tr>
            <td class="kv-lbl">Uang sejumlah</td>
            <td class="kv-sep">:</td>
            <td class="kv-val terbilang-val"># {{ $teksTerbilang }} #</td>
        </tr>
        <tr>
            <td class="kv-lbl">Untuk pembayaran</td>
            <td class="kv-sep">:</td>
            <td class="kv-val">
                Sewa Kamar {{ $noKamar }} ({{ $skemaSewa }} &mdash; Periode {{ $periodeLabel }}, {{ $jenisPembayaran }})
            </td>
        </tr>
        <tr>
            <td class="kv-lbl">Metode / Status</td>
            <td class="kv-sep">:</td>
            <td class="kv-val">{{ $metode }} &mdash; {{ $statusLabel }}</td>
        </tr>
    </table>

    <!-- Tabel Riwayat DP -> Lunas (Hanya bila is_rangkaian_awal === true) -->
    @if ($isRangkaian)
        <p class="sec-title">Rincian Riwayat Pembayaran Periode Ini (DP hingga Lunas)</p>
        <table class="acc-tbl">
            <thead>
                <tr>
                    <th style="width: 22%;">Tanggal</th>
                    <th style="width: 31%;">Tahap Pembayaran</th>
                    <th style="width: 14%;">Metode</th>
                    <th style="width: 14%;">Status</th>
                    <th class="num" style="width: 19%;">Nominal</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($detail['rangkaian_pembayaran'] as $step)
                    @php
                        $stepJenis = $jenisLabelMap[$step['jenis_pembayaran'] ?? ''] ?? ucfirst((string) ($step['jenis_pembayaran'] ?? '-'));
                        $stepMetode = $formatMetode($step['metode_pembayaran'] ?? null);
                        $stepStatus = match ($step['status'] ?? '') {
                            'terverifikasi' => 'Terverifikasi',
                            'menunggu_verifikasi' => 'Menunggu',
                            'ditolak' => 'Ditolak',
                            default => ucfirst((string) ($step['status'] ?? '-')),
                        };
                    @endphp
                    <tr class="{{ !empty($step['is_current']) ? 'is-current' : '' }}">
                        <td class="nowrap">{{ $formatTanggalId($step['tanggal_bayar'] ?? null) }}</td>
                        <td>
                            {{ $stepJenis }}@if (!empty($step['is_current'])) (Kuitansi ini)@endif
                        </td>
                        <td class="nowrap">{{ $stepMetode }}</td>
                        <td class="nowrap">{{ $stepStatus }}</td>
                        <td class="num">{{ $formatRp($step['jumlah'] ?? 0) }}</td>
                    </tr>
                @endforeach
                <tr class="total-row">
                    <td colspan="4">TOTAL TERBAYAR PERIODE INI</td>
                    <td class="num">{{ $formatRp($ringkasan['jumlah_terbayar'] ?? $nominal) }}</td>
                </tr>
            </tbody>
        </table>
    @endif

    <!-- Blok Bawah Klasik Kuitansi (2 Kolom) -->
    <div class="bottom-wrap">
        <table class="bottom-tbl">
            <tr>
                <td class="amount-col">
                    <div class="amount-box">Jumlah : {{ $formatRp($nominal) }}</div>
                    @if ($sisaTagihan > 0)
                        <p class="sisa-note">
                            Total Tagihan: {{ $formatRp($ringkasan['jumlah_tagihan'] ?? $nominal) }} &middot;
                            Sisa Tagihan: <strong>{{ $formatRp($sisaTagihan) }}</strong>
                        </p>
                    @elseif ((float) ($ringkasan['jumlah_tagihan'] ?? 0) > 0)
                        <p class="sisa-note">Status Tagihan Periode Ini: <strong>Lunas</strong></p>
                    @endif
                </td>
                <td class="sign-col">
                    <p class="sign-place">{{ $tempatTanggal }}</p>
                    <p class="sign-role">Penerima / Pengelola,</p>
                    <div class="sign-space">
                        @if ($perluMaterai)
                            <span class="materai-box">[Materai Rp 10.000]</span>
                        @endif
                    </div>
                    <span class="sign-name">{{ $pengelola }}</span>
                </td>
            </tr>
        </table>
    </div>

    <!-- Catatan Kaki -->
    <div class="doc-footer">
        Dicetak otomatis dari sistem KOSTPRO pada {{ $formatTanggalWaktuId($tanggalCetak) }} &middot; Referensi: {{ $nomorStruk }}.
    </div>
</body>
</html>
