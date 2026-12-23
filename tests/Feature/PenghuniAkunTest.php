<?php

namespace Tests\Feature;

use App\Models\Penghuni;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PenghuniAkunTest extends TestCase
{
    use RefreshDatabase;

    private function loginSebagaiPemilik(): User
    {
        $pemilik = User::factory()->create(['role' => 'pemilik']);
        Sanctum::actingAs($pemilik);

        return $pemilik;
    }

    private function buatPenghuniDenganKamar(
        string $nama = 'Budi Santoso',
        ?string $email = null,
        ?int $userId = null
    ): Penghuni {
        $idPemilik = DB::table('pemilik')->insertGetId([
            'nama_pemilik' => 'Pemilik Akun Test',
            'email' => uniqid('pemilik-akun-') . '@test.com',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $idKost = DB::table('kos')->insertGetId([
            'nama_kost' => 'Kost Harmoni',
            'id_pemilik' => $idPemilik,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $idKamar = DB::table('kamar')->insertGetId([
            'no_kamar' => (string) random_int(10, 99),
            'lantai' => 1,
            'tipe_kamar' => 'Standard',
            'harga' => 800000,
            'status' => 'terisi',
            'id_kost' => $idKost,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $penghuni = Penghuni::create([
            'user_id' => $userId,
            'nama_penghuni' => $nama,
            'no_telepon' => '081234567890',
            'email' => $email,
        ]);

        DB::table('penghunian')->insert([
            'id_kamar' => $idKamar,
            'id_penghuni' => $penghuni->id_penghuni,
            'tanggal_mulai' => '2026-11-01',
            'status' => 'aktif',
            'penyewa_utama' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $penghuni;
    }

    public function test_tamu_tidak_dapat_mengakses_endpoint_akun_penghuni(): void
    {
        $penghuni = $this->buatPenghuniDenganKamar('Siti');

        $this->postJson("/api/penghuni/{$penghuni->id_penghuni}/akun", [
            'email' => 'siti@kostpro.test',
        ])
            ->assertUnauthorized()
            ->assertJsonPath('error.status', 'UNAUTHORIZED');

        $this->postJson("/api/penghuni/{$penghuni->id_penghuni}/akun/reset-password")
            ->assertUnauthorized()
            ->assertJsonPath('error.status', 'UNAUTHORIZED');
    }

    public function test_role_penghuni_ditolak_mengakses_endpoint_akun_penghuni(): void
    {
        $userPenghuni = User::factory()->create(['role' => 'penghuni']);
        $penghuni = $this->buatPenghuniDenganKamar('Rina');

        Sanctum::actingAs($userPenghuni);

        $this->postJson("/api/penghuni/{$penghuni->id_penghuni}/akun", [
            'email' => 'rina@kostpro.test',
        ])
            ->assertForbidden()
            ->assertJsonPath('error.status', 'FORBIDDEN');

        $this->postJson("/api/penghuni/{$penghuni->id_penghuni}/akun/reset-password")
            ->assertForbidden()
            ->assertJsonPath('error.status', 'FORBIDDEN');
    }

    public function test_pemilik_dapat_membuat_akun_portal_dan_penghuni_langsung_bisa_login(): void
    {
        $this->loginSebagaiPemilik();
        $penghuni = $this->buatPenghuniDenganKamar('Andi Wijaya');

        $response = $this->postJson("/api/penghuni/{$penghuni->id_penghuni}/akun", [
            'email' => 'Andi.Wijaya@KostPro.Test',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.id_penghuni', $penghuni->id_penghuni)
            ->assertJsonPath('data.email', 'andi.wijaya@kostpro.test');

        $tempPassword = (string) $response->json('data.temporary_password');
        $this->assertSame(10, strlen($tempPassword));
        $this->assertDoesNotMatchRegularExpression('/[0Oo1Il]/', $tempPassword);

        $penghuni->refresh();
        $this->assertNotNull($penghuni->user_id);
        $this->assertSame('andi.wijaya@kostpro.test', $penghuni->email);

        $this->assertDatabaseHas('users', [
            'id' => $penghuni->user_id,
            'email' => 'andi.wijaya@kostpro.test',
            'role' => 'penghuni',
            'name' => 'Andi Wijaya',
        ]);

        // Pastikan list penghunian menyertakan relasi penghuni.user (id & email).
        $this->getJson('/api/penghunian?per_page=all')
            ->assertOk()
            ->assertJsonPath('data.0.penghuni.user_id', $penghuni->user_id)
            ->assertJsonPath('data.0.penghuni.user.email', 'andi.wijaya@kostpro.test');

        // Reset guard ke 'web' setelah Sanctum::actingAs() agar Auth::attempt() memakai SessionGuard.
        auth()->forgetGuards();
        auth()->shouldUse('web');

        // Uji login langsung lewat portal terpadu POST /login -> /penghuni/dashboard.
        $this->post('/login', [
            'email' => 'andi.wijaya@kostpro.test',
            'password' => $tempPassword,
        ])->assertRedirect(route('penghuni.dashboard'));

        $this->assertAuthenticatedAs($penghuni->user, 'web');
    }

    public function test_buat_akun_ditolak_jika_penghuni_sudah_punya_akun_atau_email_terpakai(): void
    {
        $this->loginSebagaiPemilik();

        $existingUser = User::factory()->create([
            'email' => 'terpakai@kostpro.test',
            'role' => 'penghuni',
        ]);

        $penghuniSudahPunya = $this->buatPenghuniDenganKamar(
            'Dewi',
            'terpakai@kostpro.test',
            $existingUser->id
        );

        $this->postJson("/api/penghuni/{$penghuniSudahPunya->id_penghuni}/akun", [
            'email' => 'dewi.baru@kostpro.test',
        ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Penghuni ini sudah memiliki akun portal yang aktif.');

        $penghuniLain = $this->buatPenghuniDenganKamar('Eko');

        $this->postJson("/api/penghuni/{$penghuniLain->id_penghuni}/akun", [
            'email' => 'terpakai@kostpro.test',
        ])
            ->assertStatus(422)
            ->assertJsonPath('error.status', 'VALIDATION_ERROR')
            ->assertJsonPath('error.details.email.0', 'Email sudah digunakan oleh akun lain.');

        $this->postJson('/api/penghuni/999999/akun', [
            'email' => 'tidakada@kostpro.test',
        ])->assertNotFound();
    }

    public function test_pemilik_dapat_reset_kata_sandi_dan_sandi_lama_tidak_lagi_berlaku(): void
    {
        $this->loginSebagaiPemilik();

        $passwordLama = 'SandiLama123';
        $userPenghuni = User::factory()->create([
            'name' => 'Farah',
            'email' => 'farah@kostpro.test',
            'password' => Hash::make($passwordLama),
            'role' => 'penghuni',
        ]);

        $penghuni = $this->buatPenghuniDenganKamar('Farah', 'farah@kostpro.test', $userPenghuni->id);

        $response = $this->postJson("/api/penghuni/{$penghuni->id_penghuni}/akun/reset-password");

        $response->assertOk()
            ->assertJsonPath('data.email', 'farah@kostpro.test');

        $passwordBaru = (string) $response->json('data.temporary_password');
        $this->assertSame(10, strlen($passwordBaru));
        $this->assertNotSame($passwordLama, $passwordBaru);

        // Reset guard ke 'web' setelah Sanctum::actingAs() agar Auth::attempt() memakai SessionGuard.
        auth()->forgetGuards();
        auth()->shouldUse('web');

        // Password lama ditolak pada POST /login.
        $this->post('/login', [
            'email' => 'farah@kostpro.test',
            'password' => $passwordLama,
        ])->assertSessionHasErrors('email');
        $this->assertGuest('web');

        // Password sementara baru berhasil login ke /penghuni/dashboard.
        $this->post('/login', [
            'email' => 'farah@kostpro.test',
            'password' => $passwordBaru,
        ])->assertRedirect(route('penghuni.dashboard'));

        $this->assertAuthenticatedAs($userPenghuni->fresh(), 'web');
    }

    public function test_reset_kata_sandi_ditolak_jika_penghuni_belum_punya_akun(): void
    {
        $this->loginSebagaiPemilik();
        $penghuni = $this->buatPenghuniDenganKamar('Gita');

        $this->postJson("/api/penghuni/{$penghuni->id_penghuni}/akun/reset-password")
            ->assertStatus(422)
            ->assertJsonPath('message', 'Penghuni ini belum memiliki akun portal.');
    }
}
