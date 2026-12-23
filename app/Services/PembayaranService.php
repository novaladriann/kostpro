<?php

namespace App\Services;

use App\Exceptions\PembayaranDomainException;
use App\Models\Kamar;
use App\Models\Pembayaran;
use App\Models\Penghunian;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PembayaranService
{
    public function __construct(
        private TagihanService $tagihanService,
        private TenggatSewaService $tenggatSewaService
    ) {
    }

    public function store(array $validated): array
    {
        return DB::transaction(function () use ($validated) {
            $penghunianInput = Penghunian::find($validated['id_penghunian']);

            if (!$penghunianInput || $penghunianInput->status !== 'aktif') {
                throw new PembayaranDomainException(
                    422,
                    'Pembayaran hanya dapat dicatat untuk penghunian aktif.',
                    'OCCUPANCY_NOT_ACTIVE'
                );
            }

            $kamar = Kamar::where('id_kamar', $penghunianInput->id_kamar)
                ->lockForUpdate()
                ->first();

            if (!$kamar) {
                throw new PembayaranDomainException(
                    404,
                    'Data kamar tidak ditemukan.',
                    'ROOM_NOT_FOUND'
                );
            }

            $penghunianAktif = Penghunian::where('id_kamar', $penghunianInput->id_kamar)
                ->where('status', 'aktif')
                ->lockForUpdate()
                ->get();

            if (!$penghunianAktif->firstWhere('id_penghunian', $penghunianInput->id_penghunian)) {
                throw new PembayaranDomainException(
                    422,
                    'Pembayaran hanya dapat dicatat untuk penghunian aktif.',
                    'OCCUPANCY_NOT_ACTIVE'
                );
            }

            $daftarUtama = $penghunianAktif->where('penyewa_utama', true);

            if ($daftarUtama->count() > 1) {
                throw new PembayaranDomainException(
                    422,
                    'Terdapat lebih dari satu penyewa utama pada kamar ini.',
                    'MULTIPLE_PRIMARY_TENANTS'
                );
            }

            $penghunian = $daftarUtama->first();

            if (!$penghunian && $penghunianAktif->count() === 1) {
                $penghunian = $penghunianAktif->first();
                $penghunian->update(['penyewa_utama' => true]);
            }

            if (!$penghunian) {
                throw new PembayaranDomainException(
                    422,
                    'Penyewa utama belum ditentukan.',
                    'PRIMARY_TENANT_NOT_FOUND'
                );
            }

            $penghunian->refresh();

            $jenis = $validated['jenis_pembayaran'];
            $jumlah = round((float) $validated['jumlah'], 2);
            $skema = $penghunian->skema_sewa;
            $totalSewa = round((float) ($penghunian->total_sewa ?? 0), 2);
            $periodeTagihan = null;
            $tenggatManual = null;

            if ($skema === 'bulanan') {
                if (!$penghunian->tenggat_pelunasan) {
                    throw new PembayaranDomainException(
                        422,
                        'Tenggat pembayaran belum tersedia. Lengkapi tanggal masuk dan hitung skema sewa terlebih dahulu.',
                        'DUE_DATE_NOT_SET'
                    );
                }

                $periodeTagihan = Carbon::parse($penghunian->tenggat_pelunasan)
                    ->startOfMonth()
                    ->toDateString();
            }

            if (!in_array($skema, ['bulanan', 'tahunan'], true) || $totalSewa <= 0) {
                throw new PembayaranDomainException(
                    422,
                    'Pilih dan hitung skema sewa terlebih dahulu sebelum mencatat pembayaran.',
                    'RENT_SCHEME_NOT_SET'
                );
            }

            if ($skema === 'bulanan' && $jenis === 'cicilan') {
                throw new PembayaranDomainException(
                    422,
                    'Cicilan hanya diperbolehkan untuk skema sewa tahunan.',
                    'INSTALLMENT_NOT_ALLOWED'
                );
            }

            if ($jenis === 'dp') {
                $idPenghunianAktif = $penghunianAktif->pluck('id_penghunian')->all();

                $sudahAdaDp = Pembayaran::whereIn('id_penghunian', $idPenghunianAktif)
                    ->where('jenis_pembayaran', 'dp')
                    ->where('status', '!=', 'ditolak')
                    ->exists();

                if ($sudahAdaDp) {
                    throw new PembayaranDomainException(
                        422,
                        'DP untuk masa sewa ini sudah pernah dicatat dan belum ditolak.',
                        'DP_ALREADY_EXISTS'
                    );
                }

                $dpMinimum = round((float) ($penghunian->dp_minimum ?? 0), 2);

                if ($dpMinimum <= 0) {
                    throw new PembayaranDomainException(
                        422,
                        'DP minimum belum tersedia. Hitung skema sewa terlebih dahulu.',
                        'DP_MINIMUM_NOT_SET'
                    );
                }

                if ($jumlah > $totalSewa) {
                    throw new PembayaranDomainException(
                        422,
                        'Jumlah DP tidak boleh melebihi total sewa.',
                        'DP_EXCEEDS_RENT',
                        ['sisa_tagihan' => $totalSewa]
                    );
                }

                if ($jumlah < $dpMinimum) {
                    throw new PembayaranDomainException(
                        422,
                        'Pembayaran DP ditolak karena jumlahnya kurang dari DP minimum Rp' .
                            number_format($dpMinimum, 0, ',', '.') . '.',
                        'DP_BELOW_MINIMUM',
                        [
                            'dp_minimum' => $dpMinimum,
                            'jumlah_dp' => $jumlah,
                        ]
                    );
                }

                if (!empty($validated['tenggat_pelunasan']) && $skema !== 'tahunan') {
                    throw new PembayaranDomainException(
                        422,
                        'Pengubahan tenggat melalui form DP hanya berlaku untuk sewa tahunan.',
                        'INVALID_DUE_DATE_SCHEME'
                    );
                }

                if (!empty($validated['tenggat_pelunasan'])) {
                    if (
                        $penghunian->tanggal_mulai &&
                        Carbon::parse($validated['tenggat_pelunasan'])->lt(
                            Carbon::parse($penghunian->tanggal_mulai)
                        )
                    ) {
                        throw new PembayaranDomainException(
                            422,
                            'Tenggat pelunasan tidak boleh sebelum tanggal mulai sewa.',
                            'INVALID_DUE_DATE'
                        );
                    }

                    $tenggatManual = $validated['tenggat_pelunasan'];
                }
            }

            $totalTerbayarSebelum = $this->hitungTotalTerverifikasi(
                $penghunian->id_penghunian,
                $skema,
                $periodeTagihan
            );

            $sisaSebelum = max(0, round($totalSewa - $totalTerbayarSebelum, 2));

            if ($jenis !== 'dp') {
                if ($sisaSebelum <= 0) {
                    throw new PembayaranDomainException(
                        422,
                        'Tagihan sudah lunas. Tidak dapat menambahkan pembayaran lagi.',
                        'BILL_ALREADY_PAID'
                    );
                }

                if ($jumlah > $sisaSebelum) {
                    throw new PembayaranDomainException(
                        422,
                        'Jumlah pembayaran melebihi sisa tagihan.',
                        'PAYMENT_EXCEEDS_REMAINING',
                        ['sisa_tagihan' => $sisaSebelum]
                    );
                }

                if ($jenis === 'cicilan' && $jumlah >= $sisaSebelum) {
                    throw new PembayaranDomainException(
                        422,
                        'Jika membayar seluruh sisa tagihan, pilih jenis pembayaran pelunasan.',
                        'USE_SETTLEMENT_FOR_FULL_PAYMENT',
                        ['sisa_tagihan' => $sisaSebelum]
                    );
                }

                if ($jenis === 'pelunasan' && round($jumlah, 2) !== round($sisaSebelum, 2)) {
                    throw new PembayaranDomainException(
                        422,
                        'Jumlah pelunasan harus sama dengan sisa tagihan.',
                        'INVALID_SETTLEMENT_AMOUNT',
                        ['sisa_tagihan' => $sisaSebelum]
                    );
                }
            }

            $this->tagihanService->terbitkanTagihan($penghunian);

            $pembayaran = Pembayaran::create([
                'id_penghunian' => $penghunian->id_penghunian,
                'jenis_pembayaran' => $jenis,
                'tanggal_bayar' => $validated['tanggal_bayar'] ?? null,
                'periode_tagihan' => $periodeTagihan,
                'jumlah' => $jumlah,
                'metode_pembayaran' => $validated['metode_pembayaran'],
                'bukti_pembayaran' => $validated['bukti_pembayaran'] ?? null,
                'status' => 'terverifikasi',
            ]);

            $this->tagihanService->alokasikanPembayaran($pembayaran);

            if ($tenggatManual !== null) {
                $penghunian->update(['tenggat_pelunasan' => $tenggatManual]);
            }

            $totalTerbayar = $this->hitungTotalTerverifikasi(
                $penghunian->id_penghunian,
                $skema,
                $periodeTagihan
            );

            $sisaTagihan = max(0, round($totalSewa - $totalTerbayar, 2));
            $statusPembayaran = $sisaTagihan <= 0 ? 'lunas' : 'belum_lunas';
            $tenggatBaruOtomatis = null;

            if ($skema === 'bulanan' && $statusPembayaran === 'lunas') {
                $tenggatBaruOtomatis = $this->tenggatSewaService->majukanJikaLunas(
                    $penghunian,
                    $periodeTagihan,
                    $totalTerbayar
                );
            }

            $penghunian->update(['status_pembayaran' => $statusPembayaran]);

            return [
                'message' => $jenis === 'dp'
                    ? 'DP berhasil dicatat.'
                    : 'Pembayaran berhasil dicatat.',
                'data' => [
                    'pembayaran' => $pembayaran->fresh()->load([
                        'penghunian.kamar',
                        'penghunian.penghuni',
                    ]),
                    'total_sewa' => $totalSewa,
                    'total_terbayar' => $totalTerbayar,
                    'sisa_tagihan' => $sisaTagihan,
                    'status_pembayaran' => $statusPembayaran,
                    'periode_tagihan' => $periodeTagihan,
                    'tenggat_pelunasan_baru' => $tenggatBaruOtomatis,
                ],
            ];
        });
    }

    public function update(int $id, array $validated): array
    {
        $pembayaran = Pembayaran::find($id);

        if (!$pembayaran) {
            throw new PembayaranDomainException(
                404,
                'Data pembayaran tidak ditemukan.',
                'NOT_FOUND'
            );
        }

        if ($pembayaran->status === 'terverifikasi') {
            throw new PembayaranDomainException(
                422,
                'Pembayaran yang sudah terverifikasi tidak dapat diubah.',
                'PAYMENT_ALREADY_VERIFIED'
            );
        }

        if (empty($validated)) {
            throw new PembayaranDomainException(
                422,
                'Tidak ada data yang dikirim untuk diperbarui.',
                'VALIDATION_ERROR',
                ['request' => ['Minimal satu field harus dikirim.']]
            );
        }

        $pembayaran->update($validated);

        return [
            'message' => 'Data pembayaran berhasil diperbarui.',
            'data' => $pembayaran->fresh()->load([
                'penghunian.kamar',
                'penghunian.penghuni',
            ]),
        ];
    }

    public function updateStatus(int $id, string $statusBaru): array
    {
        return DB::transaction(function () use ($id, $statusBaru) {
            $pembayaranAwal = Pembayaran::find($id);

            if (!$pembayaranAwal) {
                throw new PembayaranDomainException(
                    404,
                    'Data pembayaran tidak ditemukan.',
                    'PAYMENT_NOT_FOUND'
                );
            }

            $penghunianAwal = Penghunian::find($pembayaranAwal->id_penghunian);

            if (!$penghunianAwal) {
                throw new PembayaranDomainException(
                    404,
                    'Data penghunian tidak ditemukan.',
                    'OCCUPANCY_NOT_FOUND'
                );
            }

            $kamar = Kamar::where('id_kamar', $penghunianAwal->id_kamar)
                ->lockForUpdate()
                ->first();

            if (!$kamar) {
                throw new PembayaranDomainException(
                    404,
                    'Data kamar tidak ditemukan.',
                    'ROOM_NOT_FOUND'
                );
            }

            $penghunianAktif = Penghunian::where('id_kamar', $kamar->id_kamar)
                ->where('status', 'aktif')
                ->lockForUpdate()
                ->get();

            $penghunian = Penghunian::where('id_penghunian', $pembayaranAwal->id_penghunian)
                ->lockForUpdate()
                ->first();

            $pembayaran = Pembayaran::where('id_pembayaran', $id)
                ->lockForUpdate()
                ->first();

            if (!$pembayaran || !$penghunian) {
                throw new PembayaranDomainException(
                    404,
                    'Data pembayaran atau penghunian tidak ditemukan.',
                    'DATA_NOT_FOUND'
                );
            }

            $statusSebelumnya = $pembayaran->status;
            $totalSewa = round((float) ($penghunian->total_sewa ?? 0), 2);
            $skema = $penghunian->skema_sewa;
            $periodeTagihan = null;

            if ($skema === 'bulanan') {
                if ($pembayaran->periode_tagihan) {
                    $periodeTagihan = Carbon::parse($pembayaran->periode_tagihan)
                        ->startOfMonth()
                        ->toDateString();
                } elseif ($penghunian->tenggat_pelunasan) {
                    $periodeTagihan = Carbon::parse($penghunian->tenggat_pelunasan)
                        ->startOfMonth()
                        ->toDateString();
                } elseif ($pembayaran->tanggal_bayar) {
                    $periodeTagihan = Carbon::parse($pembayaran->tanggal_bayar)
                        ->startOfMonth()
                        ->toDateString();
                } else {
                    throw new PembayaranDomainException(
                        422,
                        'Periode tagihan pembayaran belum tersedia.',
                        'BILLING_PERIOD_NOT_SET'
                    );
                }
            }

            if ($statusBaru === 'terverifikasi') {
                if (!in_array($skema, ['bulanan', 'tahunan'], true) || $totalSewa <= 0) {
                    throw new PembayaranDomainException(
                        422,
                        'Skema sewa dan total sewa belum dihitung.',
                        'RENT_SCHEME_NOT_SET'
                    );
                }

                if ($skema === 'bulanan' && $pembayaran->jenis_pembayaran === 'cicilan') {
                    throw new PembayaranDomainException(
                        422,
                        'Cicilan hanya tersedia untuk skema tahunan.',
                        'INSTALLMENT_NOT_ALLOWED'
                    );
                }

                if ($pembayaran->jenis_pembayaran === 'dp') {
                    $dpMinimum = round((float) ($penghunian->dp_minimum ?? 0), 2);
                    $jumlahDp = round((float) $pembayaran->jumlah, 2);

                    if ($dpMinimum <= 0) {
                        throw new PembayaranDomainException(
                            422,
                            'DP minimum belum dihitung.',
                            'DP_MINIMUM_NOT_SET'
                        );
                    }

                    if ($jumlahDp < $dpMinimum) {
                        throw new PembayaranDomainException(
                            422,
                            'DP tidak dapat diverifikasi karena jumlahnya kurang dari DP minimum Rp' .
                                number_format($dpMinimum, 0, ',', '.') . '.',
                            'DP_BELOW_MINIMUM',
                            [
                                'dp_minimum' => $dpMinimum,
                                'jumlah_dp' => $jumlahDp,
                            ]
                        );
                    }

                    $idPenghunianAktif = $penghunianAktif->pluck('id_penghunian')->all();

                    $dpLain = Pembayaran::whereIn('id_penghunian', $idPenghunianAktif)
                        ->where('jenis_pembayaran', 'dp')
                        ->where('status', '!=', 'ditolak')
                        ->where('id_pembayaran', '!=', $pembayaran->id_pembayaran)
                        ->exists();

                    if ($dpLain) {
                        throw new PembayaranDomainException(
                            422,
                            'DP lain sudah tercatat untuk masa sewa kamar ini.',
                            'DP_ALREADY_EXISTS'
                        );
                    }
                }

                $totalPembayaranLain = $this->hitungTotalTerverifikasi(
                    $penghunian->id_penghunian,
                    $skema,
                    $periodeTagihan,
                    $pembayaran->id_pembayaran
                );

                $sisaSebelum = max(0, round($totalSewa - $totalPembayaranLain, 2));
                $jumlah = round((float) $pembayaran->jumlah, 2);

                if ($jumlah > $sisaSebelum) {
                    throw new PembayaranDomainException(
                        422,
                        'Verifikasi pembayaran menyebabkan jumlah pembayaran melebihi sisa tagihan.',
                        'PAYMENT_EXCEEDS_REMAINING',
                        ['sisa_tagihan' => $sisaSebelum]
                    );
                }

                if ($pembayaran->jenis_pembayaran === 'pelunasan' && round($jumlah, 2) !== round($sisaSebelum, 2)) {
                    throw new PembayaranDomainException(
                        422,
                        'Jumlah pelunasan harus sama dengan sisa tagihan.',
                        'INVALID_FINAL_PAYMENT_AMOUNT',
                        ['sisa_tagihan' => $sisaSebelum]
                    );
                }

                if ($pembayaran->jenis_pembayaran === 'cicilan' && $jumlah >= $sisaSebelum) {
                    throw new PembayaranDomainException(
                        422,
                        'Jika membayar seluruh sisa tagihan, pilih jenis pembayaran pelunasan.',
                        'USE_SETTLEMENT_FOR_FULL_PAYMENT',
                        ['sisa_tagihan' => $sisaSebelum]
                    );
                }
            }

            $pembayaran->update(['status' => $statusBaru]);

            if ($statusSebelumnya === 'terverifikasi' && $statusBaru !== 'terverifikasi') {
                $this->tagihanService->batalkanAlokasiPembayaran($pembayaran);
            }

            if ($statusBaru === 'terverifikasi' && $statusSebelumnya !== 'terverifikasi') {
                $this->tagihanService->alokasikanPembayaran($pembayaran);
            }

            $totalTerbayar = $this->hitungTotalTerverifikasi(
                $penghunian->id_penghunian,
                $skema,
                $periodeTagihan
            );

            $sisaTagihan = max(0, round($totalSewa - $totalTerbayar, 2));
            $statusPembayaran = ($totalSewa > 0 && $sisaTagihan <= 0) ? 'lunas' : 'belum_lunas';
            $tenggatBaruOtomatis = null;

            if (
                $skema === 'bulanan' &&
                $statusSebelumnya !== 'terverifikasi' &&
                $statusBaru === 'terverifikasi' &&
                $statusPembayaran === 'lunas'
            ) {
                $tenggatBaruOtomatis = $this->tenggatSewaService->majukanJikaLunas(
                    $penghunian,
                    $periodeTagihan,
                    $totalTerbayar
                );
            }

            $penghunian->update(['status_pembayaran' => $statusPembayaran]);

            return [
                'message' => 'Status pembayaran berhasil diperbarui.',
                'data' => [
                    'pembayaran' => $pembayaran->fresh()->load([
                        'penghunian.kamar',
                        'penghunian.penghuni',
                    ]),
                    'total_sewa' => $totalSewa,
                    'total_terbayar' => $totalTerbayar,
                    'sisa_tagihan' => $sisaTagihan,
                    'status_pembayaran' => $statusPembayaran,
                    'periode_tagihan' => $skema === 'bulanan' ? $periodeTagihan : null,
                    'tenggat_pelunasan_baru' => $tenggatBaruOtomatis,
                ],
            ];
        });
    }

    private function hitungTotalTerverifikasi(
        int $idPenghunian,
        ?string $skema,
        ?string $periodeTagihan,
        ?int $excludeIdPembayaran = null
    ): float {
        $query = Pembayaran::where('id_penghunian', $idPenghunian)
            ->where('status', 'terverifikasi');

        if ($excludeIdPembayaran !== null) {
            $query->where('id_pembayaran', '!=', $excludeIdPembayaran);
        }

        if ($skema === 'bulanan' && $periodeTagihan) {
            $query->whereDate('periode_tagihan', $periodeTagihan);
        }

        return round((float) $query->sum('jumlah'), 2);
    }
}
