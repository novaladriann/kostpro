<?php

namespace App\Http\Controllers;

use App\Http\Requests\Pengaturan\UpdateProfilKostRequest;
use App\Models\Kos;
use App\Models\PengaturanSewa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PengaturanSewaController extends Controller
{
    public function index()
    {
        $pengaturan = PengaturanSewa::first();
        $profilKost = Kos::query()->orderBy('id_kost')->first();

        return view('pengaturan-sewa', compact('pengaturan', 'profilKost'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'dp_minimum_tahunan' => [
                'required',
                'numeric',
                'gt:0',
                'decimal:0,2',
            ],
        ], [
            'dp_minimum_tahunan.required' =>
                'DP minimum tahunan wajib diisi.',
            'dp_minimum_tahunan.numeric' =>
                'DP minimum tahunan harus berupa angka.',
            'dp_minimum_tahunan.gt' =>
                'DP minimum tahunan harus lebih dari nol.',
            'dp_minimum_tahunan.decimal' =>
                'DP minimum tahunan maksimal memiliki dua angka desimal.',
        ]);

        $pengaturan = PengaturanSewa::first();

        if ($pengaturan) {
            $pengaturan->update($data);
        } else {
            $pengaturan = PengaturanSewa::create($data);
        }

        return redirect()
            ->route('pengaturan-sewa.index')
            ->with('success', 'Pengaturan DP minimum tahunan berhasil disimpan.');
    }

    public function updateProfilKost(UpdateProfilKostRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $kos = Kos::query()->orderBy('id_kost')->first();

        if ($kos) {
            $kos->update($data);
        } else {
            $idPemilik = DB::table('pemilik')->orderBy('id_pemilik')->value('id_pemilik');

            if (!$idPemilik) {
                $user = $request->user();
                $idPemilik = DB::table('pemilik')->insertGetId([
                    'nama_pemilik' => $user?->name ?? 'Pemilik Kost',
                    'email' => $user?->email,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            Kos::create(array_merge($data, ['id_pemilik' => $idPemilik]));
        }

        return redirect()
            ->route('pengaturan-sewa.index', ['tab' => 'profil'])
            ->with('success', 'Profil kost berhasil diperbarui.')
            ->with('active_tab', 'profil');
    }
}