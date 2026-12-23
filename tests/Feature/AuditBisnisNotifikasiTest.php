<?php

namespace Tests\Feature;

use App\Models\Komplain;
use App\Models\User;
use App\Services\NotifikasiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuditBisnisNotifikasiTest extends TestCase
{
    use RefreshDatabase;

    private function buatKos(): int
    {
        $idPemilik = DB::table('pemilik')->insertGetId([
            'nama_pemilik' => 'Pemilik Audit',
            'no_telepon' => '081234567890',
            'email' => uniqid('pemilik-audit-') . '@test.com',
            'alamat' => 'Cirebon',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return DB::table('kos')->insertGetId([
            'nama_kost' => 'Kost Audit Harmoni',
            'alamat' => 'Jl. Audit No. 1',
            'deskripsi' => 'Testing audit',
            'fasilitas' => 'WiFi',
            'id_pemilik' => $idPemilik,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function buatKamar(int $idKost, string $noKamar, int $lantai = 1): int
    {
        return DB::table('kamar')->insertGetId([
            'no_kamar' => $noKamar,
            'lantai' => $lantai,
            'tipe_kamar' => 'Standard',
            'harga' => 600000,
            'status' => 'kosong',
            'id_kost' => $idKost,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function buatUserPenghuni(string $nama): array
    {
        $user = User::factory()->create([
            'name' => $nama,
            'role' => 'penghuni',
        ]);

        $idPenghuni = DB::table('penghuni')->insertGetId([
            'user_id' => $user->id,
            'nama_penghuni' => $nama,
            'no_telepon' => '081234567890',
            'email' => $user->email,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return ['user' => $user, 'id_penghuni' => $idPenghuni];
    }

    /**
     * 1. Celah IDOR GET /penghuni/{id} telah ditutup (route dihapus dari area penghuni).
     */
    public function test_route_web_penghuni_id_dihapus_untuk_menutup_celah_idor(): void
    {
        $penghuniA = $this->buatUserPenghuni('Penghuni A');
        $penghuniB = $this->buatUserPenghuni('Penghuni B');

        $this->actingAs($penghuniA['user'])
            ->get("/penghuni/{$penghuniB['id_penghuni']}")
            ->assertNotFound();
    }

    /**
     * 2a. Kamar dengan penghunian aktif atau riwayat pembayaran tidak boleh dihapus.
     */
    public function test_kamar_dengan_penghunian_aktif_atau_riwayat_pembayaran_tidak_boleh_dihapus(): void
    {
        $pemilik = User::factory()->create(['role' => 'pemilik']);
        Sanctum::actingAs($pemilik);

        $idKost = $this->buatKos();
        $idKamarKosong = $this->buatKamar($idKost, 'K01');
        $idKamarAktif = $this->buatKamar($idKost, 'K02');
        $idKamarHistori = $this->buatKamar($idKost, 'K03');
        $penghuni = $this->buatUserPenghuni('Rani');

        DB::table('penghunian')->insert([
            'id_kamar' => $idKamarAktif,
            'id_penghuni' => $penghuni['id_penghuni'],
            'tanggal_mulai' => '2026-11-01',
            'status' => 'aktif',
            'penyewa_utama' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $idPenghunianSelesai = DB::table('penghunian')->insertGetId([
            'id_kamar' => $idKamarHistori,
            'id_penghuni' => $penghuni['id_penghuni'],
            'tanggal_mulai' => '2026-09-01',
            'tanggal_selesai' => '2026-10-01',
            'status' => 'selesai',
            'penyewa_utama' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('pembayaran')->insert([
            'id_penghunian' => $idPenghunianSelesai,
            'jenis_pembayaran' => 'dp',
            'tanggal_bayar' => '2026-09-02',
            'jumlah' => 300000,
            'metode_pembayaran' => 'transfer',
            'status' => 'terverifikasi',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Kamar aktif ditolak 422
        $this->deleteJson("/api/kamar/{$idKamarAktif}")
            ->assertUnprocessable()
            ->assertJsonPath('error.status', 'ROOM_HAS_ACTIVE_OCCUPANCY');

        // Kamar selesai tapi punya pembayaran ditolak 422
        $this->deleteJson("/api/kamar/{$idKamarHistori}")
            ->assertUnprocessable()
            ->assertJsonPath('error.status', 'ROOM_HAS_PAYMENT_HISTORY');

        // Kamar bersih tanpa penghunian aktif/pembayaran berhasil dihapus
        $this->deleteJson("/api/kamar/{$idKamarKosong}")
            ->assertOk();

        $this->assertDatabaseMissing('kamar', ['id_kamar' => $idKamarKosong]);
        $this->assertDatabaseHas('kamar', ['id_kamar' => $idKamarAktif]);
        $this->assertDatabaseHas('kamar', ['id_kamar' => $idKamarHistori]);
    }

    /**
     * 2b. Penghuni dengan penghunian aktif atau riwayat pembayaran tidak boleh dihapus.
     */
    public function test_penghuni_dengan_penghunian_aktif_atau_riwayat_pembayaran_tidak_boleh_dihapus(): void
    {
        $pemilik = User::factory()->create(['role' => 'pemilik']);
        Sanctum::actingAs($pemilik);

        $idKost = $this->buatKos();
        $idKamar = $this->buatKamar($idKost, 'P01');

        $penghuniBersih = $this->buatUserPenghuni('Bersih');
        $penghuniAktif = $this->buatUserPenghuni('Aktif');
        $penghuniHistori = $this->buatUserPenghuni('Histori');

        DB::table('penghunian')->insert([
            'id_kamar' => $idKamar,
            'id_penghuni' => $penghuniAktif['id_penghuni'],
            'tanggal_mulai' => '2026-11-01',
            'status' => 'aktif',
            'penyewa_utama' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $idPenghunianSelesai = DB::table('penghunian')->insertGetId([
            'id_kamar' => $idKamar,
            'id_penghuni' => $penghuniHistori['id_penghuni'],
            'tanggal_mulai' => '2026-08-01',
            'tanggal_selesai' => '2026-09-01',
            'status' => 'selesai',
            'penyewa_utama' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('pembayaran')->insert([
            'id_penghunian' => $idPenghunianSelesai,
            'jenis_pembayaran' => 'pelunasan',
            'tanggal_bayar' => '2026-08-05',
            'jumlah' => 600000,
            'metode_pembayaran' => 'tunai',
            'status' => 'terverifikasi',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->deleteJson("/api/penghuni/{$penghuniAktif['id_penghuni']}")
            ->assertUnprocessable()
            ->assertJsonPath('error.status', 'TENANT_HAS_ACTIVE_OCCUPANCY');

        $this->deleteJson("/api/penghuni/{$penghuniHistori['id_penghuni']}")
            ->assertUnprocessable()
            ->assertJsonPath('error.status', 'TENANT_HAS_PAYMENT_HISTORY');

        $this->deleteJson("/api/penghuni/{$penghuniBersih['id_penghuni']}")
            ->assertOk();

        $this->assertDatabaseMissing('penghuni', ['id_penghuni' => $penghuniBersih['id_penghuni']]);
    }

    /**
     * 3. Validasi lantai dan keunikan no_kamar per id_kost di KamarController.
     */
    public function test_validasi_lantai_dan_keunikan_no_kamar_pada_store_dan_update(): void
    {
        $pemilik = User::factory()->create(['role' => 'pemilik']);
        Sanctum::actingAs($pemilik);

        $this->buatKos();

        // Store tanpa lantai -> default 1
        $res1 = $this->postJson('/api/kamar', [
            'no_kamar' => '101',
            'harga' => 700000,
        ])->assertCreated();

        $idKamar1 = $res1->json('data.id_kamar');
        $this->assertDatabaseHas('kamar', ['id_kamar' => $idKamar1, 'no_kamar' => '101', 'lantai' => 1]);

        // Store dengan lantai 2
        $res2 = $this->postJson('/api/kamar', [
            'no_kamar' => '201',
            'lantai' => 2,
            'harga' => 800000,
        ])->assertCreated();

        $idKamar2 = $res2->json('data.id_kamar');
        $this->assertDatabaseHas('kamar', ['id_kamar' => $idKamar2, 'no_kamar' => '201', 'lantai' => 2]);

        // Store duplikat no_kamar -> 422
        $this->postJson('/api/kamar', [
            'no_kamar' => '101',
            'harga' => 750000,
        ])
            ->assertUnprocessable()
            ->assertJsonPath('error.details.no_kamar.0', 'Nomor kamar sudah digunakan pada kost ini.');

        // Store lantai di luar rentang 1..20 -> 422
        $this->postJson('/api/kamar', [
            'no_kamar' => '301',
            'lantai' => 25,
            'harga' => 750000,
        ])
            ->assertUnprocessable()
            ->assertJsonStructure(['error' => ['details' => ['lantai']]]);

        // Update kamar 1 mempertahankan no_kamar sendiri + ubah lantai -> 200
        $this->putJson("/api/kamar/{$idKamar1}", [
            'no_kamar' => '101',
            'lantai' => 3,
        ])->assertOk();

        $this->assertDatabaseHas('kamar', ['id_kamar' => $idKamar1, 'lantai' => 3]);

        // Update kamar 2 menjadi no_kamar milik kamar 1 -> 422
        $this->putJson("/api/kamar/{$idKamar2}", [
            'no_kamar' => '101',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('error.details.no_kamar.0', 'Nomor kamar sudah digunakan pada kost ini.');
    }

    /**
     * 4. Sinkronisasi tagihan kamar 2 orang di Portal Penghuni & akses struk PDF teman sekamar.
     */
    public function test_sinkronisasi_tagihan_dan_struk_untuk_penghuni_tambahan_kamar_dua_orang(): void
    {
        $idKost = $this->buatKos();
        $idKamarShared = $this->buatKamar($idKost, '05');
        $idKamarLain = $this->buatKamar($idKost, '09');

        $utama = $this->buatUserPenghuni('Aca Utama');
        $teman = $this->buatUserPenghuni('Risma Teman');
        $orangLain = $this->buatUserPenghuni('Budi Kamar Lain');

        $idPenghunianUtama = DB::table('penghunian')->insertGetId([
            'id_kamar' => $idKamarShared,
            'id_penghuni' => $utama['id_penghuni'],
            'tanggal_mulai' => '2026-11-01',
            'status' => 'aktif',
            'penyewa_utama' => true,
            'skema_sewa' => 'bulanan',
            'total_sewa' => 800000,
            'dp_minimum' => 400000,
            'tenggat_pelunasan' => '2026-12-05',
            'status_pembayaran' => 'belum_lunas',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Penghuni tambahan di kamar yang sama (skema_sewa/total_sewa kosong di barisnya sendiri)
        DB::table('penghunian')->insert([
            'id_kamar' => $idKamarShared,
            'id_penghuni' => $teman['id_penghuni'],
            'tanggal_mulai' => '2026-11-01',
            'status' => 'aktif',
            'penyewa_utama' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('penghunian')->insert([
            'id_kamar' => $idKamarLain,
            'id_penghuni' => $orangLain['id_penghuni'],
            'tanggal_mulai' => '2026-11-01',
            'status' => 'aktif',
            'penyewa_utama' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $idPembayaran = DB::table('pembayaran')->insertGetId([
            'id_penghunian' => $idPenghunianUtama,
            'jenis_pembayaran' => 'dp',
            'tanggal_bayar' => '2026-11-02',
            'periode_tagihan' => '2026-11-01',
            'jumlah' => 450000,
            'metode_pembayaran' => 'transfer',
            'status' => 'terverifikasi',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Teman sekamar melihat ringkasan tagihan & riwayat pembayaran penyewa utama di dashboard
        $this->actingAs($teman['user'])
            ->get(route('penghuni.dashboard'))
            ->assertOk()
            ->assertSee('Rp 450.000')
            ->assertSee('Rp 350.000')
            ->assertSee('Bulanan')
            ->assertSee(route('pembayaran.struk', ['id' => $idPembayaran]), false);

        // Teman sekamar boleh mengunduh struk PDF kamarnya
        $resTeman = $this->actingAs($teman['user'])
            ->get(route('pembayaran.struk', ['id' => $idPembayaran]))
            ->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $resTeman->headers->get('content-type'));

        // Penghuni kamar lain tetap ditolak 403
        $this->actingAs($orangLain['user'])
            ->get(route('pembayaran.struk', ['id' => $idPembayaran]))
            ->assertForbidden();
    }

    /**
     * 5. Isolasi privasi komplain: penghuni baru tidak melihat komplain lama milik penyewa sebelumnya.
     */
    public function test_isolasi_privasi_komplain_lama_tidak_terlihat_oleh_penghuni_baru(): void
    {
        $idKost = $this->buatKos();
        $idKamar = $this->buatKamar($idKost, '07');

        $penghuniLama = $this->buatUserPenghuni('Penghuni Lama');
        $penghuniBaru = $this->buatUserPenghuni('Penghuni Baru');

        DB::table('penghunian')->insert([
            [
                'id_kamar' => $idKamar,
                'id_penghuni' => $penghuniLama['id_penghuni'],
                'tanggal_mulai' => '2026-08-01',
                'tanggal_selesai' => '2026-10-15',
                'status' => 'selesai',
                'penyewa_utama' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id_kamar' => $idKamar,
                'id_penghuni' => $penghuniBaru['id_penghuni'],
                'tanggal_mulai' => '2026-11-01',
                'tanggal_selesai' => null,
                'status' => 'aktif',
                'penyewa_utama' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        // Komplain lama sebelum tanggal_mulai penghuni baru
        Komplain::create([
            'id_kamar' => $idKamar,
            'id_penghuni' => $penghuniLama['id_penghuni'],
            'judul' => 'Rahasia komplain penyewa lama',
            'kategori' => 'fasilitas',
            'prioritas' => 'rendah',
            'deskripsi' => 'Keluhan pribadi penyewa sebelumnya.',
            'status' => 'selesai',
            'tanggal_lapor' => '2026-10-10 10:00:00',
        ]);

        // Komplain baru pada masa huni penghuni baru
        Komplain::create([
            'id_kamar' => $idKamar,
            'id_penghuni' => null,
            'judul' => 'Saklar lampu kamar baru longgar',
            'kategori' => 'listrik',
            'prioritas' => 'sedang',
            'deskripsi' => 'Perlu dikencangkan.',
            'status' => 'baru',
            'tanggal_lapor' => '2026-11-05 09:00:00',
        ]);

        $this->actingAs($penghuniBaru['user'])
            ->get(route('penghuni.dashboard'))
            ->assertOk()
            ->assertSee('Saklar lampu kamar baru longgar')
            ->assertDontSee('Rahasia komplain penyewa lama');
    }

    /**
     * Bagian B: Endpoint GET /api/notifikasi/ringkasan (proteksi 401/403, akurasi data, dan hemat query).
     */
    public function test_notifikasi_ringkasan_proteksi_akses_data_riil_dan_hemat_query(): void
    {
        // 401 untuk tamu
        $this->getJson('/api/notifikasi/ringkasan')->assertUnauthorized();

        // 403 untuk penghuni
        $userPenghuni = User::factory()->create(['role' => 'penghuni']);
        Sanctum::actingAs($userPenghuni);
        $this->getJson('/api/notifikasi/ringkasan')->assertForbidden();

        // Siapkan data riil: 6 komplain baru + 1 selesai, 2 tagihan terlambat + 1 lunas
        $idKost = $this->buatKos();
        $pemilik = User::factory()->create(['role' => 'pemilik']);
        Sanctum::actingAs($pemilik);

        $idKamar1 = $this->buatKamar($idKost, '01');
        $idKamar2 = $this->buatKamar($idKost, '02');
        $idKamar3 = $this->buatKamar($idKost, '03');

        for ($i = 1; $i <= 6; $i++) {
            Komplain::create([
                'id_kamar' => $idKamar1,
                'judul' => "Komplain Baru #{$i}",
                'kategori' => 'fasilitas',
                'prioritas' => $i === 6 ? 'tinggi' : 'sedang',
                'deskripsi' => 'Deskripsi komplain',
                'status' => 'baru',
                'tanggal_lapor' => now()->subHours(7 - $i),
            ]);
        }

        Komplain::create([
            'id_kamar' => $idKamar1,
            'judul' => 'Komplain Sudah Selesai',
            'kategori' => 'air',
            'prioritas' => 'rendah',
            'deskripsi' => 'Selesai',
            'status' => 'selesai',
            'tanggal_lapor' => now()->subDays(2),
        ]);

        $p1 = $this->buatUserPenghuni('Sinta');
        $p2 = $this->buatUserPenghuni('Tono');
        $p3 = $this->buatUserPenghuni('Wati');

        $ph1 = DB::table('penghunian')->insertGetId([
            'id_kamar' => $idKamar1, 'id_penghuni' => $p1['id_penghuni'],
            'tanggal_mulai' => '2026-10-01', 'status' => 'aktif', 'penyewa_utama' => true,
            'skema_sewa' => 'bulanan', 'total_sewa' => 600000, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $ph2 = DB::table('penghunian')->insertGetId([
            'id_kamar' => $idKamar2, 'id_penghuni' => $p2['id_penghuni'],
            'tanggal_mulai' => '2026-10-01', 'status' => 'aktif', 'penyewa_utama' => true,
            'skema_sewa' => 'bulanan', 'total_sewa' => 700000, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $ph3 = DB::table('penghunian')->insertGetId([
            'id_kamar' => $idKamar3, 'id_penghuni' => $p3['id_penghuni'],
            'tanggal_mulai' => '2026-10-01', 'status' => 'aktif', 'penyewa_utama' => true,
            'skema_sewa' => 'bulanan', 'total_sewa' => 600000, 'created_at' => now(), 'updated_at' => now(),
        ]);

        DB::table('tagihan')->insert([
            [
                'id_penghunian' => $ph1, 'jenis_tagihan' => 'bulanan', 'periode' => '2026-10-01',
                'kode_periode' => '2026-10', 'jatuh_tempo' => now()->subDays(15)->toDateString(),
                'jumlah_tagihan' => 600000, 'jumlah_terbayar' => 200000, 'sisa_tagihan' => 400000,
                'status' => 'belum_lunas', 'created_at' => now(), 'updated_at' => now(),
            ],
            [
                'id_penghunian' => $ph2, 'jenis_tagihan' => 'bulanan', 'periode' => '2026-11-01',
                'kode_periode' => '2026-11', 'jatuh_tempo' => now()->subDays(5)->toDateString(),
                'jumlah_tagihan' => 700000, 'jumlah_terbayar' => 0, 'sisa_tagihan' => 700000,
                'status' => 'belum_bayar', 'created_at' => now(), 'updated_at' => now(),
            ],
            [
                'id_penghunian' => $ph3, 'jenis_tagihan' => 'bulanan', 'periode' => '2026-10-01',
                'kode_periode' => '2026-10', 'jatuh_tempo' => now()->subDays(20)->toDateString(),
                'jumlah_tagihan' => 600000, 'jumlah_terbayar' => 600000, 'sisa_tagihan' => 0,
                'status' => 'sudah_lunas', 'created_at' => now(), 'updated_at' => now(),
            ],
        ]);

        // Verifikasi jumlah query NotifikasiService::ringkasan() <= 2 query
        DB::flushQueryLog();
        DB::enableQueryLog();
        app(NotifikasiService::class)->ringkasan();
        $jumlahQuery = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThanOrEqual(2, $jumlahQuery, "NotifikasiService menjalankan {$jumlahQuery} query (maks 2).");

        // Verifikasi kontrak HTTP JSON
        $this->getJson('/api/notifikasi/ringkasan')
            ->assertOk()
            ->assertJsonPath('data.total_notifikasi', 8)
            ->assertJsonPath('data.komplain_baru.count', 6)
            ->assertJsonCount(5, 'data.komplain_baru.items')
            ->assertJsonPath('data.komplain_baru.items.0.judul', 'Komplain Baru #6')
            ->assertJsonPath('data.pembayaran_terlambat.count', 2)
            ->assertJsonCount(2, 'data.pembayaran_terlambat.items')
            ->assertJsonPath('data.pembayaran_terlambat.items.0.no_kamar', '01')
            ->assertJsonPath('data.pembayaran_terlambat.items.0.nama_penghuni', 'Sinta')
            ->assertJsonPath('data.pembayaran_terlambat.items.0.sisa_tagihan', 400000)
            ->assertJsonPath('data.pembayaran_terlambat.items.1.no_kamar', '02');
    }
}
