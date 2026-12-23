<?php

namespace App\Services;

use App\Exceptions\KomplainDomainException;
use App\Models\Komplain;
use App\Models\Penghunian;
use Illuminate\Support\Facades\DB;

class KomplainService
{
    public function index(array $filters): array
    {
        // Hitung ringkasan KPI terlepas dari filter status agar kartu KPI tetap akurat.
        $counts = Komplain::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $summary = [
            'total' => (int) $counts->sum(),
            'baru' => (int) ($counts['baru'] ?? 0),
            'diproses' => (int) ($counts['diproses'] ?? 0),
            'selesai' => (int) ($counts['selesai'] ?? 0),
            'ditolak' => (int) ($counts['ditolak'] ?? 0),
        ];

        $query = Komplain::query()->with(['kamar', 'penghuni']);

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['prioritas'])) {
            $query->where('prioritas', $filters['prioritas']);
        }

        if (!empty($filters['kategori'])) {
            $query->where('kategori', $filters['kategori']);
        }

        if (!empty($filters['id_kamar'])) {
            $query->where('id_kamar', (int) $filters['id_kamar']);
        }

        $keyword = trim((string) ($filters['search'] ?? ($filters['q'] ?? '')));

        if ($keyword !== '') {
            $escaped = '%' . addcslashes($keyword, '%_\\') . '%';

            $query->where(function ($sub) use ($escaped) {
                $sub->where('judul', 'like', $escaped)
                    ->orWhere('deskripsi', 'like', $escaped)
                    ->orWhereHas('kamar', fn ($q) => $q->where('no_kamar', 'like', $escaped))
                    ->orWhereHas('penghuni', fn ($q) => $q->where('nama_penghuni', 'like', $escaped));
            });
        }

        $query->orderByDesc('tanggal_lapor')->orderByDesc('id_komplain');

        $showAll = strtolower((string) ($filters['per_page'] ?? '')) === 'all';

        if ($showAll) {
            $rows = $query->get();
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
            $perPage = max(1, min((int) ($filters['per_page'] ?? 10), 100));
            $page = max(1, (int) ($filters['page'] ?? 1));

            $paginator = $query->paginate($perPage, ['*'], 'page', $page);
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
            'message' => 'Daftar komplain berhasil diambil.',
            'data' => $rows,
            'summary' => $summary,
            'pagination' => $pagination,
        ];
    }

    public function store(array $validated): array
    {
        $idPenghuni = array_key_exists('id_penghuni', $validated)
            ? $validated['id_penghuni']
            : Penghunian::where('id_kamar', $validated['id_kamar'])
                ->where('status', 'aktif')
                ->orderByDesc('penyewa_utama')
                ->orderBy('id_penghunian')
                ->value('id_penghuni');

        $komplain = Komplain::create([
            'id_kamar' => $validated['id_kamar'],
            'id_penghuni' => $idPenghuni,
            'judul' => $validated['judul'],
            'kategori' => $validated['kategori'],
            'deskripsi' => $validated['deskripsi'],
            'prioritas' => $validated['prioritas'] ?? 'sedang',
            'status' => 'baru',
            'tanggal_lapor' => $validated['tanggal_lapor'] ?? now(),
            'tanggal_selesai' => null,
        ]);

        return [
            'message' => 'Komplain berhasil dicatat.',
            'data' => $komplain->fresh()->load(['kamar', 'penghuni']),
        ];
    }

    public function show(int $id): array
    {
        $komplain = Komplain::with(['kamar', 'penghuni'])->find($id);

        if (!$komplain) {
            throw new KomplainDomainException(
                404,
                'Data komplain tidak ditemukan.',
                'NOT_FOUND'
            );
        }

        return [
            'message' => 'Detail komplain berhasil diambil.',
            'data' => $komplain,
        ];
    }

    public function update(int $id, array $validated): array
    {
        $komplain = Komplain::find($id);

        if (!$komplain) {
            throw new KomplainDomainException(
                404,
                'Data komplain tidak ditemukan.',
                'NOT_FOUND'
            );
        }

        if (empty($validated)) {
            throw new KomplainDomainException(
                422,
                'Tidak ada data yang dikirim untuk diperbarui.',
                'VALIDATION_ERROR',
                ['request' => ['Minimal satu field harus dikirim.']]
            );
        }

        $komplain->update($validated);

        return [
            'message' => 'Data komplain berhasil diperbarui.',
            'data' => $komplain->fresh()->load(['kamar', 'penghuni']),
        ];
    }

    public function updateStatus(int $id, array $validated): array
    {
        return DB::transaction(function () use ($id, $validated) {
            $komplain = Komplain::where('id_komplain', $id)
                ->lockForUpdate()
                ->first();

            if (!$komplain) {
                throw new KomplainDomainException(
                    404,
                    'Data komplain tidak ditemukan.',
                    'NOT_FOUND'
                );
            }

            $statusBaru = $validated['status'];

            $payload = [
                'status' => $statusBaru,
                'tanggal_selesai' => $statusBaru === 'selesai'
                    ? ($komplain->tanggal_selesai ?? now())
                    : null,
            ];

            if (array_key_exists('catatan_penanganan', $validated)) {
                $payload['catatan_penanganan'] = $validated['catatan_penanganan'];
            }

            $komplain->update($payload);

            return [
                'message' => 'Status komplain berhasil diperbarui.',
                'data' => $komplain->fresh()->load(['kamar', 'penghuni']),
            ];
        });
    }

    public function destroy(int $id): array
    {
        $komplain = Komplain::find($id);

        if (!$komplain) {
            throw new KomplainDomainException(
                404,
                'Data komplain tidak ditemukan.',
                'NOT_FOUND'
            );
        }

        $komplain->delete();

        return [
            'message' => 'Data komplain berhasil dihapus.',
            'data' => null,
        ];
    }
}
