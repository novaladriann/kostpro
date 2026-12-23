<?php

namespace App\Services;

use App\Models\Kamar;
use App\Models\Penghuni;
use App\Models\Penghunian;
use Illuminate\Support\Facades\DB;

class PenghunianService
{
    public function index(array $filters, array $queryParams = []): array
    {
        $query = Penghunian::with(['kamar', 'penghuni.user:id,email', 'pembayaran']);

        if ($this->filled($filters, 'skema')) {
            $query->whereIn('skema_sewa', (array) $filters['skema']);
        }

        if ($this->filled($filters, 'status_data')) {
            $query->whereIn('status_pembayaran', (array) $filters['status_data']);
        }

        if ($this->filled($filters, 'status')) {
            $query->whereIn('status', (array) $filters['status']);
        }

        if ($this->filled($filters, 'peran')) {
            $peran = collect((array) $filters['peran'])
                ->map(function ($value) {
                    if (in_array($value, ['utama', '1', 1], true)) {
                        return 1;
                    }

                    if (in_array($value, ['tambahan', '0', 0], true)) {
                        return 0;
                    }

                    return null;
                })
                ->filter(fn ($value) => $value !== null)
                ->unique()
                ->values()
                ->all();

            if (!empty($peran)) {
                $query->whereIn('penyewa_utama', $peran);
            }
        }

        if ($this->filled($filters, 'lantai')) {
            $lantai = (array) $filters['lantai'];

            $query->whereHas('kamar', function ($q) use ($lantai) {
                $q->whereIn('lantai', $lantai);
            });
        }

        $search = $filters['q'] ?? ($filters['search'] ?? null);

        if ($search) {
            $query->whereHas('penghuni', function ($q) use ($search) {
                $q->where('nama_penghuni', 'like', "%{$search}%");
            });
        }

        $query->orderByDesc('created_at');

        $tampilkanSemua = ($filters['tampilkan_semua'] ?? null) == 1
            || ($filters['per_page'] ?? null) === 'all';

        if ($tampilkanSemua) {
            return [
                'ok' => true,
                'status' => 200,
                'message' => 'Data penghunian berhasil ditampilkan',
                'data' => $query->get(),
                'pagination' => null,
            ];
        }

        $perPage = max(1, min((int) ($filters['per_page'] ?? 10), 100));
        $data = $query->paginate($perPage)->appends($queryParams);

        return [
            'ok' => true,
            'status' => 200,
            'message' => 'Data penghunian berhasil ditampilkan',
            'data' => $data->items(),
            'pagination' => [
                'current_page' => $data->currentPage(),
                'per_page' => $data->perPage(),
                'total' => $data->total(),
                'last_page' => $data->lastPage(),
            ],
        ];
    }

