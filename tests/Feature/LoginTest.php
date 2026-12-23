<?php

namespace Tests\Feature;

use App\Models\Penghuni;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    // Test unified login pemilik -> redirect ke /dashboard
    public function test_login_berhasil(): void
    {
        $user = User::create([
            'name' => 'Pemilik Kost',
            'email' => 'pemilik@gmail.com',
            'password' => Hash::make('password123'),
            'role' => 'pemilik',
        ]);

        $response = $this->post('/login', [
            'email' => 'pemilik@gmail.com',
            'password' => 'password123',
        ]);

        $response->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
    }

    // Test unified login penghuni -> redirect langsung ke /penghuni/dashboard
    public function test_login_penghuni_berhasil_diarahkan_ke_portal_penghuni(): void
    {
        $user = User::create([
            'name' => 'Teh Erin',
            'email' => 'penghuni@kostpro.test',
            'password' => Hash::make('penghuni123'),
            'role' => 'penghuni',
        ]);

        Penghuni::create([
            'user_id' => $user->id,
            'nama_penghuni' => 'Teh Erin',
            'no_telepon' => '081234567890',
            'email' => 'penghuni@kostpro.test',
        ]);

        $response = $this->post('/login', [
            'email' => 'penghuni@kostpro.test',
            'password' => 'penghuni123',
        ]);

        $response->assertRedirect(route('penghuni.dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    // Test penghuni tanpa data profil penghuni ditolak dengan pesan ramah
    public function test_login_penghuni_tanpa_profil_penghuni_ditolak(): void
    {
        User::create([
            'name' => 'Akun Tanpa Profil',
            'email' => 'tanpaprofil@kostpro.test',
            'password' => Hash::make('penghuni123'),
            'role' => 'penghuni',
        ]);

        $response = $this->post('/login', [
            'email' => 'tanpaprofil@kostpro.test',
            'password' => 'penghuni123',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    // Test kompatibilitas GET /login/penghuni -> redirect ke /login
    public function test_halaman_login_penghuni_diarahkan_ke_login_terpadu(): void
    {
        $this->get('/login/penghuni')->assertRedirect(route('login'));
    }

    // Test login gagal dengan password yang salah
    public function test_login_gagal(): void
    {
        User::create([
            'name' => 'Pemilik Kost',
            'email' => 'pemilik@gmail.com',
            'password' => Hash::make('password123'),
            'role' => 'pemilik',
        ]);

        $response = $this->post('/login', [
            'email' => 'pemilik@gmail.com',
            'password' => 'password_salah',
        ]);

        $response->assertSessionHasErrors('email');

        $this->assertGuest();
    }
}
