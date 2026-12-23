@php
    $penghunian = $detail['penghunian'] ?? [];
    $penghuni = $penghunian['penghuni'] ?? [];
    $kamar = $penghunian['kamar'] ?? [];
    $kos = $kamar['kos'] ?? [];

    $namaKost = $kos['nama_kost'] ?? 'Manajemen Properti Kost';
    $alamatKost = $kos['alamat'] ?? null;

    $noKamarRaw = $kamar['no_kamar'] ?? null;
    $noKamar = $noKamarRaw !== null && ctype_digit((string) $noKamarRaw)
        ? str_pad((string) $noKamarRaw, 2, '0', STR_PAD_LEFT)
        : ($noKamarRaw ?? '-');
    $lantai = $kamar['lantai'] ?? (is_numeric($noKamarRaw) && ((int) $noKamarRaw <= 9 || (int) $noKamarRaw === 21) ? 1 : 2);

    $bulanId = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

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

    $ringkasan = $detail['ringkasan_tagihan'] ?? [];
    $sisaTagihan = (float) ($ringkasan['sisa_tagihan'] ?? 0);
    $statusKey = (string) ($detail['status'] ?? 'terverifikasi');

    if ($statusKey === 'terverifikasi' && $sisaTagihan <= 0 && (float) ($ringkasan['jumlah_tagihan'] ?? 0) > 0) {
        $statusStamp = ['label' => 'TERVERIFIKASI · LUNAS', 'color' => '#005137', 'border' => '#006948', 'bg' => '#F0FAF4'];
    } elseif ($statusKey === 'terverifikasi') {
        $statusStamp = ['label' => 'TERVERIFIKASI', 'color' => '#005137', 'border' => '#006948', 'bg' => '#F0FAF4'];
    } elseif ($statusKey === 'menunggu_verifikasi') {
        $statusStamp = ['label' => 'MENUNGGU VERIFIKASI', 'color' => '#92400E', 'border' => '#D97706', 'bg' => '#FFFBEB'];
    } elseif ($statusKey === 'ditolak') {
        $statusStamp = ['label' => 'DITOLAK', 'color' => '#BA0035', 'border' => '#E21E49', 'bg' => '#FFF1F2'];
    } else {
        $statusStamp = ['label' => strtoupper($statusKey), 'color' => '#334155', 'border' => '#94A3B8', 'bg' => '#F8FAFC'];
    }

    $jenisPembayaran = $jenisLabelMap[$detail['jenis_pembayaran'] ?? ''] ?? ucfirst((string) ($detail['jenis_pembayaran'] ?? '-'));
    $skemaSewa = !empty($penghunian['skema_sewa']) ? ucfirst((string) $penghunian['skema_sewa']) : '-';
    $metode = $formatMetode($detail['metode_pembayaran'] ?? null);
    $nomorStruk = $detail['nomor_referensi'] ?? ('KP-' . str_pad((string) ($detail['id_pembayaran'] ?? 0), 5, '0', STR_PAD_LEFT));
    $isRangkaian = !empty($detail['is_rangkaian_awal']) && !empty($detail['rangkaian_pembayaran']);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kuitansi Pembayaran {{ $nomorStruk }} - KOSTPRO</title>
    <style>
        @page { margin: 36px 40px 44px; }
        * { box-sizing: border-box; }
        body {
            font-family: DejaVu Sans, Helvetica, Arial, sans-serif;
            font-size: 10.5px;
            line-height: 1.5;
            color: #0B1C30;
            background: #FFFFFF;
            margin: 0;
        }
        table { width: 100%; border-collapse: collapse; }
        .top-rule {
            height: 3px;
            background: #006948;
            margin-bottom: 22px;
        }
        .header-tbl td { vertical-align: top; }
        .brand-mark {
            font-size: 20px;
            font-weight: bold;
            letter-spacing: 0.06em;
            color: #006948;
            margin: 0 0 4px 0;
        }
        .prop-name {
            font-size: 11px;
            font-weight: bold;
            color: #0B1C30;
            margin: 0;
        }
        .prop-sub {
            font-size: 9.5px;
            color: #64748B;
            margin: 2px 0 0 0;
        }
        .doc-right { text-align: right; }
        .doc-title {
            font-size: 14px;
            font-weight: bold;
            letter-spacing: 0.08em;
            color: #0B1C30;
            margin: 0 0 6px 0;
        }
        .doc-line {
            font-size: 9.8px;
            color: #475569;
            margin: 2px 0;
        }
        .doc-line strong { color: #0B1C30; }
        .stamp-wrap { margin-top: 8px; }
        .status-stamp {
            display: inline-block;
            padding: 3px 10px;
            border: 1.5px solid {{ $statusStamp['border'] }};
            border-radius: 3px;
            background: {{ $statusStamp['bg'] }};
            color: {{ $statusStamp['color'] }};
            font-size: 8.8px;
            font-weight: bold;
            letter-spacing: 0.08em;
        }

        .meta-block {
            margin-top: 22px;
            padding: 14px 0;
            border-top: 1px solid #E2E8F0;
            border-bottom: 1px solid #E2E8F0;
        }
        .meta-col {
            width: 50%;
            vertical-align: top;
        }
        .meta-col-left { padding-right: 18px; }
        .meta-col-right { padding-left: 18px; border-left: 1px solid #E2E8F0; }
        .meta-heading {
            font-size: 8.5px;
            font-weight: bold;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: #64748B;
            margin: 0 0 8px 0;
        }
        .meta-primary {
            font-size: 12px;
            font-weight: bold;
            color: #0B1C30;
            margin: 0 0 4px 0;
        }
        .meta-kv td {
            padding: 2px 0;
            font-size: 10px;
            vertical-align: top;
        }
        .meta-k { color: #64748B; width: 44%; }
        .meta-v { color: #0B1C30; font-weight: bold; }

        .sec-label {
            font-size: 9px;
            font-weight: bold;
            letter-spacing: 0.09em;
            text-transform: uppercase;
            color: #64748B;
            margin: 22px 0 8px 0;
        }
        .inv-table th {
            padding: 9px 8px;
            border-top: 1px solid #E2E8F0;
            border-bottom: 1.5px solid #0B1C30;
            font-size: 8.8px;
            font-weight: bold;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: #475569;
            text-align: left;
            background: #FFFFFF;
        }
        .inv-table td {
            padding: 10px 8px;
            border-bottom: 1px solid #E2E8F0;
            color: #0B1C30;
            vertical-align: top;
        }
        .inv-table .sub-desc {
            display: block;
            margin-top: 2px;
            font-size: 9.2px;
            color: #64748B;
        }
        .num { text-align: right; white-space: nowrap; }

        .summary-wrap { margin-top: 14px; }
        .summary-tbl {
            width: 48%;
            margin-left: 52%;
        }
        .summary-tbl td {
            padding: 5px 8px;
            font-size: 10px;
        }
        .summary-tbl .s-lbl { color: #64748B; }
        .summary-tbl .s-val { text-align: right; font-weight: bold; color: #0B1C30; white-space: nowrap; }
        .summary-tbl .s-due { color: #BA0035; }
        .summary-tbl .s-paid { color: #005137; }
        .summary-tbl tr.total-row td {
            padding-top: 10px;
            padding-bottom: 10px;
            border-top: 1.5px solid #0B1C30;
            border-bottom: 2px solid #006948;
            font-size: 11px;
            font-weight: bold;
            color: #0B1C30;
        }
        .summary-tbl tr.total-row td.s-val {
            font-size: 13.5px;
            color: #006948;
        }

        .ledger-table th {
            padding: 7px 8px;
            border-top: 1px solid #CBD5E1;
            border-bottom: 1px solid #0B1C30;
            font-size: 8.5px;
            font-weight: bold;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: #475569;
            text-align: left;
            background: #F8FAFC;
        }
        .ledger-table td {
            padding: 7px 8px;
            border-bottom: 1px solid #E2E8F0;
            font-size: 9.8px;
            color: #1E293B;
        }
        .ledger-table tr.is-current td {
            background: #F0FAF4;
            font-weight: bold;
            color: #0B1C30;
        }
        .current-note {
            font-size: 8.5px;
            font-weight: bold;
            color: #006948;
        }

        .doc-footer {
            margin-top: 32px;
            padding-top: 12px;
            border-top: 1px solid #E2E8F0;
            font-size: 8.8px;
            color: #64748B;
        }
        .doc-footer td { vertical-align: top; }
        .doc-footer-right { text-align: right; color: #475569; }
    </style>
</head>
<body>
    <div class="top-rule"></div>

    <!-- Header 2 Kolom -->
    <table class="header-tbl">
        <tr>
            <td style="width: 54%;">
                <p class="brand-mark">KOSTPRO</p>
                <p class="prop-name">{{ $namaKost }}</p>
                <p class="prop-sub">
                    {{ $alamatKost ?: 'Pengelola Properti & Administrasi Sewa Kost' }}
                </p>
            </td>
            <td class="doc-right" style="width: 46%;">
                <p class="doc-title">KUITANSI PEMBAYARAN</p>
                <p class="doc-line">No. Kuitansi: <strong>{{ $nomorStruk }}</strong></p>
                <p class="doc-line">Tanggal Bayar: <strong>{{ $formatTanggalId($detail['tanggal_bayar'] ?? null) }}</strong></p>
                <div class="stamp-wrap">
                    <span class="status-stamp">{{ $statusStamp['label'] }}</span>
                </div>
            </td>
        </tr>
    </table>

    <!-- Blok Metadata 2 Kolom -->
    <div class="meta-block">
        <table>
            <tr>
                <td class="meta-col meta-col-left">
                    <p class="meta-heading">Diterima Dari</p>
                    <p class="meta-primary">{{ $penghuni['nama_penghuni'] ?? '-' }}</p>
                    <table class="meta-kv">
                        <tr>
                            <td class="meta-k">Unit Kamar</td>
                            <td class="meta-v">Kamar {{ $noKamar }} &middot; Lantai {{ $lantai }}</td>
                        </tr>
                        <tr>
                            <td class="meta-k">Skema Sewa</td>
                            <td class="meta-v">{{ $skemaSewa }}</td>
                        </tr>
                    </table>
                </td>
                <td class="meta-col meta-col-right">
                    <p class="meta-heading">Detail Transaksi</p>
                    <table class="meta-kv">
                        <tr>
                            <td class="meta-k">Periode Tagihan</td>
                            <td class="meta-v">{{ $periodeLabel }}</td>
                        </tr>
                        <tr>
                            <td class="meta-k">Jenis Pembayaran</td>
                            <td class="meta-v">{{ $jenisPembayaran }}</td>
                        </tr>
                        <tr>
                            <td class="meta-k">Metode Pembayaran</td>
                            <td class="meta-v">{{ $metode }}</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>
    </div>

    <!-- Tabel Rincian Transaksi -->
    <p class="sec-label">Rincian Transaksi</p>
    <table class="inv-table">
        <thead>
            <tr>
                <th style="width: 48%;">Keterangan</th>
                <th style="width: 18%;">Periode</th>
                <th style="width: 14%;">Metode</th>
                <th class="num" style="width: 20%;">Nominal</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    <strong>Pembayaran Sewa Kamar {{ $noKamar }}</strong>
                    <span class="sub-desc">{{ $jenisPembayaran }} &middot; Skema {{ $skemaSewa }}</span>
                </td>
                <td>{{ $periodeLabel }}</td>
                <td>{{ $metode }}</td>
                <td class="num"><strong>{{ $formatRp($detail['jumlah'] ?? 0) }}</strong></td>
            </tr>
        </tbody>
    </table>

    <!-- Blok Ringkasan Finansial (Rata Kanan) -->
    <div class="summary-wrap">
        <table class="summary-tbl">
            <tr>
                <td class="s-lbl">Total Tagihan</td>
                <td class="s-val">{{ $formatRp($ringkasan['jumlah_tagihan'] ?? ($detail['jumlah'] ?? 0)) }}</td>
            </tr>
            <tr>
                <td class="s-lbl">Total Terbayar</td>
                <td class="s-val s-paid">{{ $formatRp($ringkasan['jumlah_terbayar'] ?? ($detail['jumlah'] ?? 0)) }}</td>
            </tr>
            <tr>
                <td class="s-lbl">Sisa Tagihan</td>
                <td class="s-val {{ $sisaTagihan > 0 ? 's-due' : 's-paid' }}">{{ $formatRp($sisaTagihan) }}</td>
            </tr>
            <tr class="total-row">
                <td>TOTAL DIBAYAR</td>
                <td class="s-val">{{ $formatRp($detail['jumlah'] ?? 0) }}</td>
            </tr>
        </table>
    </div>

    <!-- Rincian Riwayat DP -> Lunas (Kondisional) -->
    @if ($isRangkaian)
        <p class="sec-label">Riwayat Pembayaran Periode Ini (DP hingga Lunas)</p>
        <table class="ledger-table">
            <thead>
                <tr>
                    <th style="width: 22%;">Tanggal</th>
                    <th style="width: 30%;">Tahap Pembayaran</th>
                    <th style="width: 14%;">Metode</th>
                    <th style="width: 14%;">Status</th>
                    <th class="num" style="width: 20%;">Nominal</th>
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
                        <td>{{ $formatTanggalId($step['tanggal_bayar'] ?? null) }}</td>
                        <td>
                            {{ $stepJenis }}
                            @if (!empty($step['is_current']))
                                <span class="current-note">(Kuitansi ini)</span>
                            @endif
                        </td>
                        <td>{{ $stepMetode }}</td>
                        <td>{{ $stepStatus }}</td>
                        <td class="num">{{ $formatRp($step['jumlah'] ?? 0) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <!-- Footer Formal -->
    <div class="doc-footer">
        <table>
            <tr>
                <td style="width: 68%;">
                    Kuitansi ini diterbitkan secara elektronik oleh sistem <strong>KOSTPRO</strong> dan sah sebagai bukti pembayaran resmi tanpa tanda tangan basah.<br>
                    Dicetak pada {{ $formatTanggalWaktuId($tanggalCetak) }}.
                </td>
                <td class="doc-footer-right" style="width: 32%;">
                    No. Referensi<br>
                    <strong>{{ $nomorStruk }}</strong>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
