<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran;
use App\Models\Penghuni;
use App\Models\Penghunian;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class PenghuniController extends Controller
{
    /**
     * Menampilkan semua data penghuni.
     */
    public function index()
    {
        return response()->json([
            'message' => '',
            'data' => Penghuni::all(),
        ], 200);
    }

    /**
     * Menambahkan penghuni baru.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'nama_penghuni' => 'required|string|max:100',
            // Diubah menjadi maksimal 13 digit
            'no_telepon' => 'nullable|numeric|digits_between:10,13',
            'email' => 'nullable|email|max:100',
            'alamat' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Invalid request parameters.',
                'error' => [
                    'code' => 422,
                    'message' => 'Validation failed',
                    'status' => 'INVALID_ARGUMENT',
                    'details' => $validator->errors()
                ]
            ], 422);
        }

        $penghuni = Penghuni::create($validator->validated());

        return response()->json([
            'message' => 'Penghuni berhasil ditambahkan.',
            'data' => $penghuni,
        ], 201);
    }

    /**
     * Menampilkan detail satu penghuni.
     */
    public function show(Request $request, $id)
    {
        $user = $request->user();
        if ($user && $user->role === 'penghuni' && (int) $user->penghuni?->id_penghuni !== (int) $id) {
            return response()->json([
                'message' => 'Anda tidak memiliki akses ke data penghuni ini.',
                'error' => [
                    'code' => 403,
                    'message' => 'Akses ditolak.',
                    'status' => 'FORBIDDEN',
                    'details' => (object) [],
                ],
            ], 403);
        }

        $penghuni = Penghuni::find($id);

        if (!$penghuni) {
            return response()->json([
                'message' => 'Data penghuni tidak ditemukan.',
                'error' => [
                    'code' => 404,
                    'message' => "Penghuni dengan ID {$id} tidak ditemukan.",
                    'status' => 'NOT_FOUND',
                    'details' => (object) []
                ]
            ], 404);
        }

        return response()->json([
            'message' => '',
            'data' => $penghuni,
        ], 200);
    }

    /**
     * Memperbarui data penghuni.
     */
    public function update(Request $request, $id)
    {
        $penghuni = Penghuni::find($id);

        if (!$penghuni) {
            return response()->json([
                'message' => 'Data penghuni tidak ditemukan.',
                'error' => [
                    'code' => 404,
                    'message' => "Penghuni dengan ID {$id} tidak ditemukan.",
                    'status' => 'NOT_FOUND',
                    'details' => (object) []
                ]
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'nama_penghuni' => 'sometimes|required|string|max:100',
            // Diubah menjadi maksimal 13 digit
            'no_telepon' => 'sometimes|nullable|numeric|digits_between:10,13',
            'email' => 'sometimes|nullable|email|max:100',
            'alamat' => 'sometimes|nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Invalid request parameters.',
                'error' => [
                    'code' => 422,
                    'message' => 'Validation failed',
                    'status' => 'INVALID_ARGUMENT',
                    'details' => $validator->errors()
                ]
            ], 422);
        }

        $penghuni->update($validator->validated());

        return response()->json([
            'message' => 'Data penghuni berhasil diperbarui.',
            'data' => $penghuni->fresh(),
        ], 200);
    }

    /**
     * Menghapus data penghuni.
     */
    public function destroy($id)
    {
        $penghuni = Penghuni::find($id);

        if (!$penghuni) {
            return response()->json([
                'message' => 'Data penghuni tidak ditemukan.',
                'error' => [
                    'code' => 404,
                    'message' => "Penghuni dengan ID {$id} tidak ditemukan.",
                    'status' => 'NOT_FOUND',
                    'details' => (object) []
                ]
            ], 404);
        }

        $adaPenghunianAktif = Penghunian::where('id_penghuni', $penghuni->id_penghuni)
            ->where('status', 'aktif')
            ->exists();

        if ($adaPenghunianAktif) {
            return response()->json([
                'message' => 'Penghuni tidak dapat dihapus karena masih memiliki penghunian aktif.',
                'error' => [
                    'code' => 422,
                    'message' => 'Penghuni masih aktif menghuni kamar.',
                    'status' => 'TENANT_HAS_ACTIVE_OCCUPANCY',
                    'details' => (object) [],
                ],
            ], 422);
        }

        $adaRiwayatPembayaran = Pembayaran::whereHas('penghunian', function ($q) use ($penghuni) {
            $q->where('id_penghuni', $penghuni->id_penghuni);
        })->exists();

        if ($adaRiwayatPembayaran) {
            return response()->json([
                'message' => 'Penghuni tidak dapat dihapus karena masih memiliki riwayat pembayaran.',
                'error' => [
                    'code' => 422,
                    'message' => 'Data penghuni terikat pada riwayat pembayaran.',
                    'status' => 'TENANT_HAS_PAYMENT_HISTORY',
                    'details' => (object) [],
                ],
            ], 422);
        }

        $penghuni->delete();

        return response()->json([
            'message' => 'Data penghuni berhasil dihapus.',
            'data' => null,
        ], 200);
    }
}