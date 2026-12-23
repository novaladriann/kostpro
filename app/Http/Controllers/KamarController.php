<?php

namespace App\Http\Controllers;

use App\Models\Kamar;
use App\Models\Kos;
use App\Models\Pembayaran;
use App\Models\Penghunian;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class KamarController extends Controller
{
    public function index()
{
    $kamar = Kamar::query()
        ->with([
            'kos',
            'penghunianAktif.penghuni',
        ])
        ->orderBy('id_kamar')
        ->get();

    // Tentukan status kamar berdasarkan penghunian aktif.
    // Perubahan ini hanya untuk respons API, tidak mengubah database.
    $kamar->each(function ($item) {
        $adaPenghuni = $item->penghunianAktif->isNotEmpty();

        $item->setAttribute(
            'status',
            $adaPenghuni ? 'terisi' : 'kosong'
        );
    });

    return response()->json([
        'message' => 'Data kamar berhasil diambil.',
        'data' => $kamar,
    ], 200);
}
    
    public function store(Request $request)
    {
        $kos = Kos::query()->first();
        $noKamarRules = ['required', 'string', 'max:20'];
        if ($kos) {
            $noKamarRules[] = Rule::unique('kamar', 'no_kamar')->where('id_kost', $kos->id_kost);
        }

        $validator = Validator::make($request->all(), [
            'no_kamar' => $noKamarRules,
            'lantai' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:20'],
            'tipe_kamar' => ['nullable', 'string', 'max:50'],
            'harga' => ['required', 'numeric', 'min:0'],
            'harga_tahunan' => ['nullable', 'numeric', 'min:0'],
            'harga_tahunan_1_orang' => ['nullable', 'numeric', 'min:0'],
            'harga_tahunan_2_orang' => ['nullable', 'numeric', 'min:0'],
            'status' => ['sometimes', 'in:kosong,terisi'],
        ], [
            'no_kamar.unique' => 'Nomor kamar sudah digunakan pada kost ini.',
            'lantai.integer' => 'Lantai harus berupa bilangan bulat.',
            'lantai.min' => 'Lantai minimal 1.',
            'lantai.max' => 'Lantai maksimal 20.',
        ]);
        if ($validator->fails()) return response()->json(['message' => 'Parameter permintaan tidak valid.', 'error' => ['code' => 422, 'message' => 'Validasi gagal.', 'status' => 'INVALID_ARGUMENT', 'details' => $validator->errors()]], 422);
        if (!$kos) return response()->json(['message' => 'Data kost belum tersedia.', 'error' => ['code' => 422, 'message' => 'Kost belum dikonfigurasi.', 'status' => 'INVALID_ARGUMENT', 'details' => (object) []]], 422);
        $data = $validator->validated();
        $data['id_kost'] = $kos->id_kost;
        $data['lantai'] = $data['lantai'] ?? 1;
        $data['status'] = $data['status'] ?? 'kosong';
        $kamar = Kamar::create($data);
        return response()->json(['message' => 'Data kamar berhasil ditambahkan.', 'data' => $kamar->load('kos')], 201);
    }

    public function show($id)
    {
        $kamar = Kamar::with('kos')->find($id);
        if (!$kamar) return response()->json(['message' => 'Data kamar tidak ditemukan.', 'error' => ['code' => 404, 'message' => "Kamar dengan ID {$id} tidak ditemukan.", 'status' => 'NOT_FOUND', 'details' => (object) []]], 404);
        return response()->json(['message' => '', 'data' => $kamar], 200);
    }

    public function update(Request $request, $id)
    {
        $kamar = Kamar::find($id);
        if (!$kamar) return response()->json(['message' => 'Data kamar tidak ditemukan.', 'error' => ['code' => 404, 'message' => "Kamar dengan ID {$id} tidak ditemukan.", 'status' => 'NOT_FOUND', 'details' => (object) []]], 404);
        $validator = Validator::make($request->all(), [
            'no_kamar' => [
                'sometimes',
                'required',
                'string',
                'max:20',
                Rule::unique('kamar', 'no_kamar')
                    ->where('id_kost', $kamar->id_kost)
                    ->ignore($kamar->id_kamar, 'id_kamar'),
            ],
            'lantai' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:20'],
            'tipe_kamar' => ['sometimes', 'nullable', 'string', 'max:50'],
            'harga' => ['sometimes', 'required', 'numeric', 'min:0'],
            'harga_tahunan' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'harga_tahunan_1_orang' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'harga_tahunan_2_orang' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'status' => ['sometimes', 'required', 'in:kosong,terisi'],
        ], [
            'no_kamar.unique' => 'Nomor kamar sudah digunakan pada kost ini.',
            'lantai.integer' => 'Lantai harus berupa bilangan bulat.',
            'lantai.min' => 'Lantai minimal 1.',
            'lantai.max' => 'Lantai maksimal 20.',
        ]);
        if ($validator->fails()) return response()->json(['message' => 'Parameter permintaan tidak valid.', 'error' => ['code' => 422, 'message' => 'Validasi gagal.', 'status' => 'INVALID_ARGUMENT', 'details' => $validator->errors()]], 422);
        $data = $validator->validated();
        if (array_key_exists('lantai', $data) && $data['lantai'] === null) {
            $data['lantai'] = $kamar->lantai ?? 1;
        }
        $kamar->update($data);
        return response()->json(['message' => 'Data kamar berhasil diperbarui.', 'data' => $kamar->fresh()->load('kos')], 200);
    }

    public function destroy($id)
    {
        $kamar = Kamar::find($id);
        if (!$kamar) return response()->json(['message' => 'Data kamar tidak ditemukan.', 'error' => ['code' => 404, 'message' => "Kamar dengan ID {$id} tidak ditemukan.", 'status' => 'NOT_FOUND', 'details' => (object) []]], 404);

        $adaPenghunianAktif = Penghunian::where('id_kamar', $kamar->id_kamar)
            ->where('status', 'aktif')
            ->exists();

        if ($adaPenghunianAktif) {
            return response()->json([
                'message' => 'Kamar tidak dapat dihapus karena masih memiliki penghunian aktif.',
                'error' => [
                    'code' => 422,
                    'message' => 'Kamar masih ditempati penghuni aktif.',
                    'status' => 'ROOM_HAS_ACTIVE_OCCUPANCY',
                    'details' => (object) [],
                ],
            ], 422);
        }

        $adaRiwayatPembayaran = Pembayaran::whereHas('penghunian', function ($q) use ($kamar) {
            $q->where('id_kamar', $kamar->id_kamar);
        })->exists();

        if ($adaRiwayatPembayaran) {
            return response()->json([
                'message' => 'Kamar tidak dapat dihapus karena masih memiliki riwayat pembayaran.',
                'error' => [
                    'code' => 422,
                    'message' => 'Data kamar terikat pada riwayat pembayaran.',
                    'status' => 'ROOM_HAS_PAYMENT_HISTORY',
                    'details' => (object) [],
                ],
            ], 422);
        }

        $kamar->delete();
        return response()->json(['message' => 'Data kamar berhasil dihapus.', 'data' => null], 200);
    }
}