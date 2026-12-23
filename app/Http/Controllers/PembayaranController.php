<?php

namespace App\Http\Controllers;

use App\Http\Requests\Pembayaran\IndexPembayaranRequest;
use App\Http\Requests\Pembayaran\PerKamarPembayaranRequest;
use App\Http\Requests\Pembayaran\RiwayatPembayaranRequest;
use App\Http\Requests\Pembayaran\StorePembayaranRequest;
use App\Http\Requests\Pembayaran\UpdatePembayaranRequest;
use App\Http\Requests\Pembayaran\UpdateStatusPembayaranRequest;
use App\Services\PembayaranPerKamarService;
use App\Services\PembayaranRiwayatService;
use App\Services\PembayaranService;
use Illuminate\Http\JsonResponse;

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
}
