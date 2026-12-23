<?php

namespace Tests\Feature;

use App\Models\Komplain;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PortalPenghuniTest extends TestCase
{
    use RefreshDatabase;

    private function buatKos(): int
    {
        $idPemilik = DB::table('pemilik')->insertGetId([
            'nama_pemilik' => 'Pemilik Portal',
            'email' => uniqid('pemilik-pp-') . '@test.com',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return DB::table('kos')->insertGetId([
            'nama_kost' => 'Kost Griya Harmoni',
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
            'tipe_kamar' => 'Deluxe AC',
            'harga' => 1200000,
            'status' => 'terisi',
            'id_kost' => $idKost,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function buatAkunPenghuniDenganKamar(
        int $idKost,
        string $nama,
        string $noKamar,
        bool $buatPenghunianAktif = true
    ): array {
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

        $idKamar = null;
        $idPenghunian = null;

        if ($buatPenghunianAktif) {
            $idKamar = $this->buatKamar($idKost, $noKamar);

            $idPenghunian = DB::table('penghunian')->insertGetId([
                'id_kamar' => $idKamar,
                'id_penghuni' => $idPenghuni,
                'tanggal_mulai' => '2026-11-01',
                'status' => 'aktif',
                'penyewa_utama' => true,
                'skema_sewa' => 'bulanan',
                'total_sewa' => 1200000,
                'dp_minimum' => 600000,
                'tenggat_pelunasan' => now()->addDays(10)->toDateString(),
                'status_pembayaran' => 'belum_lunas',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return [
            'user' => $user,
            'id_penghuni' => $idPenghuni,
            'id_kamar' => $idKamar,
            'id_penghunian' => $idPenghunian,
        ];
    }

    public function test_proteksi_akses_portal_penghuni(): void
    {
        // Tamu -> redirect ke /login
        $this->get('/penghuni/dashboard')->assertRedirect('/login');
        $this->post('/penghuni/komplain', [])->assertRedirect('/login');

        // Pemilik -> 403 Forbidden
        $pemilik = User::factory()->create(['role' => 'pemilik']);
        $this->actingAs($pemilik)->get('/penghuni/dashboard')->assertForbidden();
        $this->actingAs($pemilik)->post('/penghuni/komplain', [])->assertForbidden();

        // Penghuni -> 200 OK
        $penghuni = User::factory()->create(['role' => 'penghuni']);
        $this->actingAs($penghuni)
            ->get('/penghuni/dashboard')
            ->assertOk()
            ->assertSee('Portal Penghuni')
            ->assertSee('Belum Ada Penghunian Aktif');
    }

    public function test_anti_idor_penghuni_hanya_melihat_data_miliknya_sendiri(): void
    {
        $idKost = $this->buatKos();
        $penghuniA = $this->buatAkunPenghuniDenganKamar($idKost, 'Alya Rahma', '03');
        $penghuniB = $this->buatAkunPenghuniDenganKamar($idKost, 'Bima Pratama', '19');

        DB::table('pembayaran')->insert([
            [
                'id_penghunian' => $penghuniA['id_penghunian'],
                'jenis_pembayaran' => 'dp',
                'tanggal_bayar' => '2026-11-02',
                'jumlah' => 650000,
                'metode_pembayaran' => 'transfer',
                'status' => 'terverifikasi',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id_penghunian' => $penghuniB['id_penghunian'],
                'jenis_pembayaran' => 'pelunasan',
                'tanggal_bayar' => '2026-11-03',
                'jumlah' => 987000,
                'metode_pembayaran' => 'tunai',
                'status' => 'terverifikasi',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        Komplain::create([
            'id_kamar' => $penghuniA['id_kamar'],
            'id_penghuni' => $penghuniA['id_penghuni'],
            'judul' => 'Keran kamar Alya bocor',
            'kategori' => 'air',
            'prioritas' => 'tinggi',
            'deskripsi' => 'Keran wastafel menetes.',
            'status' => 'diproses',
            'catatan_penanganan' => 'Tukang dijadwalkan besok pagi.',
            'tanggal_lapor' => now(),
        ]);

        Komplain::create([
            'id_kamar' => $penghuniB['id_kamar'],
            'id_penghuni' => $penghuniB['id_penghuni'],
            'judul' => 'Rahasia komplain kamar Bima',
            'kategori' => 'listrik',
            'prioritas' => 'tinggi',
            'deskripsi' => 'Stop kontak rusak.',
            'status' => 'baru',
            'catatan_penanganan' => 'Catatan khusus Bima',
            'tanggal_lapor' => now(),
        ]);

        $response = $this->actingAs($penghuniA['user'])->get('/penghuni/dashboard');

        $response->assertOk()
            ->assertSee('Alya Rahma')
            ->assertSee('Kamar 03')
            ->assertSee('Rp 650.000')
            ->assertSee('Rp 550.000')
            ->assertSee('Keran kamar Alya bocor')
            ->assertSee('Tukang dijadwalkan besok pagi.')
            ->assertDontSee('Bima Pratama')
            ->assertDontSee('Kamar 19')
            ->assertDontSee('Rp 987.000')
            ->assertDontSee('Rahasia komplain kamar Bima')
            ->assertDontSee('Catatan khusus Bima');
    }

    public function test_penghuni_dapat_mengirim_komplain_dan_id_kamar_terikat_otomatis(): void
    {
        $idKost = $this->buatKos();
        $penghuniA = $this->buatAkunPenghuniDenganKamar($idKost, 'Citra Dewi', '05');
        $penghuniB = $this->buatAkunPenghuniDenganKamar($idKost, 'Doni Saputra', '14');

        // Kirim juga field palsu id_kamar/id_penghuni milik penghuni B untuk uji anti-IDOR.
        $response = $this->actingAs($penghuniA['user'])
            ->post('/penghuni/komplain', [
                'id_kamar' => $penghuniB['id_kamar'],
                'id_penghuni' => $penghuniB['id_penghuni'],
                'judul' => 'AC kurang dingin',
                'kategori' => 'fasilitas',
                'prioritas' => 'sedang',
                'deskripsi' => 'Suhu AC tetap hangat walau sudah 18 derajat.',
            ]);

        $response->assertRedirect(route('penghuni.dashboard'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('komplain', [
            'id_kamar' => $penghuniA['id_kamar'],
            'id_penghuni' => $penghuniA['id_penghuni'],
            'judul' => 'AC kurang dingin',
            'kategori' => 'fasilitas',
            'prioritas' => 'sedang',
            'status' => 'baru',
            'tanggal_selesai' => null,
        ]);

        $this->assertDatabaseMissing('komplain', [
            'id_kamar' => $penghuniB['id_kamar'],
            'judul' => 'AC kurang dingin',
        ]);
    }

    public function test_validasi_komplain_penghuni_gagal_mengembalikan_errors(): void
    {
        $idKost = $this->buatKos();
        $penghuni = $this->buatAkunPenghuniDenganKamar($idKost, 'Eka Putri', '06');

        $this->actingAs($penghuni['user'])
            ->from('/penghuni/dashboard')
            ->post('/penghuni/komplain', [
                'judul' => '',
                'kategori' => 'tidak_valid',
                'prioritas' => 'darurat',
                'deskripsi' => '',
            ])
            ->assertRedirect('/penghuni/dashboard')
            ->assertSessionHasErrors(['judul', 'kategori', 'prioritas', 'deskripsi']);

        $this->assertDatabaseCount('komplain', 0);
    }

    public function test_penghuni_tanpa_kamar_aktif_ditolak_saat_kirim_komplain(): void
    {
        $idKost = $this->buatKos();
        $penghuniTanpaKamar = $this->buatAkunPenghuniDenganKamar(
            $idKost,
            'Fajar Nugroho',
            '00',
            buatPenghunianAktif: false
        );

        $this->actingAs($penghuniTanpaKamar['user'])
            ->post('/penghuni/komplain', [
                'judul' => 'Lampu lorong redup',
                'kategori' => 'listrik',
                'prioritas' => 'rendah',
                'deskripsi' => 'Mohon dicek lampu depan kamar.',
            ])
            ->assertRedirect(route('penghuni.dashboard'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('komplain', 0);
    }

    public function test_stepper_komplain_menampilkan_alur_normal_dan_ditolak(): void
    {
        $idKost = $this->buatKos();
        $penghuni = $this->buatAkunPenghuniDenganKamar($idKost, 'Gita Larasati', '09');

        Komplain::create([
            'id_kamar' => $penghuni['id_kamar'],
            'id_penghuni' => $penghuni['id_penghuni'],
            'judul' => 'Lampu kamar mandi redup',
            'kategori' => 'listrik',
            'prioritas' => 'sedang',
            'deskripsi' => 'Bohlam mulai berkedip.',
            'status' => 'selesai',
            'catatan_penanganan' => 'Bohlam sudah diganti baru.',
            'tanggal_lapor' => now()->subDays(2),
            'tanggal_selesai' => now()->subDay(),
        ]);

        Komplain::create([
            'id_kamar' => $penghuni['id_kamar'],
            'id_penghuni' => $penghuni['id_penghuni'],
            'judul' => 'Minta tambah kulkas pribadi',
            'kategori' => 'lainnya',
            'prioritas' => 'rendah',
            'deskripsi' => 'Ingin kulkas di kamar.',
            'status' => 'ditolak',
            'catatan_penanganan' => 'Fasilitas kulkas hanya tersedia di dapur bersama.',
            'tanggal_lapor' => now()->subDay(),
        ]);

        $this->actingAs($penghuni['user'])
            ->get('/penghuni/dashboard')
            ->assertOk()
            ->assertSee('kp-stepper', false)
            ->assertSee('Dilaporkan')
            ->assertSee('Diproses')
            ->assertSee('Selesai')
            ->assertSee('kp-stepper--rejected', false)
            ->assertSee('Ditolak')
            ->assertSee('Alasan Penolakan Pemilik')
            ->assertSee('Fasilitas kulkas hanya tersedia di dapur bersama.');
    }

    public function test_seeder_akun_penghuni_idempoten_dan_siap_login(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        // Jalankan AkunPenghuniSeeder dua kali untuk memastikan idempoten.
        $this->seed(\Database\Seeders\AkunPenghuniSeeder::class);

        $this->assertDatabaseHas('users', [
            'email' => 'penghuni@kostpro.test',
            'role' => 'penghuni',
        ]);

        $this->assertSame(
            1,
            User::where('email', 'penghuni@kostpro.test')->count()
        );

        $this->post('/login', [
            'email' => 'penghuni@kostpro.test',
            'password' => 'penghuni123',
        ])->assertRedirect(route('penghuni.dashboard'));
    }
}
