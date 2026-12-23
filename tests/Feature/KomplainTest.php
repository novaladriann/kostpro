<?php

namespace Tests\Feature;

use App\Models\Komplain;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class KomplainTest extends TestCase
{
    use RefreshDatabase;

    private function loginSebagaiPemilik(): User
    {
        $user = User::factory()->create(['role' => 'pemilik']);
        Sanctum::actingAs($user);

        return $user;
    }

    private function buatKamar(string $noKamar = '05'): int
    {
        $idPemilik = DB::table('pemilik')->insertGetId([
            'nama_pemilik' => 'Pemilik Komplain',
            'email' => uniqid('pemilik-km-') . '@test.com',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $idKost = DB::table('kos')->insertGetId([
            'nama_kost' => 'Kost Griya Harmoni',
            'id_pemilik' => $idPemilik,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return DB::table('kamar')->insertGetId([
            'no_kamar' => $noKamar,
            'tipe_kamar' => 'Standard',
            'harga' => 750000,
            'status' => 'kosong',
            'id_kost' => $idKost,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function buatPenghuniAktifDiKamar(int $idKamar, string $nama = 'Rina'): int
    {
        $idPenghuni = DB::table('penghuni')->insertGetId([
            'nama_penghuni' => $nama,
            'no_telepon' => '081234567890',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('penghunian')->insert([
            'id_kamar' => $idKamar,
            'id_penghuni' => $idPenghuni,
            'tanggal_mulai' => '2026-11-01',
            'status' => 'aktif',
            'penyewa_utama' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('kamar')->where('id_kamar', $idKamar)->update(['status' => 'terisi']);

        return $idPenghuni;
    }

    public function test_tamu_tidak_dapat_mengakses_api_komplain(): void
    {
        $this->getJson('/api/komplain')
            ->assertUnauthorized()
            ->assertJsonPath('error.status', 'UNAUTHORIZED');

        $this->postJson('/api/komplain', [])
            ->assertUnauthorized();
    }

    public function test_penghuni_ditolak_mengakses_api_komplain_pemilik(): void
    {
        $penghuni = User::factory()->create(['role' => 'penghuni']);
        Sanctum::actingAs($penghuni);

        $this->getJson('/api/komplain')
            ->assertForbidden()
            ->assertJsonPath('error.status', 'FORBIDDEN');

        $this->postJson('/api/komplain', [])
            ->assertForbidden();
    }

    public function test_pemilik_dapat_membuat_komplain_dengan_penghuni_aktif_otomatis(): void
    {
        $this->loginSebagaiPemilik();
        $idKamar = $this->buatKamar('08');
        $idPenghuni = $this->buatPenghuniAktifDiKamar($idKamar, 'Dina');

        $response = $this->postJson('/api/komplain', [
            'id_kamar' => $idKamar,
            'judul' => 'Keran air bocor',
            'kategori' => 'air',
            'deskripsi' => 'Keran kamar mandi menetes terus sejak pagi.',
        ]);

        $response->assertCreated()
            ->assertJsonPath('message', 'Komplain berhasil dicatat.')
            ->assertJsonPath('data.id_kamar', $idKamar)
            ->assertJsonPath('data.id_penghuni', $idPenghuni)
            ->assertJsonPath('data.prioritas', 'sedang')
            ->assertJsonPath('data.status', 'baru')
            ->assertJsonPath('data.tanggal_selesai', null)
            ->assertJsonPath('data.kamar.no_kamar', '08')
            ->assertJsonPath('data.penghuni.nama_penghuni', 'Dina');

        $this->assertNotNull($response->json('data.tanggal_lapor'));

        $this->assertDatabaseHas('komplain', [
            'id_kamar' => $idKamar,
            'id_penghuni' => $idPenghuni,
            'judul' => 'Keran air bocor',
            'kategori' => 'air',
            'prioritas' => 'sedang',
            'status' => 'baru',
        ]);
    }

    public function test_pemilik_dapat_membuat_komplain_untuk_kamar_kosong(): void
    {
        $this->loginSebagaiPemilik();
        $idKamar = $this->buatKamar('12');

        $this->postJson('/api/komplain', [
            'id_kamar' => $idKamar,
            'judul' => 'Cat dinding terkelupas',
            'kategori' => 'fasilitas',
            'deskripsi' => 'Area dekat jendela perlu dicat ulang.',
            'prioritas' => 'rendah',
        ])
            ->assertCreated()
            ->assertJsonPath('data.id_penghuni', null)
            ->assertJsonPath('data.prioritas', 'rendah');
    }

    public function test_validasi_input_komplain_mengembalikan_422(): void
    {
        $this->loginSebagaiPemilik();

        $this->postJson('/api/komplain', [
            'id_kamar' => 99999,
            'judul' => '',
            'kategori' => 'tidak_valid',
            'deskripsi' => '',
            'prioritas' => 'darurat',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 422)
            ->assertJsonPath('error.status', 'VALIDATION_ERROR')
            ->assertJsonStructure([
                'message',
                'error' => [
                    'details' => ['id_kamar', 'judul', 'kategori', 'deskripsi', 'prioritas'],
                ],
            ]);

        $this->assertDatabaseCount('komplain', 0);
    }

    public function test_listing_filter_dan_ringkasan_kpi_komplain(): void
    {
        $this->loginSebagaiPemilik();
        $kamar01 = $this->buatKamar('01');
        $kamar02 = $this->buatKamar('02');
        $penghuni = $this->buatPenghuniAktifDiKamar($kamar01, 'Budi');

        Komplain::create([
            'id_kamar' => $kamar01,
            'id_penghuni' => $penghuni,
            'judul' => 'Lampu kamar mati',
            'kategori' => 'listrik',
            'deskripsi' => 'Lampu utama berkedip lalu mati.',
            'prioritas' => 'tinggi',
            'status' => 'baru',
            'tanggal_lapor' => now()->subHours(3),
        ]);

        Komplain::create([
            'id_kamar' => $kamar02,
            'judul' => 'AC kurang dingin',
            'kategori' => 'fasilitas',
            'deskripsi' => 'Perlu cuci AC rutin.',
            'prioritas' => 'sedang',
            'status' => 'diproses',
            'tanggal_lapor' => now()->subHours(2),
        ]);

        Komplain::create([
            'id_kamar' => $kamar01,
            'id_penghuni' => $penghuni,
            'judul' => 'Wastafel mampet',
            'kategori' => 'air',
            'deskripsi' => 'Air lambat surut.',
            'prioritas' => 'rendah',
            'status' => 'selesai',
            'tanggal_lapor' => now()->subDay(),
            'tanggal_selesai' => now()->subHours(1),
        ]);

        Komplain::create([
            'id_kamar' => $kamar02,
            'judul' => 'Permintaan ganti warna cat',
            'kategori' => 'lainnya',
            'deskripsi' => 'Di luar ketentuan kost.',
            'prioritas' => 'rendah',
            'status' => 'ditolak',
            'tanggal_lapor' => now()->subDays(2),
        ]);

        // List semua + verifikasi KPI.
        $this->getJson('/api/komplain')
            ->assertOk()
            ->assertJsonCount(4, 'data')
            ->assertJsonPath('summary.total', 4)
            ->assertJsonPath('summary.baru', 1)
            ->assertJsonPath('summary.diproses', 1)
            ->assertJsonPath('summary.selesai', 1)
            ->assertJsonPath('summary.ditolak', 1);

        // Filter status tetap menjaga ringkasan KPI menyeluruh.
        $this->getJson('/api/komplain?status=baru')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.judul', 'Lampu kamar mati')
            ->assertJsonPath('summary.total', 4)
            ->assertJsonPath('summary.diproses', 1);

        // Filter prioritas & kategori & id_kamar.
        $this->getJson('/api/komplain?prioritas=tinggi&kategori=listrik&id_kamar=' . $kamar01)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.judul', 'Lampu kamar mati');

        // Pencarian dengan OR tidak membocorkan filter status yang aktif.
        $this->getJson('/api/komplain?status=diproses&search=Lampu')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        // Pencarian berdasarkan nomor kamar.
        $this->getJson('/api/komplain?search=02')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_detail_update_dan_status_komplain_mengelola_tanggal_selesai(): void
    {
        $this->loginSebagaiPemilik();
        $idKamar = $this->buatKamar('07');

        $komplain = Komplain::create([
            'id_kamar' => $idKamar,
            'judul' => 'Stop kontak longgar',
            'kategori' => 'listrik',
            'deskripsi' => 'Stop kontak dekat meja belajar goyang.',
            'prioritas' => 'sedang',
            'status' => 'baru',
            'tanggal_lapor' => now()->subDay(),
        ]);

        // Show detail.
        $this->getJson("/api/komplain/{$komplain->id_komplain}")
            ->assertOk()
            ->assertJsonPath('data.judul', 'Stop kontak longgar');

        // Update detail.
        $this->putJson("/api/komplain/{$komplain->id_komplain}", [
            'judul' => 'Stop kontak kamar longgar',
            'prioritas' => 'tinggi',
        ])
            ->assertOk()
            ->assertJsonPath('data.judul', 'Stop kontak kamar longgar')
            ->assertJsonPath('data.prioritas', 'tinggi');

        // Ubah status ke selesai -> tanggal_selesai terisi otomatis & catatan tersimpan.
        $resSelesai = $this->patchJson("/api/komplain/{$komplain->id_komplain}/status", [
            'status' => 'selesai',
            'catatan_penanganan' => 'Sudah diganti stop kontak baru oleh teknisi.',
        ]);

        $resSelesai->assertOk()
            ->assertJsonPath('data.status', 'selesai')
            ->assertJsonPath('data.catatan_penanganan', 'Sudah diganti stop kontak baru oleh teknisi.');

        $this->assertNotNull($resSelesai->json('data.tanggal_selesai'));

        // Kembalikan ke diproses -> tanggal_selesai di-reset ke null.
        $this->patchJson("/api/komplain/{$komplain->id_komplain}/status", [
            'status' => 'diproses',
            'catatan_penanganan' => 'Dicek ulang karena masih kendor.',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'diproses')
            ->assertJsonPath('data.tanggal_selesai', null);

        // Data tidak ditemukan -> 404.
        $this->getJson('/api/komplain/99999')
            ->assertNotFound()
            ->assertJsonPath('error.status', 'NOT_FOUND');
    }

    public function test_hapus_komplain_berhasil(): void
    {
        $this->loginSebagaiPemilik();
        $idKamar = $this->buatKamar('15');

        $komplain = Komplain::create([
            'id_kamar' => $idKamar,
            'judul' => 'Pintu berdecit',
            'kategori' => 'fasilitas',
            'deskripsi' => 'Engsel perlu oli.',
            'prioritas' => 'rendah',
            'status' => 'baru',
            'tanggal_lapor' => now(),
        ]);

        $this->deleteJson("/api/komplain/{$komplain->id_komplain}")
            ->assertOk()
            ->assertJsonPath('message', 'Data komplain berhasil dihapus.');

        $this->assertDatabaseMissing('komplain', [
            'id_komplain' => $komplain->id_komplain,
        ]);

        $this->deleteJson("/api/komplain/{$komplain->id_komplain}")
            ->assertNotFound();
    }

    public function test_halaman_web_komplain_merender_ui_alpine(): void
    {
        $pemilik = User::factory()->create(['role' => 'pemilik']);

        $this->actingAs($pemilik)
            ->get('/komplain')
            ->assertOk()
            ->assertSee('komplainPage()', false)
            ->assertSee('Catat Komplain');
    }
}
