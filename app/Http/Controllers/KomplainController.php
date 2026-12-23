<?php

namespace App\Http\Controllers;

use App\Http\Requests\Komplain\IndexKomplainRequest;
use App\Http\Requests\Komplain\StoreKomplainRequest;
use App\Http\Requests\Komplain\UpdateKomplainRequest;
use App\Http\Requests\Komplain\UpdateStatusKomplainRequest;
use App\Services\KomplainService;
use Illuminate\Http\JsonResponse;

class KomplainController extends Controller
{
    public function __construct(
        private KomplainService $komplainService
    ) {
    }

    public function index(IndexKomplainRequest $request): JsonResponse
    {
        return response()->json(
            $this->komplainService->index($request->validated())
        );
    }

    public function store(StoreKomplainRequest $request): JsonResponse
    {
        return response()->json(
            $this->komplainService->store($request->validated()),
            201
        );
    }

    public function show(int $id): JsonResponse
    {
        return response()->json(
            $this->komplainService->show($id)
        );
    }

    public function update(UpdateKomplainRequest $request, int $id): JsonResponse
    {
        return response()->json(
            $this->komplainService->update($id, $request->validated())
        );
    }

    public function updateStatus(UpdateStatusKomplainRequest $request, int $id): JsonResponse
    {
        return response()->json(
            $this->komplainService->updateStatus($id, $request->validated())
        );
    }

    public function destroy(int $id): JsonResponse
    {
        return response()->json(
            $this->komplainService->destroy($id)
        );
    }
}
