<?php

namespace App\Http\Controllers;

use App\Services\NotifikasiService;
use Illuminate\Http\JsonResponse;

class NotifikasiController extends Controller
{
    public function __construct(
        private NotifikasiService $notifikasiService
    ) {
    }

    public function ringkasan(): JsonResponse
    {
        return response()->json(
            $this->notifikasiService->ringkasan()
        );
    }
}
