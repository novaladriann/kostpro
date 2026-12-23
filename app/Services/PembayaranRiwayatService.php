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
use Illuminate\Support\Facades\DB;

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
        $detail = $this->detailById($id);

        if (!$detail) {
            throw new PembayaranDomainException(
                404,
                'Data pembayaran tidak ditemukan.',
                'NOT_FOUND'
            );
        }

        return [
            'message' => 'Detail pembayaran berhasil diambil.',
            'data' => $detail,
        ];
    }

    public function detailUntukPembayaran(Pembayaran $pembayaran): array
    {
        return $this->detailById((int) $pembayaran->id_pembayaran) ?? [];
    }

    /**
     * Mengambil detail lengkap pembayaran + rangkaian DP->Lunas dalam 2 query SQL
     * (menghindari N+1 Eloquent & hidden accessor query pada TiDB Cloud).
     */
    public function detailById(int $id): ?array
    {
        $row = DB::table('pembayaran as p')
            ->leftJoin('penghunian as ph', 'ph.id_penghunian', '=', 'p.id_penghunian')
            ->leftJoin('kamar as k', 'k.id_kamar', '=', 'ph.id_kamar')
            ->leftJoin('kos', 'kos.id_kost', '=', 'k.id_kost')
            ->leftJoin('penghuni as pg', 'pg.id_penghuni', '=', 'ph.id_penghuni')
            ->leftJoin('alokasi_pembayaran as ap', 'ap.id_pembayaran', '=', 'p.id_pembayaran')
            ->leftJoin('tagihan as t', 't.id_tagihan', '=', 'ap.id_tagihan')
            ->where('p.id_pembayaran', $id)
            ->select([
                'p.id_pembayaran',
                'p.id_penghunian',
                'p.jenis_pembayaran',
                'p.tanggal_bayar',
                'p.periode_tagihan',
                'p.jumlah',
                'p.metode_pembayaran',
                'p.bukti_pembayaran',
                'p.status',
                'p.created_at',
                'p.updated_at',
                'ph.id_kamar as ph_id_kamar',
                'ph.id_penghuni as ph_id_penghuni',
                'ph.tanggal_mulai as ph_tanggal_mulai',
                'ph.tanggal_selesai as ph_tanggal_selesai',
                'ph.status as ph_status',
                'ph.penyewa_utama as ph_penyewa_utama',
                'ph.skema_sewa as ph_skema_sewa',
                'ph.total_sewa as ph_total_sewa',
                'ph.dp_minimum as ph_dp_minimum',
                'ph.tenggat_pelunasan as ph_tenggat_pelunasan',
                'ph.status_pembayaran as ph_status_pembayaran',
                'k.no_kamar as k_no_kamar',
                'k.lantai as k_lantai',
                'k.tipe_kamar as k_tipe_kamar',
                'k.harga as k_harga',
                'k.id_kost as k_id_kost',
                'kos.nama_kost as kos_nama_kost',
                'kos.alamat as kos_alamat',
                'pg.nama_penghuni as pg_nama_penghuni',
                'pg.no_telepon as pg_no_telepon',
                'pg.email as pg_email',
                't.id_tagihan as t_id_tagihan',
                't.jenis_tagihan as t_jenis_tagihan',
                't.periode as t_periode',
                't.jatuh_tempo as t_jatuh_tempo',
                't.jumlah_tagihan as t_jumlah_tagihan',
                't.jumlah_terbayar as t_jumlah_terbayar',
                't.sisa_tagihan as t_sisa_tagihan',
                't.status as t_status',
            ])
            ->first();

        if (!$row) {
            return null;
        }

        $skema = $row->ph_skema_sewa;
        $tagihan = $row->t_id_tagihan ? (object) [
            'id_tagihan' => $row->t_id_tagihan,
            'jenis_tagihan' => $row->t_jenis_tagihan,
            'periode' => $row->t_periode,
            'jatuh_tempo' => $row->t_jatuh_tempo,
            'jumlah_tagihan' => $row->t_jumlah_tagihan,
            'jumlah_terbayar' => $row->t_jumlah_terbayar,
            'sisa_tagihan' => $row->t_sisa_tagihan,
            'status' => $row->t_status,
        ] : null;

        if ($tagihan) {
            $peerPembayaran = DB::table('pembayaran as p')
                ->where(function ($q) use ($row, $tagihan) {
                    $q->where('p.id_pembayaran', $row->id_pembayaran)
                        ->orWhereExists(function ($sub) use ($tagihan) {
                            $sub->select(DB::raw(1))
                                ->from('alokasi_pembayaran as ap')
                                ->whereColumn('ap.id_pembayaran', 'p.id_pembayaran')
                                ->where('ap.id_tagihan', $tagihan->id_tagihan);
                        });
                })
                ->orderBy('p.tanggal_bayar')
                ->orderBy('p.id_pembayaran')
                ->get([
                    'p.id_pembayaran',
                    'p.jenis_pembayaran',
                    'p.tanggal_bayar',
                    'p.jumlah',
                    'p.metode_pembayaran',
                    'p.status',
                    'p.created_at',
                ]);
        } elseif ($skema === 'tahunan') {
            $tagihan = DB::table('tagihan')
                ->where('id_penghunian', $row->id_penghunian)
                ->where('jenis_tagihan', 'tahunan')
                ->first();

            $peerPembayaran = DB::table('pembayaran')
                ->where('id_penghunian', $row->id_penghunian)
                ->orderBy('tanggal_bayar')
                ->orderBy('id_pembayaran')
                ->get([
                    'id_pembayaran',
                    'jenis_pembayaran',
                    'tanggal_bayar',
                    'jumlah',
                    'metode_pembayaran',
                    'status',
                    'created_at',
                ]);
        } elseif ($skema === 'bulanan' && $row->periode_tagihan) {
            $periodeStr = Carbon::parse($row->periode_tagihan)
                ->startOfMonth()
                ->toDateString();

            $tagihan = DB::table('tagihan')
                ->where('id_penghunian', $row->id_penghunian)
                ->whereDate('periode', $periodeStr)
                ->first();

            $peerPembayaran = DB::table('pembayaran')
                ->where('id_penghunian', $row->id_penghunian)
                ->whereDate('periode_tagihan', $periodeStr)
                ->orderBy('tanggal_bayar')
                ->orderBy('id_pembayaran')
                ->get([
                    'id_pembayaran',
                    'jenis_pembayaran',
                    'tanggal_bayar',
                    'jumlah',
                    'metode_pembayaran',
                    'status',
                    'created_at',
                ]);
        } else {
            $peerPembayaran = collect([$row]);
        }

        $aktifPeers = $peerPembayaran->filter(fn ($item) => $item->status !== 'ditolak');
        $adaDpAtauCicilan = in_array($row->jenis_pembayaran, ['dp', 'cicilan'], true)
            || $aktifPeers->contains(fn ($item) => in_array($item->jenis_pembayaran, ['dp', 'cicilan'], true));

        $isRangkaianAwal = $adaDpAtauCicilan || $aktifPeers->count() > 1;

        $rangkaian = $isRangkaianAwal
            ? $peerPembayaran->map(fn ($item) => [
                'id_pembayaran' => (int) $item->id_pembayaran,
                'jenis_pembayaran' => $item->jenis_pembayaran,
                'tanggal_bayar' => $item->tanggal_bayar
                    ? Carbon::parse($item->tanggal_bayar)->toDateString()
                    : ($item->created_at ? Carbon::parse($item->created_at)->toDateString() : null),
                'jumlah' => (float) $item->jumlah,
                'metode_pembayaran' => $item->metode_pembayaran ?? '-',
                'status' => $item->status,
                'is_current' => (int) $item->id_pembayaran === (int) $row->id_pembayaran,
            ])->values()->all()
            : [];

        $terbayarPeers = round((float) $peerPembayaran->where('status', 'terverifikasi')->sum('jumlah'), 2);
        $jumlahTagihan = $tagihan
            ? (float) $tagihan->jumlah_tagihan
            : (float) ($row->ph_total_sewa ?? $row->jumlah ?? 0);
        $jumlahTerbayar = $tagihan
            ? (float) $tagihan->jumlah_terbayar
            : $terbayarPeers;
        $sisaTagihan = $tagihan
            ? (float) $tagihan->sisa_tagihan
            : max(0.0, round($jumlahTagihan - $jumlahTerbayar, 2));
        $statusTagihan = $tagihan?->status
            ?? ($sisaTagihan <= 0 && $jumlahTagihan > 0
                ? 'sudah_lunas'
                : ($jumlahTerbayar > 0 ? 'belum_lunas' : 'belum_bayar'));

        $periodeLabel = '-';
        if ($tagihan?->periode) {
            $periodeLabel = $this->formatBulanTahunId(Carbon::parse($tagihan->periode));
        } elseif ($tagihan?->jenis_tagihan === 'tahunan' || $skema === 'tahunan') {
            $periodeLabel = 'Sewa Tahunan';
        } elseif ($row->periode_tagihan) {
            $periodeLabel = $this->formatBulanTahunId(Carbon::parse($row->periode_tagihan));
        }

        $buktiUrl = null;
        if (!empty($row->bukti_pembayaran)) {
            $buktiPath = trim((string) $row->bukti_pembayaran);
            $buktiUrl = (preg_match('#^https?://#i', $buktiPath) || str_starts_with($buktiPath, '/'))
                ? $buktiPath
                : asset('storage/' . ltrim($buktiPath, '/'));
        }

        $penghunianData = $row->id_penghunian ? [
            'id_penghunian' => (int) $row->id_penghunian,
            'id_kamar' => $row->ph_id_kamar !== null ? (int) $row->ph_id_kamar : null,
            'id_penghuni' => $row->ph_id_penghuni !== null ? (int) $row->ph_id_penghuni : null,
            'tanggal_mulai' => $row->ph_tanggal_mulai,
            'tanggal_selesai' => $row->ph_tanggal_selesai,
            'status' => $row->ph_status,
            'penyewa_utama' => (bool) $row->ph_penyewa_utama,
            'skema_sewa' => $row->ph_skema_sewa,
            'total_sewa' => $row->ph_total_sewa !== null ? (float) $row->ph_total_sewa : null,
            'dp_minimum' => $row->ph_dp_minimum !== null ? (float) $row->ph_dp_minimum : null,
            'tenggat_pelunasan' => $row->ph_tenggat_pelunasan,
            'status_pembayaran' => $row->ph_status_pembayaran,
            'kamar' => $row->ph_id_kamar !== null ? [
                'id_kamar' => (int) $row->ph_id_kamar,
                'no_kamar' => $row->k_no_kamar,
                'lantai' => $row->k_lantai !== null ? (int) $row->k_lantai : null,
                'tipe_kamar' => $row->k_tipe_kamar,
                'harga' => $row->k_harga !== null ? (float) $row->k_harga : null,
                'id_kost' => $row->k_id_kost !== null ? (int) $row->k_id_kost : null,
                'kos' => $row->k_id_kost !== null ? [
                    'id_kost' => (int) $row->k_id_kost,
                    'nama_kost' => $row->kos_nama_kost,
                    'alamat' => $row->kos_alamat,
                ] : null,
            ] : null,
            'penghuni' => $row->ph_id_penghuni !== null ? [
                'id_penghuni' => (int) $row->ph_id_penghuni,
                'nama_penghuni' => $row->pg_nama_penghuni,
                'no_telepon' => $row->pg_no_telepon,
                'email' => $row->pg_email,
            ] : null,
        ] : null;

        return [
            'id_pembayaran' => (int) $row->id_pembayaran,
            'id_penghunian' => $row->id_penghunian !== null ? (int) $row->id_penghunian : null,
            'jenis_pembayaran' => $row->jenis_pembayaran,
            'tanggal_bayar' => $row->tanggal_bayar
                ? Carbon::parse($row->tanggal_bayar)->toDateString()
                : null,
            'periode_tagihan' => $row->periode_tagihan
                ? Carbon::parse($row->periode_tagihan)->toDateString()
                : null,
            'jumlah' => number_format((float) $row->jumlah, 2, '.', ''),
            'metode_pembayaran' => $row->metode_pembayaran,
            'bukti_pembayaran' => $row->bukti_pembayaran,
            'status' => $row->status,
            'created_at' => $row->created_at,
            'updated_at' => $row->updated_at,
            'penghunian' => $penghunianData,
            'nomor_referensi' => 'KP-' . str_pad((string) $row->id_pembayaran, 5, '0', STR_PAD_LEFT),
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
            'struk_url' => route('pembayaran.struk', ['id' => $row->id_pembayaran]),
        ];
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
