<?php

namespace Tests\Feature;

use App\Models\Penghuni;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfilKostPasswordTest extends TestCase
{
    use RefreshDatabase;

    private function buatKosDenganKamar(string $namaKost = 'Kost Awal', int $jumlahKamar = 3): int
    {
        $idPemilik = DB::table('pemilik')->insertGetId([
            'nama_pemilik' => 'Ibu Pemilik',
            'email' => 'pemilik-kos@test.com',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $idKost = DB::table('kos')->insertGetId([
            'nama_kost' => $namaKost,
            'alamat' => 'Jl. Lama No. 1',
            'deskripsi' => 'Deskripsi awal',
            'fasilitas' => 'WiFi',
            'id_pemilik' => $idPemilik,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        for ($i = 1; $i <= $jumlahKamar; $i++) {
            DB::table('kamar')->insert([
                'no_kamar' => str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'lantai' => 1,
                'tipe_kamar' => 'Standard',
                'harga' => 600000,
                'status' => 'kosong',
                'id_kost' => $idKost,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return $idKost;
    }

    public function test_pemilik_dapat_memperbarui_profil_kost_dan_tampil_dinamis_di_dashboard(): void
    {
        $this->buatKosDenganKamar('Kost Lama', 4);

        $pemilik = User::factory()->create(['role' => 'pemilik']);
        $penghuni = User::factory()->create(['role' => 'penghuni']);

        // Penghuni ditolak 403
        $this->actingAs($penghuni)
            ->put(route('pengaturan-sewa.profil-kost.update'), [
                'nama_kost' => 'Kost Dibajak',
            ])
            ->assertForbidden();

        // Pemilik berhasil update profil kost
        $this->actingAs($pemilik)
            ->put(route('pengaturan-sewa.profil-kost.update'), [
                'nama_kost' => 'Kost Melati Nusantara',
                'alamat' => 'Jl. Pemuda No. 88, Cirebon',
                'deskripsi' => 'Kost nyaman dekat kampus.',
                'fasilitas' => 'WiFi, CCTV, Parkir Motor, Dapur Bersama',
            ])
            ->assertRedirect(route('pengaturan-sewa.index', ['tab' => 'profil']))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('kos', [
            'nama_kost' => 'Kost Melati Nusantara',
            'alamat' => 'Jl. Pemuda No. 88, Cirebon',
            'deskripsi' => 'Kost nyaman dekat kampus.',
            'fasilitas' => 'WiFi, CCTV, Parkir Motor, Dapur Bersama',
        ]);

        // Nama kost baru & jumlah kamar dinamis langsung tampil di /dashboard
        $this->actingAs($pemilik)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Kost Melati Nusantara')
            ->assertSee('4 Kamar Aktif')
            ->assertDontSee('Kost Griya Harmoni')
            ->assertDontSee('23 Kamar Aktif');
    }

    public function test_pemilik_dapat_membuat_profil_kost_jika_tabel_kos_masih_kosong(): void
    {
        $pemilik = User::factory()->create(['role' => 'pemilik']);

        $this->actingAs($pemilik)
            ->put(route('pengaturan-sewa.profil-kost.update'), [
                'nama_kost' => 'Kost Baru Pertama',
                'alamat' => 'Jl. Merdeka No. 10',
            ])
            ->assertRedirect(route('pengaturan-sewa.index', ['tab' => 'profil']))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('kos', [
            'nama_kost' => 'Kost Baru Pertama',
            'alamat' => 'Jl. Merdeka No. 10',
        ]);
    }

    public function test_validasi_profil_kost_wajib_nama_kost(): void
    {
        $pemilik = User::factory()->create(['role' => 'pemilik']);

        $this->actingAs($pemilik)
            ->from(route('pengaturan-sewa.index', ['tab' => 'profil']))
            ->put(route('pengaturan-sewa.profil-kost.update'), [
                'nama_kost' => '',
            ])
            ->assertRedirect(route('pengaturan-sewa.index', ['tab' => 'profil']))
            ->assertSessionHasErrors(['nama_kost'], null, 'profilKost');
    }

    public function test_pemilik_dapat_mengubah_kata_sandi_dan_login_dengan_sandi_baru(): void
    {
        $pemilik = User::create([
            'name' => 'Pemilik Uji',
            'email' => 'pemilik-pw@kostpro.test',
            'password' => Hash::make('passwordLama123'),
            'role' => 'pemilik',
        ]);

        $this->actingAs($pemilik)
            ->from(route('pengaturan-sewa.index', ['tab' => 'keamanan']))
            ->put(route('akun.password.update'), [
                'current_password' => 'passwordLama123',
                'password' => 'passwordBaru456',
                'password_confirmation' => 'passwordBaru456',
            ])
            ->assertRedirect(route('pengaturan-sewa.index', ['tab' => 'keamanan']))
            ->assertSessionHas('success', 'Kata sandi berhasil diperbarui.');

        $this->assertTrue(Hash::check('passwordBaru456', $pemilik->fresh()->password));

        // Logout lalu login ulang menggunakan kata sandi baru
        $this->post('/logout');

        $this->post('/login', [
            'email' => 'pemilik-pw@kostpro.test',
            'password' => 'passwordLama123',
        ])->assertSessionHasErrors('email');

        $this->post('/login', [
            'email' => 'pemilik-pw@kostpro.test',
            'password' => 'passwordBaru456',
        ])->assertRedirect('/dashboard');
    }

    public function test_penghuni_dapat_mengubah_kata_sandi_dan_login_dengan_sandi_baru(): void
    {
        $user = User::create([
            'name' => 'Penghuni Uji',
            'email' => 'penghuni-pw@kostpro.test',
            'password' => Hash::make('penghuni123'),
            'role' => 'penghuni',
        ]);

        Penghuni::create([
            'user_id' => $user->id,
            'nama_penghuni' => 'Penghuni Uji',
            'no_telepon' => '081234567890',
            'email' => 'penghuni-pw@kostpro.test',
        ]);

        $this->actingAs($user)
            ->from(route('penghuni.dashboard'))
            ->put(route('akun.password.update'), [
                'current_password' => 'penghuni123',
                'password' => 'sandiPenghuniBaru99',
                'password_confirmation' => 'sandiPenghuniBaru99',
            ])
            ->assertRedirect(route('penghuni.dashboard'))
            ->assertSessionHas('success', 'Kata sandi berhasil diperbarui.');

        $this->assertTrue(Hash::check('sandiPenghuniBaru99', $user->fresh()->password));

        $this->post('/logout');

        $this->post('/login', [
            'email' => 'penghuni-pw@kostpro.test',
            'password' => 'sandiPenghuniBaru99',
        ])->assertRedirect(route('penghuni.dashboard'));
    }

    public function test_ubah_kata_sandi_gagal_bila_sandi_lama_salah_atau_konfirmasi_tidak_cocok(): void
    {
        // Tamu -> redirect /login
        $this->put(route('akun.password.update'), [])->assertRedirect(route('login'));

        $pemilik = User::create([
            'name' => 'Pemilik Uji Error',
            'email' => 'pemilik-err@kostpro.test',
            'password' => Hash::make('rahasia1234'),
            'role' => 'pemilik',
        ]);

        // current_password salah -> error bag passwordUpdate
        $this->actingAs($pemilik)
            ->from(route('pengaturan-sewa.index', ['tab' => 'keamanan']))
            ->put(route('akun.password.update'), [
                'current_password' => 'salahBanget',
                'password' => 'passwordBaru123',
                'password_confirmation' => 'passwordBaru123',
            ])
            ->assertRedirect(route('pengaturan-sewa.index', ['tab' => 'keamanan']))
            ->assertSessionHasErrors(['current_password'], null, 'passwordUpdate');

        // Konfirmasi tidak cocok -> error bag passwordUpdate
        $this->actingAs($pemilik)
            ->from(route('pengaturan-sewa.index', ['tab' => 'keamanan']))
            ->put(route('akun.password.update'), [
                'current_password' => 'rahasia1234',
                'password' => 'passwordBaru123',
                'password_confirmation' => 'tidakCocok999',
            ])
            ->assertRedirect(route('pengaturan-sewa.index', ['tab' => 'keamanan']))
            ->assertSessionHasErrors(['password'], null, 'passwordUpdate');

        // Password lama tidak berubah
        $this->assertTrue(Hash::check('rahasia1234', $pemilik->fresh()->password));
    }
}
