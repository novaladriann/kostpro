<?php

namespace App\Services;

use App\Exceptions\PembayaranDomainException;
use App\Models\AlokasiPembayaran;
use App\Models\Kamar;
use App\Models\Pembayaran;
use App\Models\Penghunian;
use App\Models\Tagihan;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class PembayaranRiwayatService
{
    public function index(array $input, bool $showAll): array
    {
        $query = Pembayaran::with([
            'penghunian.kamar',
            'penghunian.penghuni',
        ]);

        $jenis = $this->normalizeListFilter($input['jenis_pembayaran'] ?? []);
        if (!empty($jenis)) {
            $query->whereIn('jenis_pembayaran', $jenis);
        }

        $status = $this->normalizeListFilter($input['status'] ?? []);
        if (!empty($status)) {
            $query->whereIn('status', $status);
        }

        $metode = $this->normalizeListFilter($input['metode_pembayaran'] ?? []);
        if (!empty($metode)) {
            $query->whereIn('metode_pembayaran', $metode);
        }

        $keyword = trim((string) ($input['q'] ?? ($input['search'] ?? '')));
        if ($keyword !== '') {
            $query->whereHas('penghunian.penghuni', function ($q) use ($keyword) {
                $q->where('nama_penghuni', 'like', '%' . addcslashes($keyword, '%_\\') . '%');
            });
        }

        if (!empty($input['tanggal_mulai'])) {
            $query->whereDate('tanggal_bayar', '>=', $input['tanggal_mulai']);
        }

        if (!empty($input['tanggal_selesai'])) {
            $query->whereDate('tanggal_bayar', '<=', $input['tanggal_selesai']);
        }

        $baseQuery = $query
            ->orderByDesc('tanggal_bayar')
            ->orderByDesc('created_at');

        if ($showAll) {
            $rows = $baseQuery->get();
            $total = $rows->count();

            $pagination = [
                'total' => $total,
                'per_page' => 'all',
                'current_page' => 1,
                'last_page' => 1,
                'from' => $total > 0 ? 1 : null,
                'to' => $total > 0 ? $total : null,
                'show_all' => true,
            ];
        } else {
            $perPage = max(1, min((int) ($input['per_page'] ?? 10), 100));
            $page = max(1, (int) ($input['page'] ?? 1));

            $paginator = $baseQuery->paginate($perPage, ['*'], 'page', $page);
            $rows = $paginator->items();

            $pagination = [
                'total' => $paginator->total(),
                'per_page' => $paginator->perPage(),
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
                'show_all' => false,
            ];
        }

        return [
            'message' => 'Data pembayaran berhasil diambil.',
            'data' => $rows,
            'pagination' => $pagination,
        ];
    }

    public function show(int $id): array
    {
        $pembayaran = Pembayaran::with([
            'penghunian.kamar.kos',
            'penghunian.penghuni',
            'alokasiTagihan.tagihan',
        ])->find($id);

        if (!$pembayaran) {
            throw new PembayaranDomainException(
                404,
                'Data pembayaran tidak ditemukan.',
                'NOT_FOUND'
            );
        }

        return [
            'message' => 'Detail pembayaran berhasil diambil.',
            'data' => $this->detailUntukPembayaran($pembayaran),
        ];
    }

    public function detailUntukPembayaran(Pembayaran $pembayaran): array
    {
        $pembayaran->loadMissing([
            'penghunian.kamar.kos',
            'penghunian.penghuni',
            'alokasiTagihan.tagihan',
        ]);

        $tagihanTerkait = $pembayaran->alokasiTagihan->first()?->tagihan;
        $skema = $pembayaran->penghunian?->skema_sewa;

        if ($tagihanTerkait) {
            $peerIds = AlokasiPembayaran::where('id_tagihan', $tagihanTerkait->id_tagihan)
                ->pluck('id_pembayaran')
                ->push($pembayaran->id_pembayaran)
                ->unique()
                ->all();

            $peerPembayaran = Pembayaran::whereIn('id_pembayaran', $peerIds)
                ->orderBy('tanggal_bayar')
                ->orderBy('id_pembayaran')
                ->get();
        } elseif ($skema === 'tahunan') {
            $tagihanTerkait = Tagihan::where('id_penghunian', $pembayaran->id_penghunian)
                ->where('jenis_tagihan', 'tahunan')
                ->first();

            $peerPembayaran = Pembayaran::where('id_penghunian', $pembayaran->id_penghunian)
                ->orderBy('tanggal_bayar')
                ->orderBy('id_pembayaran')
                ->get();
        } elseif ($skema === 'bulanan' && $pembayaran->periode_tagihan) {
            $periodeStr = Carbon::parse($pembayaran->periode_tagihan)
                ->startOfMonth()
                ->toDateString();

            $tagihanTerkait = Tagihan::where('id_penghunian', $pembayaran->id_penghunian)
                ->whereDate('periode', $periodeStr)
                ->first();

            $peerPembayaran = Pembayaran::where('id_penghunian', $pembayaran->id_penghunian)
                ->whereDate('periode_tagihan', $periodeStr)
                ->orderBy('tanggal_bayar')
                ->orderBy('id_pembayaran')
                ->get();
        } else {
            $peerPembayaran = new Collection([$pembayaran]);
        }

        $aktifPeers = $peerPembayaran->filter(fn (Pembayaran $item) => $item->status !== 'ditolak');
        $adaDpAtauCicilan = in_array($pembayaran->jenis_pembayaran, ['dp', 'cicilan'], true)
            || $aktifPeers->contains(fn (Pembayaran $item) => in_array($item->jenis_pembayaran, ['dp', 'cicilan'], true));

        $isRangkaianAwal = $adaDpAtauCicilan || $aktifPeers->count() > 1;

        $rangkaian = $isRangkaianAwal
            ? $peerPembayaran->map(fn (Pembayaran $item) => [
                'id_pembayaran' => $item->id_pembayaran,
                'jenis_pembayaran' => $item->jenis_pembayaran,
                'tanggal_bayar' => $item->tanggal_bayar
                    ? Carbon::parse($item->tanggal_bayar)->toDateString()
                    : $item->created_at?->toDateString(),
                'jumlah' => (float) $item->jumlah,
                'metode_pembayaran' => $item->metode_pembayaran ?? '-',
                'status' => $item->status,
                'is_current' => $item->id_pembayaran === $pembayaran->id_pembayaran,
            ])->values()->all()
            : [];

        $terbayarPeers = round((float) $peerPembayaran->where('status', 'terverifikasi')->sum('jumlah'), 2);
        $jumlahTagihan = $tagihanTerkait
            ? (float) $tagihanTerkait->jumlah_tagihan
            : (float) ($pembayaran->penghunian?->total_sewa ?? $pembayaran->jumlah ?? 0);
        $jumlahTerbayar = $tagihanTerkait
            ? (float) $tagihanTerkait->jumlah_terbayar
            : $terbayarPeers;
        $sisaTagihan = $tagihanTerkait
            ? (float) $tagihanTerkait->sisa_tagihan
            : max(0.0, round($jumlahTagihan - $jumlahTerbayar, 2));
        $statusTagihan = $tagihanTerkait?->status
            ?? ($sisaTagihan <= 0 && $jumlahTagihan > 0
                ? 'sudah_lunas'
                : ($jumlahTerbayar > 0 ? 'belum_lunas' : 'belum_bayar'));

        $periodeLabel = '-';
        if ($tagihanTerkait?->periode) {
            $periodeLabel = $this->formatBulanTahunId(Carbon::parse($tagihanTerkait->periode));
        } elseif ($tagihanTerkait?->jenis_tagihan === 'tahunan' || $skema === 'tahunan') {
            $periodeLabel = 'Sewa Tahunan';
        } elseif ($pembayaran->periode_tagihan) {
            $periodeLabel = $this->formatBulanTahunId(Carbon::parse($pembayaran->periode_tagihan));
        }

        $buktiUrl = null;
        if (!empty($pembayaran->bukti_pembayaran)) {
            $buktiPath = trim((string) $pembayaran->bukti_pembayaran);
            $buktiUrl = (preg_match('#^https?://#i', $buktiPath) || str_starts_with($buktiPath, '/'))
                ? $buktiPath
                : asset('storage/' . ltrim($buktiPath, '/'));
        }

        return array_merge($pembayaran->toArray(), [
            'nomor_referensi' => 'KP-' . str_pad((string) $pembayaran->id_pembayaran, 5, '0', STR_PAD_LEFT),
            'periode_label' => $periodeLabel,
            'bukti_pembayaran_url' => $buktiUrl,
            'is_rangkaian_awal' => $isRangkaianAwal,
            'rangkaian_pembayaran' => $rangkaian,
            'ringkasan_tagihan' => [
                'jumlah_tagihan' => $jumlahTagihan,
                'jumlah_terbayar' => $jumlahTerbayar,
                'sisa_tagihan' => $sisaTagihan,
                'status' => $statusTagihan,
            ],
            'struk_url' => route('pembayaran.struk', ['id' => $pembayaran->id_pembayaran]),
        ]);
    }

    public function riwayat(array $validated): array
    {
        $pembayaran = $this->riwayatPembayaranQuery($validated)
            ->orderByDesc('tanggal_bayar')
            ->orderByDesc('id_pembayaran')
            ->get();

        $data = $this->formatRiwayatPembayaran($pembayaran);

        return [
            'message' => $data->isEmpty()
                ? 'Belum ada pembayaran.'
                : 'Riwayat pembayaran berhasil diambil.',
            'data' => $data,
        ];
    }

    public function riwayatPerKamar(int $idKamar): array
    {
        if ($idKamar < 1) {
            throw new PembayaranDomainException(
                422,
                'ID kamar minimal 1.',
                'VALIDATION_ERROR',
                ['id_kamar' => ['ID kamar harus berupa bilangan bulat minimal 1.']]
            );
        }

        $kamar = Kamar::find($idKamar);

        if (!$kamar) {
            throw new PembayaranDomainException(
                404,
                'Kamar tidak ditemukan.',
                'NOT_FOUND'
            );
        }

        $penghunianKamar = Penghunian::with('penghuni')
            ->where('id_kamar', $idKamar)
            ->get();

        $idPenghunian = $penghunianKamar->pluck('id_penghunian')->all();

        $utama = $penghunianKamar
            ->where('status', 'aktif')
            ->firstWhere('penyewa_utama', true);

        if (!$utama) {
            $penghuniAktif = $penghunianKamar->where('status', 'aktif');
            if ($penghuniAktif->count() === 1) {
                $utama = $penghuniAktif->first();
            }
        }

        $pembayaran = Pembayaran::with(['penghunian.penghuni'])
            ->whereIn('id_penghunian', $idPenghunian)
            ->orderByDesc('tanggal_bayar')
            ->orderByDesc('id_pembayaran')
            ->get();

        $alokasiPerPembayaran = AlokasiPembayaran::with('tagihan')
            ->whereIn('id_pembayaran', $pembayaran->pluck('id_pembayaran')->all())
            ->get()
            ->groupBy('id_pembayaran');

        $dataPembayaran = $pembayaran->map(function ($item) use ($alokasiPerPembayaran, $kamar) {
            $alokasi = $alokasiPerPembayaran->get($item->id_pembayaran, collect());

            $daftarAlokasi = $alokasi->map(function ($itemAlokasi) {
                $tagihan = $itemAlokasi->tagihan;

                return [
                    'id_tagihan' => $tagihan?->id_tagihan,
                    'periode' => $tagihan?->periode
                        ? Carbon::parse($tagihan->periode)->toDateString()
                        : 'Tahunan',
                    'jumlah_dialokasikan' => (float) $itemAlokasi->jumlah_dialokasikan,
                ];
            })->values();

            $periodeAlokasi = $alokasi
                ->map(fn ($itemAlokasi) => $itemAlokasi->tagihan?->periode
                    ? Carbon::parse($itemAlokasi->tagihan->periode)->toDateString()
                    : null)
                ->filter()
                ->unique()
                ->values();

            $periode = $alokasi->count() === 1 && $periodeAlokasi->count() === 1
                ? $periodeAlokasi->first()
                : null;

            return [
                'id_pembayaran' => $item->id_pembayaran,
                'id_penghunian' => $item->id_penghunian,
                'nama_penghuni' => $item->penghunian?->penghuni?->nama_penghuni ?? '-',
                'no_kamar' => $kamar->no_kamar,
                'periode' => $periode,
                'jumlah_dibayar' => (float) $item->jumlah,
                'tanggal_bayar' => $item->tanggal_bayar
                    ? Carbon::parse($item->tanggal_bayar)->toDateString()
                    : $item->created_at?->toDateString(),
                'metode_pembayaran' => $item->metode_pembayaran ?? '-',
                'alokasi_tagihan' => $daftarAlokasi,
            ];
        })->values();

        return [
            'message' => $dataPembayaran->isEmpty()
                ? 'Belum ada pembayaran.'
                : 'Riwayat pembayaran kamar berhasil diambil.',
            'data' => [
                'id_kamar' => $kamar->id_kamar,
                'no_kamar' => $kamar->no_kamar,
                'penyewa_utama' => $utama?->penghuni?->nama_penghuni,
                'pembayaran' => $dataPembayaran,
            ],
        ];
    }

    private function formatBulanTahunId(Carbon $date): string
    {
        $bulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        return ($bulan[$date->month] ?? $date->format('F')) . ' ' . $date->year;
    }

    private function normalizeListFilter(mixed $value): array
    {
        $items = is_array($value) ? $value : [$value];

        return array_values(array_filter(
            $items,
            fn ($item) => $item !== null && $item !== ''
        ));
    }

    private function riwayatPembayaranQuery(array $validated, ?int $idKamar = null): Builder
    {
        $query = Pembayaran::with([
            'penghunian.penghuni',
            'penghunian.kamar',
            'alokasiTagihan.tagihan',
        ]);

        if ($idKamar !== null) {
            $query->whereHas('penghunian', fn ($q) => $q->where('id_kamar', $idKamar));
        }

        if (!empty($validated['skema_sewa'])) {
            $query->whereHas('penghunian', fn ($q) => $q->where('skema_sewa', $validated['skema_sewa']));
        }

        if (!empty($validated['lantai'])) {
            $query->whereHas('penghunian.kamar', fn ($q) => $q->where('lantai', $validated['lantai']));
        }

        if (!empty($validated['periode'])) {
            $today = Carbon::today();
            [$awal, $akhir] = match ($validated['periode']) {
                'bulan_ini' => [$today->copy()->startOfMonth(), $today->copy()->endOfMonth()],
                'bulan_lalu' => [
                    $today->copy()->subMonthNoOverflow()->startOfMonth(),
                    $today->copy()->subMonthNoOverflow()->endOfMonth(),
                ],
                '6_bulan_lalu' => [
                    $today->copy()->subMonthsNoOverflow(5)->startOfMonth(),
                    $today->copy()->endOfMonth(),
                ],
                'tahun_ini' => [$today->copy()->startOfYear(), $today->copy()->endOfYear()],
                'tahun_lalu' => [
                    $today->copy()->subYear()->startOfYear(),
                    $today->copy()->subYear()->endOfYear(),
                ],
                '2_tahun_lalu' => [
                    $today->copy()->subYears(2)->startOfYear(),
                    $today->copy()->subYears(2)->endOfYear(),
                ],
                default => [null, null],
            };

            if ($awal && $akhir) {
                $query->whereHas('alokasiTagihan.tagihan', function ($q) use ($awal, $akhir) {
                    $q->whereBetween('periode', [$awal->toDateString(), $akhir->toDateString()]);
                });
            }
        }

        return $query;
    }

    private function formatRiwayatPembayaran(Collection $pembayaran)
    {
        return $pembayaran->map(function ($item) {
            $alokasi = $item->alokasiTagihan->map(function ($data) {
                $tagihan = $data->tagihan;

                return [
                    'id_tagihan' => $tagihan->id_tagihan ?? null,
                    'periode' => ($tagihan && $tagihan->periode)
                        ? Carbon::parse($tagihan->periode)->translatedFormat('F Y')
                        : '-',
                    'jumlah_dialokasikan' => (float) $data->jumlah_dialokasikan,
                ];
            })->values();

            $periode = $alokasi
                ->pluck('periode')
                ->filter(fn ($value) => $value !== '-')
                ->unique()
                ->implode(', ');

            if ($periode === '' && $item->periode_tagihan) {
                $periode = Carbon::parse($item->periode_tagihan)->translatedFormat('F Y');
            }

            return [
                'id_pembayaran' => $item->id_pembayaran,
                'id_penghunian' => $item->id_penghunian,
                'nama_penghuni' => $item->penghunian->penghuni->nama_penghuni ?? '-',
                'no_kamar' => $item->penghunian->kamar->no_kamar ?? '-',
                'jenis_tagihan' => $item->penghunian->skema_sewa ?? '-',
                'jenis_pembayaran' => $item->jenis_pembayaran,
                'tanggal_bayar' => $item->tanggal_bayar
                    ? Carbon::parse($item->tanggal_bayar)->toDateString()
                    : null,
                'periode' => $periode !== '' ? $periode : '-',
                'jumlah_dibayar' => (float) $item->jumlah,
                'metode_pembayaran' => $item->metode_pembayaran,
                'status' => $item->status,
                'alokasi_tagihan' => $alokasi,
            ];
        })->values();
    }
}
