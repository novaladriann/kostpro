<?php

namespace App\Http\Controllers;

use App\Http\Requests\Penghuni\ResetPasswordPenghuniRequest;
use App\Http\Requests\Penghuni\StoreAkunPenghuniRequest;
use App\Services\PenghuniAccountService;
use Illuminate\Http\JsonResponse;

class PenghuniAccountController extends Controller
{
    public function __construct(
        private PenghuniAccountService $penghuniAccountService
    ) {
    }

    public function store(StoreAkunPenghuniRequest $request, int $id): JsonResponse
    {
        return $this->respond(
            $this->penghuniAccountService->buatAkun($id, $request->validated())
        );
    }

    public function resetPassword(ResetPasswordPenghuniRequest $request, int $id): JsonResponse
    {
        return $this->respond(
            $this->penghuniAccountService->resetPassword($id, $request->validated('password'))
        );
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

        return response()->json([
            'message' => $result['message'],
            'data' => $result['data'],
        ], $result['status'] ?? 200);
    }
}
