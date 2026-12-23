<?php

namespace App\Services;

use App\Models\Komplain;
use App\Models\Pembayaran;
use App\Models\Penghuni;
use App\Models\Penghunian;
use App\Models\Tagihan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class PortalPenghuniService
{
    /**
     * Mengambil seluruh data dashboard ter-scope ketat ke penghuni milik $user (anti-IDOR).
     */
    public function getDashboardData(User $user): array
    {
        $penghuni = $user->penghuni;

        if (!$penghuni) {
            return [
                'penghuni' => null,
                'penghunianAktif' => null,
                'ringkasanTagihan' => null,
                'riwayatPembayaran' => collect(),
                'daftarKomplain' => collect(),
            ];
        }

        $penghunianAktif = Penghunian::with('kamar')
            ->where('id_penghuni', $penghuni->id_penghuni)
            ->where('status', 'aktif')
            ->orderByDesc('id_penghunian')
            ->first();

        $ringkasanTagihan = null;
        $riwayatPembayaran = collect();

        if ($penghunianAktif) {
            // Untuk kamar 2 orang, penghuni tambahan mengikuti tagihan & riwayat pembayaran penyewa utama.
            $penghunianTagihan = $penghunianAktif;
            if (!$penghunianAktif->penyewa_utama) {
                $penghunianUtama = Penghunian::query()
                    ->where('id_kamar', $penghunianAktif->id_kamar)
                    ->where('status', 'aktif')
                    ->where('penyewa_utama', true)
                    ->orderByDesc('id_penghunian')
                    ->first();

                if ($penghunianUtama) {
                    $penghunianTagihan = $penghunianUtama;
                }
            }

            $riwayatPembayaran = Pembayaran::query()
                ->where('id_penghunian', $penghunianTagihan->id_penghunian)
                ->orderByDesc('tanggal_bayar')
                ->orderByDesc('id_pembayaran')
                ->get();

            $ringkasanTagihan = $this->hitungRingkasanTagihan($penghunianTagihan, $riwayatPembayaran);
        }

        $daftarKomplain = Komplain::with('kamar')
            ->where(function ($query) use ($penghuni, $penghunianAktif) {
                $query->where('id_penghuni', $penghuni->id_penghuni);

                if ($penghunianAktif) {
                    $query->orWhere(function ($kamarQuery) use ($penghunianAktif) {
                        $kamarQuery->where('id_kamar', $penghunianAktif->id_kamar);

                        if ($penghunianAktif->tanggal_mulai) {
                            $kamarQuery->where(
                                'tanggal_lapor',
                                '>=',
                                Carbon::parse($penghunianAktif->tanggal_mulai)->startOfDay()
                            );
                        }
                    });
                }
            })
            ->orderByDesc('tanggal_lapor')
            ->orderByDesc('id_komplain')
            ->get();

        return [
            'penghuni' => $penghuni,
            'penghunianAktif' => $penghunianAktif,
            'ringkasanTagihan' => $ringkasanTagihan,
            'riwayatPembayaran' => $riwayatPembayaran,
            'daftarKomplain' => $daftarKomplain,
        ];
    }

    /**
     * Membuat laporan komplain dengan id_penghuni dan id_kamar otomatis dari penghunian aktif.
     */
    public function buatKomplainDariPenghuni(Penghuni $penghuni, array $data): array
    {
        $penghunianAktif = Penghunian::query()
            ->where('id_penghuni', $penghuni->id_penghuni)
            ->where('status', 'aktif')
            ->orderByDesc('id_penghunian')
            ->first();

        if (!$penghunianAktif) {
            return [
                'ok' => false,
                'message' => 'Anda belum memiliki kamar aktif sehingga belum dapat mengirim laporan komplain.',
            ];
        }

        $komplain = Komplain::create([
            'id_kamar' => $penghunianAktif->id_kamar,
            'id_penghuni' => $penghuni->id_penghuni,
            'judul' => $data['judul'],
            'kategori' => $data['kategori'],
            'prioritas' => $data['prioritas'] ?? 'sedang',
            'deskripsi' => $data['deskripsi'],
            'status' => 'baru',
            'tanggal_lapor' => now(),
            'tanggal_selesai' => null,
        ]);

        return [
            'ok' => true,
            'message' => 'Laporan komplain berhasil dikirim ke pemilik kost.',
            'data' => $komplain,
        ];
    }

    private function hitungRingkasanTagihan(Penghunian $penghunian, Collection $riwayatPembayaran): array
    {
        $skemaTersedia = in_array($penghunian->skema_sewa, ['bulanan', 'tahunan'], true);

        $tagihan = $skemaTersedia
            ? $this->ambilTagihanAktif($penghunian->id_penghunian)
            : null;

        if ($tagihan) {
            $totalTagihan = (float) $tagihan->jumlah_tagihan;
            $totalTerbayar = (float) $tagihan->jumlah_terbayar;
            $sisaTagihan = max(0, (float) $tagihan->sisa_tagihan);
            $jatuhTempo = $tagihan->jatuh_tempo;
        } else {
            $totalTagihan = $skemaTersedia ? (float) ($penghunian->total_sewa ?? 0) : 0.0;
            $totalTerbayar = (float) $riwayatPembayaran
                ->where('status', 'terverifikasi')
                ->sum('jumlah');
            $sisaTagihan = $skemaTersedia
                ? max(0, round($totalTagihan - $totalTerbayar, 2))
                : 0.0;
            $jatuhTempo = $penghunian->tenggat_pelunasan;
        }

        $statusTagihan = $this->tentukanStatusTagihan(
            $skemaTersedia,
            $totalTagihan,
            $totalTerbayar,
            $sisaTagihan,
            $jatuhTempo
        );

        return [
            'skema_sewa' => $penghunian->skema_sewa,
            'total_tagihan' => $totalTagihan,
            'total_terbayar' => $totalTerbayar,
            'sisa_tagihan' => $sisaTagihan,
            'jatuh_tempo' => $jatuhTempo,
            'status_tagihan' => $statusTagihan,
        ];
    }

    private function ambilTagihanAktif(int $idPenghunian): ?Tagihan
    {
        $belumLunas = Tagihan::query()
            ->where('id_penghunian', $idPenghunian)
            ->where('sisa_tagihan', '>', 0)
            ->orderBy('jatuh_tempo')
            ->orderBy('id_tagihan')
            ->first();

        if ($belumLunas) {
            return $belumLunas;
        }

        return Tagihan::query()
            ->where('id_penghunian', $idPenghunian)
            ->orderByDesc('jatuh_tempo')
            ->orderByDesc('id_tagihan')
            ->first();
    }

    private function tentukanStatusTagihan(
        bool $skemaTersedia,
        float $totalTagihan,
        float $totalTerbayar,
        float $sisaTagihan,
        mixed $jatuhTempo
    ): string {
        if (!$skemaTersedia || $totalTagihan <= 0) {
            return 'belum_diatur';
        }

        if ($sisaTagihan <= 0) {
            return 'sudah_lunas';
        }

        if (
            $jatuhTempo &&
            Carbon::today('Asia/Jakarta')->gt(
                Carbon::parse($jatuhTempo, 'Asia/Jakarta')->startOfDay()
            )
        ) {
            return 'terlambat';
        }

        if ($totalTerbayar > 0) {
            return 'belum_lunas';
        }

        return 'belum_bayar';
    }
}
