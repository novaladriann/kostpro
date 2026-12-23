<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class LaporanKeuanganService
{
    public const BULAN_INDONESIA = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    /**
     * Mengambil data laporan keuangan dalam tepat 2 query SQL (hemat untuk TiDB Cloud):
     * 1) Rincian pemasukan terverifikasi pada periode terpilih
     * 2) Daftar tagihan aktif yang masih memiliki sisa tagihan > 0
     */
    public function getLaporan(int|string $bulan, int $tahun): array
    {
        $now = Carbon::now('Asia/Jakarta');
        $today = $now->toDateString();

        $tahunValid = ($tahun >= 2000 && $tahun <= 2100) ? $tahun : $now->year;
        $isSemuaBulan = is_string($bulan) && strtolower(trim($bulan)) === 'semua';

        if ($isSemuaBulan) {
            $bulanValid = 'semua';
            $startDate = sprintf('%04d-01-01', $tahunValid);
            $endDate = sprintf('%04d-12-31', $tahunValid);
            $periodeLabel = 'Tahun ' . $tahunValid;
            $periodeSlug = 'tahun-' . $tahunValid;
        } else {
            $bulanInt = (int) $bulan;
            $bulanValid = ($bulanInt >= 1 && $bulanInt <= 12) ? $bulanInt : $now->month;
            $startCarbon = Carbon::create($tahunValid, $bulanValid, 1, 0, 0, 0, 'Asia/Jakarta');
            $startDate = $startCarbon->toDateString();
            $endDate = $startCarbon->copy()->endOfMonth()->toDateString();
            $namaBulan = self::BULAN_INDONESIA[$bulanValid];
            $periodeLabel = $namaBulan . ' ' . $tahunValid;
            $periodeSlug = strtolower($namaBulan) . '-' . $tahunValid;
        }

        // Query 1: Transaksi pemasukan terverifikasi pada rentang tanggal_bayar periode terpilih
        $pemasukanRows = DB::table('pembayaran as pb')
            ->join('penghunian as ph', 'ph.id_penghunian', '=', 'pb.id_penghunian')
            ->join('kamar as k', 'k.id_kamar', '=', 'ph.id_kamar')
            ->join('penghuni as pg', 'pg.id_penghuni', '=', 'ph.id_penghuni')
            ->where('pb.status', 'terverifikasi')
            ->whereBetween('pb.tanggal_bayar', [$startDate, $endDate])
            ->orderByDesc('pb.tanggal_bayar')
            ->orderByDesc('pb.id_pembayaran')
            ->get([
                'pb.id_pembayaran',
                'pb.tanggal_bayar',
                'pb.jenis_pembayaran',
                'pb.metode_pembayaran',
                'pb.jumlah',
                'k.no_kamar',
                'k.lantai',
                'pg.nama_penghuni',
            ]);

        $rincianPemasukan = $pemasukanRows->map(function ($row) {
            $noKamar = $this->formatNoKamar($row->no_kamar);
            $lantai = $this->resolveLantai($row->lantai, $row->no_kamar);

            return [
                'id_pembayaran' => (int) $row->id_pembayaran,
                'nomor_referensi' => 'KP-' . str_pad((string) $row->id_pembayaran, 5, '0', STR_PAD_LEFT),
                'tanggal_bayar' => $row->tanggal_bayar ? Carbon::parse($row->tanggal_bayar)->toDateString() : null,
                'tanggal_bayar_label' => $this->formatTanggalIndonesia($row->tanggal_bayar),
                'nama_penghuni' => $row->nama_penghuni ?? '-',
                'no_kamar' => $noKamar,
                'lantai' => $lantai,
                'jenis_pembayaran' => (string) ($row->jenis_pembayaran ?? ''),
                'jenis_label' => $this->formatJenis($row->jenis_pembayaran),
                'metode_pembayaran' => $this->formatMetode($row->metode_pembayaran),
                'jumlah' => (float) ($row->jumlah ?? 0),
            ];
        })->values()->all();

        $totalPemasukan = (float) $pemasukanRows->sum('jumlah');
        $jumlahTransaksi = count($rincianPemasukan);

        // Query 2: Daftar tagihan aktif yang belum lunas (sisa_tagihan > 0), diagregasi per kamar
        $tunggakanRows = DB::table('tagihan as t')
            ->join('penghunian as ph', 'ph.id_penghunian', '=', 't.id_penghunian')
            ->join('kamar as k', 'k.id_kamar', '=', 'ph.id_kamar')
            ->join('penghuni as pg', 'pg.id_penghuni', '=', 'ph.id_penghuni')
            ->where('ph.status', 'aktif')
            ->where('t.sisa_tagihan', '>', 0)
            ->orderBy('t.jatuh_tempo')
            ->orderBy('t.id_tagihan')
            ->get([
                't.id_tagihan',
                't.jatuh_tempo',
                't.jumlah_tagihan',
                't.jumlah_terbayar',
                't.sisa_tagihan',
                'k.id_kamar',
                'k.no_kamar',
                'k.lantai',
                'pg.nama_penghuni',
            ]);

        $daftarTunggakan = $tunggakanRows
            ->groupBy('id_kamar')
            ->map(function ($items) use ($today) {
                $pertama = $items->first();
                $sisaTagihan = (float) $items->sum('sisa_tagihan');
                $jumlahTerbayar = (float) $items->sum('jumlah_terbayar');
                $jatuhTempoRow = $items
                    ->filter(fn ($i) => !empty($i->jatuh_tempo))
                    ->sortBy('jatuh_tempo')
                    ->first();

                $jatuhTempo = $jatuhTempoRow?->jatuh_tempo
                    ? Carbon::parse($jatuhTempoRow->jatuh_tempo)->toDateString()
                    : null;

                if ($jatuhTempo !== null && $jatuhTempo < $today) {
                    $status = 'terlambat';
                    $statusLabel = 'Terlambat';
                } elseif ($jumlahTerbayar > 0) {
                    $status = 'belum_lunas';
                    $statusLabel = 'Belum Lunas';
                } else {
                    $status = 'belum_bayar';
                    $statusLabel = 'Belum Bayar';
                }

                return [
                    'id_kamar' => (int) $pertama->id_kamar,
                    'no_kamar' => $this->formatNoKamar($pertama->no_kamar),
                    'lantai' => $this->resolveLantai($pertama->lantai, $pertama->no_kamar),
                    'nama_penghuni' => $pertama->nama_penghuni ?? '-',
                    'jatuh_tempo' => $jatuhTempo,
                    'jatuh_tempo_label' => $this->formatTanggalIndonesia($jatuhTempo),
                    'status' => $status,
                    'status_label' => $statusLabel,
                    'sisa_tagihan' => $sisaTagihan,
                ];
            })
            ->sort(function (array $a, array $b) {
                $prioritas = ['terlambat' => 0, 'belum_lunas' => 1, 'belum_bayar' => 2];
                $cmp = ($prioritas[$a['status']] ?? 9) <=> ($prioritas[$b['status']] ?? 9);
                if ($cmp !== 0) {
                    return $cmp;
                }

                $cmpDate = ($a['jatuh_tempo'] ?? '9999-12-31') <=> ($b['jatuh_tempo'] ?? '9999-12-31');
                if ($cmpDate !== 0) {
                    return $cmpDate;
                }

                return strnatcmp((string) $a['no_kamar'], (string) $b['no_kamar']);
            })
            ->values()
            ->all();

        $totalTunggakan = (float) $tunggakanRows->sum('sisa_tagihan');
        $jumlahKamarMenunggak = count($daftarTunggakan);

        return [
            'bulan' => $bulanValid,
            'tahun' => $tahunValid,
            'periode_label' => $periodeLabel,
            'periode_slug' => $periodeSlug,
            'ringkasan' => [
                'total_pemasukan' => $totalPemasukan,
                'jumlah_transaksi' => $jumlahTransaksi,
                'total_tunggakan' => $totalTunggakan,
                'jumlah_kamar_menunggak' => $jumlahKamarMenunggak,
            ],
            'rincian_pemasukan' => $rincianPemasukan,
            'daftar_tunggakan' => $daftarTunggakan,
        ];
    }

    public function getPilihanTahun(int $tahunTerpilih): array
    {
        $tahunSekarang = Carbon::now('Asia/Jakarta')->year;
        $years = range($tahunSekarang - 3, $tahunSekarang + 1);
        $years[] = $tahunTerpilih;

        $years = array_values(array_unique($years));
        rsort($years);

        return $years;
    }

    public function formatTanggalIndonesia(?string $tanggal): string
    {
        if (!$tanggal) {
            return '-';
        }

        $dt = Carbon::parse($tanggal);
        $namaBulan = self::BULAN_INDONESIA[$dt->month] ?? $dt->format('F');

        return $dt->day . ' ' . $namaBulan . ' ' . $dt->year;
    }

    private function formatNoKamar(mixed $noKamar): string
    {
        if ($noKamar === null || $noKamar === '') {
            return '-';
        }

        $str = (string) $noKamar;

        return ctype_digit($str) ? str_pad($str, 2, '0', STR_PAD_LEFT) : $str;
    }

    private function resolveLantai(mixed $lantai, mixed $noKamar): int
    {
        if ($lantai !== null && (int) $lantai > 0) {
            return (int) $lantai;
        }

        if (is_numeric($noKamar)) {
            $num = (int) $noKamar;
            return ($num <= 9 || $num === 21) ? 1 : 2;
        }

        return 1;
    }

    private function formatJenis(?string $jenis): string
    {
        return match (strtolower((string) ($jenis ?? ''))) {
            'dp' => 'DP',
            'cicilan' => 'Cicilan',
            'pelunasan' => 'Pelunasan',
            default => ucfirst((string) ($jenis ?? '-')),
        };
    }

    private function formatMetode(?string $metode): string
    {
        $clean = trim((string) preg_replace('/^DP\s*-\s*/i', '', (string) ($metode ?? '')));
        if ($clean === '' || $clean === '-') {
            return '-';
        }

        $lower = strtolower($clean);

        return match ($lower) {
            'qris' => 'QRIS',
            'va', 'virtual account' => 'Virtual Account',
            'e-wallet', 'ewallet' => 'E-Wallet',
            default => ucwords($lower),
        };
    }
}
