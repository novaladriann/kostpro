<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebRouteAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_tidak_dapat_mengakses_komplain(): void
    {
        $this->get('/komplain')->assertRedirect('/login');
    }

    public function test_penghuni_tidak_dapat_mengakses_komplain(): void
    {
        $penghuni = User::factory()->create(['role' => 'penghuni']);

        $this->actingAs($penghuni)->get('/komplain')->assertForbidden();
    }

    public function test_pemilik_dapat_mengakses_komplain_dan_pengaturan_sewa(): void
    {
        $pemilik = User::factory()->create(['role' => 'pemilik']);

        $this->actingAs($pemilik)->get('/komplain')->assertOk();
        $this->actingAs($pemilik)->get('/pengaturan-sewa')->assertOk();
        $this->actingAs($pemilik)->get('/penyewa')->assertNotFound();
    }

    public function test_penghuni_dapat_mengakses_dashboard_penghuni(): void
    {
        $penghuni = User::factory()->create(['role' => 'penghuni']);

        $this->actingAs($penghuni)->get('/penghuni/dashboard')->assertOk();
    }
}
