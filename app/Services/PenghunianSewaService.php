<?php

namespace App\Services;

use App\Http\Controllers\PembayaranController;
use App\Models\Pembayaran;
use App\Models\Penghunian;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PenghunianSewaService
{
    public function __construct(
        private TenggatSewaService $tenggatSewaService,
        private TagihanService $tagihanService
    ) {
    }

    public function catatDp(Request $request, int $id)
    {
        $request->merge([
            'id_penghunian' => $id,
            'jenis_pembayaran' => 'dp',
        ]);

        return app()->call([app(PembayaranController::class), 'store']);
    }

    public function hitung(int $id, string $skemaSewa): array
    {
        return DB::transaction(function () use ($id, $skemaSewa) {
            $penghunian = Penghunian::with('kamar')
                ->lockForUpdate()
                ->find($id);

            if (!$penghunian) {
                return $this->fail(404, 'OCCUPANCY_NOT_FOUND', 'Data penghunian tidak ditemukan.');
            }

            if ($penghunian->status !== 'aktif') {
                return $this->fail(
                    422,
                    'OCCUPANCY_NOT_ACTIVE',
                    'Skema sewa hanya dapat diatur untuk penghunian aktif.'
                );
            }

            $penghuniAktif = Penghunian::where('id_kamar', $penghunian->id_kamar)
                ->where('status', 'aktif')
                ->lockForUpdate()
                ->get();

            $utama = $penghuniAktif->firstWhere('penyewa_utama', true);

            if (!$utama && $penghuniAktif->count() === 1) {
                $utama = $penghuniAktif->first();
                $utama->update(['penyewa_utama' => true]);
            }

            if (!$utama || (int) $utama->id_penghunian !== (int) $penghunian->id_penghunian) {
                return $this->fail(
                    422,
                    'NOT_PRIMARY_TENANT',
                    'Skema sewa harus diatur melalui penghunian penyewa utama.'
                );
            }

            $sudahAdaPembayaran = Pembayaran::whereIn(
                'id_penghunian',
                $penghuniAktif->pluck('id_penghunian')
            )->exists();

            if ($sudahAdaPembayaran) {
                return $this->fail(
                    422,
                    'PAYMENT_ALREADY_EXISTS',
                    'Skema sewa tidak dapat diubah setelah pembayaran dicatat.'
                );
            }

            $kamar = $penghunian->kamar;

            if (!$kamar) {
                return $this->fail(404, 'ROOM_NOT_FOUND', 'Data kamar tidak ditemukan.');
            }

            if ($skemaSewa === 'bulanan') {
                if (!is_numeric($kamar->harga) || (float) $kamar->harga <= 0) {
                    return $this->fail(
                        422,
                        'INVALID_MONTHLY_RENT',
                        'Harga sewa bulanan kamar belum diisi atau tidak valid.'
                    );
                }

                $totalSewa = round((float) $kamar->harga, 2);
                $dpMinimum = round($totalSewa * 0.5, 2);
                $tenggat = $penghunian->tanggal_mulai
                    ? Carbon::parse($penghunian->tanggal_mulai)->toDateString()
                    : null;
            } else {
                $jumlahPenghuni = $penghuniAktif->count();

                if ($jumlahPenghuni < 1 || $jumlahPenghuni > 2) {
                    return $this->fail(
                        422,
                        'INVALID_TENANT_COUNT',
                        'Jumlah penghuni kamar tidak valid.'
                    );
                }

                $totalSewa = $jumlahPenghuni === 1 ? 5000000 : 6900000;
                $dpMinimum = 300000;
                $tenggat = $penghunian->tanggal_mulai
                    ? Carbon::parse($penghunian->tanggal_mulai)
                        ->addMonthsNoOverflow(2)
                        ->toDateString()
                    : null;
            }

            $penghunian->update([
                'skema_sewa' => $skemaSewa,
                'total_sewa' => $totalSewa,
                'dp_minimum' => $dpMinimum,
                'tenggat_pelunasan' => $tenggat,
                'status_pembayaran' => 'belum_lunas',
            ]);

            $penghunian->refresh();
            $this->tagihanService->terbitkanTagihan($penghunian);

            $message = $tenggat === null
                ? 'DP berhasil dihitung. Isi tanggal masuk untuk menghitung tenggat.'
                : 'Perhitungan sewa, DP minimum, dan tenggat berhasil disimpan.';

            return $this->ok(
                $message,
                $penghunian->fresh()->load(['kamar', 'penghuni', 'pembayaran'])
            );
        });
    }

    public function ubahTenggat(int $id, string $tenggatPelunasan): array
    {
        $penghunian = Penghunian::find($id);

        if (!$penghunian) {
            return $this->fail(404, 'OCCUPANCY_NOT_FOUND', 'Data penghunian tidak ditemukan.');
        }

        if ($penghunian->skema_sewa !== 'tahunan') {
            return $this->fail(
                422,
                'INVALID_RENT_SCHEME',
                'Pengubahan tenggat hanya berlaku untuk sewa tahunan.'
            );
        }

        if (!$penghunian->tanggal_mulai) {
            return $this->fail(
                422,
                'START_DATE_NOT_SET',
                'Isi tanggal masuk terlebih dahulu sebelum mengubah tenggat.'
            );
        }

        $tanggalMulai = Carbon::parse($penghunian->tanggal_mulai)->startOfDay();
        $tanggalTenggat = Carbon::parse($tenggatPelunasan)->startOfDay();

        if ($tanggalTenggat->lt($tanggalMulai)) {
            return $this->fail(
                422,
                'INVALID_DUE_DATE',
                'Tenggat tidak boleh sebelum tanggal mulai sewa.'
            );
        }

        $penghunian->update([
            'tenggat_pelunasan' => $tanggalTenggat->toDateString(),
        ]);

        return $this->ok(
            'Tenggat pelunasan berhasil diubah.',
            $penghunian->fresh()->load(['kamar', 'penghuni', 'pembayaran'])
        );
    }

    public function tenggatBerikutnya(int $id): array
    {
        $penghunian = Penghunian::find($id);

        if (!$penghunian) {
            return $this->fail(404, 'OCCUPANCY_NOT_FOUND', 'Data penghunian tidak ditemukan.');
        }

        if ($penghunian->skema_sewa !== 'bulanan') {
            return $this->fail(
                422,
                'INVALID_RENT_SCHEME',
                'Fitur ini hanya berlaku untuk sewa bulanan.'
            );
        }

        if (!$penghunian->tenggat_pelunasan) {
            return $this->fail(
                422,
                'DUE_DATE_NOT_SET',
                'Tenggat pembayaran saat ini belum tersedia.'
            );
        }

        $tenggatSekarang = Carbon::parse($penghunian->tenggat_pelunasan);
        $tanggalBerikutnya = Carbon::parse(
            $this->tenggatSewaService->hitungBerikutnya($tenggatSekarang)
        );

        // Pertahankan akhir bulan jika tenggat sebelumnya jatuh di tanggal terakhir bulan.
        if ($tenggatSekarang->isLastOfMonth()) {
            $tanggalBerikutnya->endOfMonth();
        }

        $penghunian->update([
            'tenggat_pelunasan' => $tanggalBerikutnya->toDateString(),
        ]);

        return $this->ok('Tenggat berikutnya berhasil dihitung.', [
            'tenggat_sekarang' => $tenggatSekarang->toDateString(),
            'tenggat_berikutnya' => $tanggalBerikutnya->toDateString(),
        ]);
    }

    private function ok(string $message, mixed $data, int $status = 200): array
    {
        return [
            'ok' => true,
            'status' => $status,
            'message' => $message,
            'data' => $data,
        ];
    }

    private function fail(int $status, string $code, string $message): array
    {
        return [
            'ok' => false,
            'status' => $status,
            'code' => $code,
            'message' => $message,
        ];
    }
}
