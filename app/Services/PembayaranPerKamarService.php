<?php

namespace App\Services;

use App\Models\Kamar;
use App\Models\Pembayaran;
use App\Models\Penghunian;
use App\Models\Tagihan;
use Carbon\Carbon;

class PembayaranPerKamarService
{
    public function __construct(
        private TagihanService $tagihanService
    ) {
    }

    public function perKamar(array $validated): array
    {
        $penghunianAktif = Penghunian::with(['kamar', 'penghuni'])
            ->where('status', 'aktif')
            ->get();

        $rows = $penghunianAktif
            ->groupBy('id_kamar')
            ->map(function ($daftar) {
                $kamar = $daftar->first()->kamar;

                if (!$kamar) {
                    return null;
                }

                $utamaList = $daftar->filter(fn ($item) => (bool) $item->penyewa_utama);

                if ($utamaList->count() === 1) {
                    $utama = $utamaList->first();
                } elseif ($utamaList->count() === 0 && $daftar->count() === 1) {
                    $utama = $daftar->first();
                } else {
                    $daftarUrut = $daftar->sortBy('id_penghunian')->values();
                    $namaPenghuniAktif = $daftarUrut
                        ->map(fn ($item) => $item->penghuni?->nama_penghuni)
                        ->filter()
                        ->values()
                        ->implode(', ');

                    return [
                        'id_kamar' => $kamar->id_kamar,
                        'no_kamar' => $kamar->no_kamar,
                        'penyewa_utama' => $namaPenghuniAktif !== ''
                            ? [
                                'id_penghuni' => $daftarUrut->first()?->id_penghuni,
                                'nama_penghuni' => $namaPenghuniAktif,
                            ]
                            : null,
                        'id_penghunian' => null,
                        'jumlah_penghuni_aktif' => $daftar->count(),
                        'skema_sewa' => null,
                        'periode' => '-',
                        'jatuh_tempo' => null,
                        'jumlah_tagihan' => null,
                        'jumlah_terbayar' => null,
                        'sisa_tagihan' => null,
                        'status_tagihan' => null,
                        'id_tagihan' => null,
                        'aksi_pembayaran' => 'tidak_ada',
                        'riwayat_url' => '/api/pembayaran/kamar/' . $kamar->id_kamar . '/riwayat',
                    ];
                }

                $skemaTersedia = in_array($utama->skema_sewa, ['bulanan', 'tahunan'], true);

                if ($skemaTersedia) {
                    $this->tagihanService->terbitkanTagihan($utama);
                }

                $tagihan = $skemaTersedia
                    ? $this->ambilTagihanAktif($utama->id_penghunian)
                    : null;

                $jumlahTagihan = $skemaTersedia
                    ? (float) ($tagihan?->jumlah_tagihan ?? $utama->total_sewa ?? 0)
                    : null;

                $jumlahTerbayar = $skemaTersedia
                    ? (float) ($tagihan?->jumlah_terbayar ?? 0)
                    : null;

                $sisaTagihan = $skemaTersedia
                    ? (float) ($tagihan?->sisa_tagihan ?? $jumlahTagihan)
                    : null;

                $status = $this->tentukanStatusTagihan(
                    $skemaTersedia,
                    $tagihan,
                    $jumlahTerbayar,
                    $sisaTagihan
                );

                $jatuhTempo = $this->tentukanJatuhTempo($status, $utama->skema_sewa, $tagihan);

                $sudahAdaDp = Pembayaran::where('id_penghunian', $utama->id_penghunian)
                    ->where('jenis_pembayaran', 'dp')
                    ->where('status', '!=', 'ditolak')
                    ->exists();

                if (!$skemaTersedia || $status === 'sudah_lunas') {
                    $aksi = 'tidak_ada';
                } elseif ($sudahAdaDp) {
                    $aksi = 'bayar';
                } else {
                    $aksi = 'catat_dp';
                }

                return [
                    'id_kamar' => $kamar->id_kamar,
                    'no_kamar' => $kamar->no_kamar,
                    'penyewa_utama' => [
                        'id_penghuni' => $utama->id_penghuni,
                        'nama_penghuni' => $utama->penghuni?->nama_penghuni ?? '-',
                    ],
                    'id_penghunian' => $utama->id_penghunian,
                    'jumlah_penghuni_aktif' => $daftar->count(),
                    'jenis_tagihan' => $utama->skema_sewa,
                    'periode' => ($tagihan && $tagihan->jenis_tagihan === 'bulanan' && $tagihan->periode)
                        ? Carbon::parse($tagihan->periode)->translatedFormat('F Y')
                        : '-',
                    'jatuh_tempo' => $jatuhTempo
                        ? Carbon::parse($jatuhTempo)->toDateString()
                        : null,
                    'jumlah_tagihan' => $jumlahTagihan,
                    'jumlah_terbayar' => $jumlahTerbayar,
                    'sisa_tagihan' => $sisaTagihan,
                    'status_pembayaran' => $status,
                    'status_tagihan' => $status,
                    'id_tagihan' => $tagihan?->id_tagihan,
                    'aksi_pembayaran' => $aksi,
                    'riwayat_url' => '/api/pembayaran/kamar/' . $kamar->id_kamar . '/riwayat',
                ];
            })
            ->filter()
            ->values();

        if (!empty($validated['skema_sewa'])) {
            $rows = $rows->where('jenis_tagihan', $validated['skema_sewa'])->values();
        }

        if (!empty($validated['status_tagihan'])) {
            $rows = $rows->where('status_tagihan', $validated['status_tagihan'])->values();
        }

        if (!empty($validated['lantai'])) {
            $lantaiByKamar = Kamar::whereIn('id_kamar', $rows->pluck('id_kamar'))
                ->pluck('lantai', 'id_kamar');

            $rows = $rows->filter(function ($row) use ($validated, $lantaiByKamar) {
                return (string) ($lantaiByKamar[$row['id_kamar']] ?? '') === (string) $validated['lantai'];
            })->values();
        }

        $page = (int) ($validated['page'] ?? 1);
        $perPage = (int) ($validated['per_page'] ?? 10);
        $total = $rows->count();
        $data = $rows->slice(($page - 1) * $perPage, $perPage)->values();

        return [
            'message' => $data->isEmpty()
                ? 'Belum ada kamar berpenghuni.'
                : 'Daftar tagihan per kamar berhasil diambil.',
            'data' => $data,
            'meta' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'last_page' => max(1, (int) ceil($total / $perPage)),
            ],
        ];
    }

    private function ambilTagihanAktif(int $idPenghunian): ?Tagihan
    {
        $tagihan = Tagihan::where('id_penghunian', $idPenghunian)
            ->where('sisa_tagihan', '>', 0)
            ->orderBy('jatuh_tempo')
            ->orderBy('id_tagihan')
            ->first();

        if ($tagihan) {
            return $tagihan;
        }

        return Tagihan::where('id_penghunian', $idPenghunian)
            ->orderByDesc('jatuh_tempo')
            ->orderByDesc('id_tagihan')
            ->first();
    }

    private function tentukanStatusTagihan(
        bool $skemaTersedia,
        ?Tagihan $tagihan,
        ?float $jumlahTerbayar,
        ?float $sisaTagihan
    ): ?string {
        if (!$skemaTersedia || !$tagihan) {
            return null;
        }

        if ($sisaTagihan <= 0) {
            return 'sudah_lunas';
        }

        if (
            $tagihan->jatuh_tempo &&
            Carbon::today('Asia/Jakarta')->gt(
                Carbon::parse($tagihan->jatuh_tempo, 'Asia/Jakarta')->startOfDay()
            )
        ) {
            return 'terlambat';
        }

        if ($jumlahTerbayar > 0) {
            return 'belum_lunas';
        }

        return 'belum_bayar';
    }

    private function tentukanJatuhTempo(
        ?string $status,
        ?string $skemaSewa,
        ?Tagihan $tagihan
    ): mixed {
        $jatuhTempo = $tagihan?->jatuh_tempo;

        if ($status === 'sudah_lunas' && $skemaSewa === 'bulanan' && $tagihan) {
            $tanggalTerakhir = Carbon::parse($tagihan->jatuh_tempo);
            $bulanBerikutnya = $tanggalTerakhir->copy()->startOfMonth()->addMonthNoOverflow();

            return $bulanBerikutnya
                ->day(min($tanggalTerakhir->day, $bulanBerikutnya->daysInMonth))
                ->toDateString();
        }

        if ($status === 'sudah_lunas' && $skemaSewa === 'tahunan') {
            return null;
        }

        return $jatuhTempo;
    }
}
