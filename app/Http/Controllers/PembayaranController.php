<?php

namespace App\Http\Controllers;

use App\Http\Requests\Pembayaran\IndexPembayaranRequest;
use App\Http\Requests\Pembayaran\PerKamarPembayaranRequest;
use App\Http\Requests\Pembayaran\RiwayatPembayaranRequest;
use App\Http\Requests\Pembayaran\StorePembayaranRequest;
use App\Http\Requests\Pembayaran\UpdatePembayaranRequest;
use App\Http\Requests\Pembayaran\UpdateStatusPembayaranRequest;
use App\Models\Pembayaran;
use App\Models\Penghunian;
use App\Services\PembayaranPerKamarService;
use App\Services\PembayaranRiwayatService;
use App\Services\PembayaranService;
use App\Support\Terbilang;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class PembayaranController extends Controller
{
    public function __construct(
        private PembayaranService $pembayaranService,
        private PembayaranPerKamarService $pembayaranPerKamarService,
        private PembayaranRiwayatService $pembayaranRiwayatService
    ) {
    }

    public function index(IndexPembayaranRequest $request): JsonResponse
    {
        $showAll = $request->boolean('tampilkan_semua')
            || strtolower((string) $request->input('per_page')) === 'all';

        return response()->json(
            $this->pembayaranRiwayatService->index($request->all(), $showAll)
        );
    }

    public function show(int $id): JsonResponse
    {
        return response()->json(
            $this->pembayaranRiwayatService->show($id)
        );
    }

    public function store(StorePembayaranRequest $request): JsonResponse
    {
        return response()->json(
            $this->pembayaranService->store($request->validated()),
            201
        );
    }

    public function update(UpdatePembayaranRequest $request, int $id): JsonResponse
    {
        return response()->json(
            $this->pembayaranService->update($id, $request->validated())
        );
    }

    public function updateStatus(UpdateStatusPembayaranRequest $request, int $id): JsonResponse
    {
        return response()->json(
            $this->pembayaranService->updateStatus($id, $request->validated('status'))
        );
    }

    public function perKamar(PerKamarPembayaranRequest $request): JsonResponse
    {
        return response()->json(
            $this->pembayaranPerKamarService->perKamar($request->validated())
        );
    }

    public function riwayatPerKamar(int $id_kamar): JsonResponse
    {
        return response()->json(
            $this->pembayaranRiwayatService->riwayatPerKamar($id_kamar)
        );
    }

    public function riwayat(RiwayatPembayaranRequest $request): JsonResponse
    {
        return response()->json(
            $this->pembayaranRiwayatService->riwayat($request->validated())
        );
    }

    public function struk(Request $request, int $id): Response
    {
        $detail = $this->pembayaranRiwayatService->detailById($id);

        abort_unless($detail, 404, 'Data pembayaran tidak ditemukan.');

        $user = $request->user();

        if ($user->role === 'penghuni') {
            $idPenghuniUser = $user->penghuni?->id_penghuni;
            $penghunianPembayaran = $detail['penghunian'] ?? [];
            $idPenghuniPembayaran = $penghunianPembayaran['id_penghuni'] ?? null;
            $idKamarPembayaran = $penghunianPembayaran['id_kamar'] ?? null;
            $isUtamaAktif = ($penghunianPembayaran['status'] ?? null) === 'aktif'
                && !empty($penghunianPembayaran['penyewa_utama']);

            $bolehAkses = $idPenghuniUser && (int) $idPenghuniPembayaran === (int) $idPenghuniUser;

            if (!$bolehAkses && $idPenghuniUser && $idKamarPembayaran && $isUtamaAktif) {
                $bolehAkses = Penghunian::where('id_penghuni', $idPenghuniUser)
                    ->where('id_kamar', $idKamarPembayaran)
                    ->where('status', 'aktif')
                    ->exists();
            }

            if (!$bolehAkses) {
                abort(403, 'Anda tidak memiliki akses untuk mencetak struk pembayaran ini.');
            }
        } elseif ($user->role !== 'pemilik') {
            abort(403, 'Akses ditolak.');
        }

        $idPemilik = $detail['penghunian']['kamar']['kos']['id_pemilik'] ?? null;
        $namaPemilik = $idPemilik
            ? DB::table('pemilik')->where('id_pemilik', $idPemilik)->value('nama_pemilik')
            : DB::table('pemilik')->value('nama_pemilik');

        $pdf = Pdf::loadView('pdf.struk-pembayaran', [
            'detail' => $detail,
            'terbilang' => Terbilang::rupiah($detail['jumlah'] ?? 0),
            'namaPemilik' => $namaPemilik ?: 'Pengelola / Pemilik Kost',
            'tanggalCetak' => now()->timezone('Asia/Jakarta'),
        ])->setPaper('a4', 'portrait');

        return $pdf->stream("Struk-KOSTPRO-{$detail['id_pembayaran']}.pdf");
    }
}
