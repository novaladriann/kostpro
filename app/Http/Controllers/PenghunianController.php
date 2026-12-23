<?php

namespace App\Http\Controllers;

use App\Http\Requests\Penghunian\HitungPenghunianRequest;
use App\Http\Requests\Penghunian\SetPenyewaUtamaRequest;
use App\Http\Requests\Penghunian\StorePenghunianDenganPenghuniRequest;
use App\Http\Requests\Penghunian\StorePenghunianRequest;
use App\Http\Requests\Penghunian\UbahTenggatRequest;
use App\Http\Requests\Penghunian\UpdatePenghunianRequest;
use App\Services\PenghunianService;
use App\Services\PenghunianSewaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PenghunianController extends Controller
{
    public function __construct(
        private PenghunianService $penghunianService,
        private PenghunianSewaService $penghunianSewaService
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        return $this->respond(
            $this->penghunianService->index($request->all(), $request->query())
        );
    }

    public function storeDenganPenghuni(StorePenghunianDenganPenghuniRequest $request): JsonResponse
    {
        return $this->respond(
            $this->penghunianService->storeDenganPenghuni($request->validated())
        );
    }

    public function store(StorePenghunianRequest $request): JsonResponse
    {
        return $this->respond(
            $this->penghunianService->store($request->validated())
        );
    }

    public function show(int $id): JsonResponse
    {
        return $this->respond($this->penghunianService->show($id));
    }

    public function update(UpdatePenghunianRequest $request, int $id): JsonResponse
    {
        return $this->respond(
            $this->penghunianService->update($id, $request->validated())
        );
    }

    public function setPenyewaUtama(SetPenyewaUtamaRequest $request, int $id): JsonResponse
    {
        return $this->respond(
            $this->penghunianService->setPenyewaUtama($id, (int) $request->validated('id_kamar'))
        );
    }

    public function catatDp(Request $request, int $id)
    {
        return $this->penghunianSewaService->catatDp($request, $id);
    }

    public function hitung(HitungPenghunianRequest $request, int $id): JsonResponse
    {
        return $this->respond(
            $this->penghunianSewaService->hitung($id, $request->validated('skema_sewa'))
        );
    }

    public function ubahTenggat(UbahTenggatRequest $request, int $id): JsonResponse
    {
        return $this->respond(
            $this->penghunianSewaService->ubahTenggat($id, $request->validated('tenggat_pelunasan'))
        );
    }

    public function tenggatBerikutnya(int $id): JsonResponse
    {
        return $this->respond($this->penghunianSewaService->tenggatBerikutnya($id));
    }

    public function selesai(int $id): JsonResponse
    {
        return $this->respond($this->penghunianService->selesai($id));
    }

    private function respond(array $result): JsonResponse
    {
        if (!($result['ok'] ?? true)) {
            return response()->json([
                'message' => $result['message'],
                'error' => [
                    'code' => $result['code'],
                ],
            ], $result['status']);
        }

        $payload = [
            'message' => $result['message'],
            'data' => $result['data'],
        ];

        if (array_key_exists('pagination', $result)) {
            $payload['pagination'] = $result['pagination'];
        }

        return response()->json($payload, $result['status'] ?? 200);
    }
}