    public function storeDenganPenghuni(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $kamar = Kamar::where('id_kamar', $data['id_kamar'])
                ->lockForUpdate()
                ->firstOrFail();

            $jumlahAktif = Penghunian::where('id_kamar', $kamar->id_kamar)
                ->where('status', 'aktif')
                ->count();

            if ($jumlahAktif >= 2) {
                return $this->fail(
                    422,
                    'ROOM_FULL',
                    'Kamar sudah penuh (kapasitas maksimal 2 penghuni).'
                );
            }

            $penghuni = Penghuni::create([
                'nama_penghuni' => $data['nama_penghuni'],
                'no_telepon' => $data['no_telepon'] ?? null,
                'alamat' => $data['alamat'] ?? null,
            ]);

            $penghunian = Penghunian::create([
                'id_kamar' => $kamar->id_kamar,
                'id_penghuni' => $penghuni->id_penghuni,
                'tanggal_mulai' => $data['tanggal_mulai'] ?? null,
                'tanggal_selesai' => $data['tanggal_selesai'] ?? null,
                'status' => 'aktif',
                'penyewa_utama' => $jumlahAktif === 0,
                'status_pembayaran' => 'belum_lunas',
            ]);

            $kamar->update(['status' => 'terisi']);

            return $this->ok(
                'Penghuni dan penghunian berhasil ditambahkan.',
                [
                    'penghuni' => $penghuni,
                    'penghunian' => $penghunian->load(['kamar', 'penghuni', 'pembayaran']),
                ],
                201
            );
        });
    }

    public function store(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $kamar = Kamar::where('id_kamar', $data['id_kamar'])
                ->lockForUpdate()
                ->firstOrFail();

            $sudahTerdaftar = Penghunian::where('id_kamar', $data['id_kamar'])
                ->where('id_penghuni', $data['id_penghuni'])
                ->where('status', 'aktif')
                ->exists();

            if ($sudahTerdaftar) {
                return $this->fail(
                    409,
                    'TENANT_ALREADY_REGISTERED',
                    'Penghuni sudah terdaftar pada kamar ini.'
                );
            }

            $jumlahAktif = Penghunian::where('id_kamar', $data['id_kamar'])
                ->where('status', 'aktif')
                ->count();

            if ($jumlahAktif >= 2) {
                return $this->fail(
                    422,
                    'ROOM_FULL',
                    'Kamar sudah penuh (kapasitas maksimal 2 penghuni).'
                );
            }

            $penghunian = Penghunian::create([
                'id_kamar' => $data['id_kamar'],
                'id_penghuni' => $data['id_penghuni'],
                'tanggal_mulai' => $data['tanggal_mulai'] ?? null,
                'tanggal_selesai' => $data['tanggal_selesai'] ?? null,
                'status' => 'aktif',
                'penyewa_utama' => $jumlahAktif === 0,
                'status_pembayaran' => 'belum_lunas',
            ]);

            $kamar->update(['status' => 'terisi']);

            return $this->ok(
                'Penghunian berhasil ditambahkan.',
                $penghunian->load(['kamar', 'penghuni', 'pembayaran']),
                201
            );
        });
    }

    public function show(int $id): array
    {
        $penghunian = Penghunian::with(['kamar', 'penghuni.user:id,email', 'pembayaran'])->find($id);

        if (!$penghunian) {
            return $this->fail(404, 'OCCUPANCY_NOT_FOUND', 'Data penghunian tidak ditemukan.');
        }

        return $this->ok('Data penghunian berhasil diambil.', $penghunian);
    }

    public function update(int $id, array $data): array
    {
        $penghunian = Penghunian::find($id);

        if (!$penghunian) {
            return $this->fail(404, 'OCCUPANCY_NOT_FOUND', 'Data penghunian tidak ditemukan.');
        }

        $penghunian->update($data);

        return $this->ok(
            'Data penghunian berhasil diperbarui.',
            $penghunian->fresh()->load(['kamar', 'penghuni', 'pembayaran'])
        );
    }

    public function setPenyewaUtama(int $id, int $idKamar): array
    {
        $target = DB::transaction(function () use ($id, $idKamar) {
            Kamar::where('id_kamar', $idKamar)
                ->lockForUpdate()
                ->firstOrFail();

            $target = Penghunian::where('id_penghunian', $id)
                ->where('id_kamar', $idKamar)
                ->where('status', 'aktif')
                ->first();

            if (!$target) {
                return null;
            }

            Penghunian::where('id_kamar', $idKamar)
                ->where('status', 'aktif')
                ->update(['penyewa_utama' => false]);

            $target->update(['penyewa_utama' => true]);

            return $target->fresh()->load(['kamar', 'penghuni']);
        });

        if (!$target) {
            return $this->fail(
                404,
                'OCCUPANCY_NOT_FOUND',
                'Penghunian aktif untuk kamar tersebut tidak ditemukan.'
            );
        }

        return $this->ok('Penyewa utama berhasil diubah.', $target);
    }

    public function selesai(int $id): array
    {
        $hasil = DB::transaction(function () use ($id) {
            $penghunian = Penghunian::find($id);

            if (!$penghunian) {
                return null;
            }

            Kamar::where('id_kamar', $penghunian->id_kamar)
                ->lockForUpdate()
                ->first();

            $penghunian->update([
                'status' => 'selesai',
                'penyewa_utama' => false,
            ]);

            $penghuniAktif = Penghunian::where('id_kamar', $penghunian->id_kamar)
                ->where('status', 'aktif')
                ->orderBy('id_penghunian')
                ->get();

            if ($penghuniAktif->isEmpty()) {
                Kamar::where('id_kamar', $penghunian->id_kamar)
                    ->update(['status' => 'kosong']);
            } elseif (!$penghuniAktif->contains('penyewa_utama', true)) {
                $penghuniAktif->first()->update(['penyewa_utama' => true]);
            }

            return $penghunian->fresh()->load(['kamar', 'penghuni', 'pembayaran']);
        });

        if (!$hasil) {
            return $this->fail(404, 'OCCUPANCY_NOT_FOUND', 'Data penghunian tidak ditemukan.');
        }

        return $this->ok('Penghunian berhasil diselesaikan.', $hasil);
    }

    private function filled(array $filters, string $key): bool
    {
        if (!array_key_exists($key, $filters) || $filters[$key] === null) {
            return false;
        }

        return is_string($filters[$key])
            ? trim($filters[$key]) !== ''
            : !empty($filters[$key]) || $filters[$key] === 0;
    }

    private function ok(string $message, mixed $data, int $status = 200): array
    {
        return [
            'ok' => true,
            'status' => $status,
            'message' => $message,
            'data' => $data,
        ];
    }

    private function fail(int $status, string $code, string $message): array
    {
        return [
            'ok' => false,
            'status' => $status,
            'code' => $code,
            'message' => $message,
        ];
    }
}
