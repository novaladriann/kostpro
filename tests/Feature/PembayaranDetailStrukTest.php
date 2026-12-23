<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PembayaranDetailStrukTest extends TestCase
{
    use RefreshDatabase;

    private function buatPenghuniDenganKamar(
        string $noKamar,
        string $nama,
        string $email,
        string $skema = 'bulanan',
        float $totalSewa = 600000,
        float $dpMinimum = 300000,
        string $tenggat = '2026-11-05'
    ): array {
        $idPemilik = DB::table('pemilik')->insertGetId([
            'nama_pemilik' => 'Pemilik ' . $noKamar,
            'no_telepon' => '08123456789',
            'email' => 'pemilik-' . strtolower($noKamar) . '@test.com',
            'alamat' => 'Alamat Test',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $idKost = DB::table('kos')->insertGetId([
            'nama_kost' => 'Kost ' . $noKamar,
            'alamat' => 'Alamat Kost',
            'deskripsi' => 'Test',
            'fasilitas' => 'WiFi',
            'id_pemilik' => $idPemilik,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $idKamar = DB::table('kamar')->insertGetId([
            'no_kamar' => $noKamar,
            'lantai' => 1,
            'tipe_kamar' => 'Standard',
            'harga' => $totalSewa,
            'harga_tahunan' => $totalSewa * 12,
            'harga_tahunan_1_orang' => $totalSewa * 12,
            'harga_tahunan_2_orang' => $totalSewa * 12,
            'status' => 'terisi',
            'id_kost' => $idKost,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $user = User::create([
            'name' => $nama,
            'email' => $email,
            'password' => Hash::make('password123'),
            'role' => 'penghuni',
        ]);

        $idPenghuni = DB::table('penghuni')->insertGetId([
            'user_id' => $user->id,
            'nama_penghuni' => $nama,
            'no_telepon' => '081234567890',
            'email' => $email,
            'alamat' => 'Cirebon',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $idPenghunian = DB::table('penghunian')->insertGetId([
            'id_kamar' => $idKamar,
            'id_penghuni' => $idPenghuni,
            'tanggal_mulai' => '2026-10-05',
            'tanggal_selesai' => null,
            'status' => 'aktif',
            'penyewa_utama' => true,
            'skema_sewa' => $skema,
            'total_sewa' => $totalSewa,
            'dp_minimum' => $dpMinimum,
            'tenggat_pelunasan' => $tenggat,
            'status_pembayaran' => 'belum_lunas',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [
            'user' => $user,
            'id_kamar' => $idKamar,
            'id_penghuni' => $idPenghuni,
            'id_penghunian' => $idPenghunian,
        ];
    }

    private function buatPemilik(): User
    {
        return User::create([
            'name' => 'Pemilik Kost',
            'email' => 'pemilik-struk@kostpro.test',
            'password' => Hash::make('password123'),
            'role' => 'pemilik',
        ]);
    }

    public function test_detail_pembayaran_rangkaian_dp_hingga_lunas_mengembalikan_rangkaian_kronologis(): void
    {
        $pemilik = $this->buatPemilik();
        $data = $this->buatPenghuniDenganKamar('01', 'Ayu Lestari', 'ayu@kostpro.test');

        $dpRes = $this->actingAs($pemilik, 'sanctum')->postJson('/api/pembayaran', [
            'id_penghunian' => $data['id_penghunian'],
            'jenis_pembayaran' => 'dp',
            'jumlah' => 300000,
            'tanggal_bayar' => '2026-11-01',
            'metode_pembayaran' => 'Transfer',
            'bukti_pembayaran' => 'bukti/dp-ayu.jpg',
        ])->assertCreated();

        $pelunasanRes = $this->actingAs($pemilik, 'sanctum')->postJson('/api/pembayaran', [
            'id_penghunian' => $data['id_penghunian'],
            'jenis_pembayaran' => 'pelunasan',
            'jumlah' => 300000,
            'tanggal_bayar' => '2026-11-04',
            'metode_pembayaran' => 'Tunai',
        ])->assertCreated();

        $idDp = $dpRes->json('data.pembayaran.id_pembayaran');
        $idPelunasan = $pelunasanRes->json('data.pembayaran.id_pembayaran');

        $detailPelunasan = $this->actingAs($pemilik, 'sanctum')
            ->getJson("/api/pembayaran/{$idPelunasan}")
            ->assertOk()
            ->assertJsonPath('data.id_pembayaran', $idPelunasan)
            ->assertJsonPath('data.is_rangkaian_awal', true)
            ->assertJsonCount(2, 'data.rangkaian_pembayaran')
            ->assertJsonPath('data.rangkaian_pembayaran.0.id_pembayaran', $idDp)
            ->assertJsonPath('data.rangkaian_pembayaran.0.jenis_pembayaran', 'dp')
            ->assertJsonPath('data.rangkaian_pembayaran.0.is_current', false)
            ->assertJsonPath('data.rangkaian_pembayaran.1.id_pembayaran', $idPelunasan)
            ->assertJsonPath('data.rangkaian_pembayaran.1.jenis_pembayaran', 'pelunasan')
            ->assertJsonPath('data.rangkaian_pembayaran.1.is_current', true)
            ->assertJsonPath('data.ringkasan_tagihan.jumlah_tagihan', 600000)
            ->assertJsonPath('data.ringkasan_tagihan.jumlah_terbayar', 600000)
            ->assertJsonPath('data.ringkasan_tagihan.sisa_tagihan', 0);

        $this->assertStringContainsString("/pembayaran/{$idPelunasan}/struk", (string) $detailPelunasan->json('data.struk_url'));

        $detailDp = $this->actingAs($pemilik, 'sanctum')
            ->getJson("/api/pembayaran/{$idDp}")
            ->assertOk()
            ->assertJsonPath('data.is_rangkaian_awal', true)
            ->assertJsonCount(2, 'data.rangkaian_pembayaran');

        $this->assertStringContainsString('storage/bukti/dp-ayu.jpg', (string) $detailDp->json('data.bukti_pembayaran_url'));
    }

    public function test_detail_pembayaran_rutin_tunggal_mengembalikan_is_rangkaian_awal_false(): void
    {
        $pemilik = $this->buatPemilik();
        $data = $this->buatPenghuniDenganKamar('02', 'Budi Santoso', 'budi@kostpro.test');

        // Periode awal: DP + Pelunasan bulan November (tenggat maju ke Desember)
        $this->actingAs($pemilik, 'sanctum')->postJson('/api/pembayaran', [
            'id_penghunian' => $data['id_penghunian'],
            'jenis_pembayaran' => 'dp',
            'jumlah' => 300000,
            'tanggal_bayar' => '2026-11-01',
            'metode_pembayaran' => 'Transfer',
        ])->assertCreated();

        $this->actingAs($pemilik, 'sanctum')->postJson('/api/pembayaran', [
            'id_penghunian' => $data['id_penghunian'],
            'jenis_pembayaran' => 'pelunasan',
            'jumlah' => 300000,
            'tanggal_bayar' => '2026-11-04',
            'metode_pembayaran' => 'Transfer',
        ])->assertCreated();

        // Periode rutin bulan ke-2 (Desember): 1 transaksi langsung lunas tanpa DP
        $rutinRes = $this->actingAs($pemilik, 'sanctum')->postJson('/api/pembayaran', [
            'id_penghunian' => $data['id_penghunian'],
            'jenis_pembayaran' => 'pelunasan',
            'jumlah' => 600000,
            'tanggal_bayar' => '2026-12-03',
            'metode_pembayaran' => 'Transfer',
        ])->assertCreated();

        $idRutin = $rutinRes->json('data.pembayaran.id_pembayaran');

        $this->actingAs($pemilik, 'sanctum')
            ->getJson("/api/pembayaran/{$idRutin}")
            ->assertOk()
            ->assertJsonPath('data.id_pembayaran', $idRutin)
            ->assertJsonPath('data.is_rangkaian_awal', false)
            ->assertJsonCount(0, 'data.rangkaian_pembayaran')
            ->assertJsonPath('data.bukti_pembayaran_url', null);
    }

    public function test_akses_cetak_struk_pdf_dan_proteksi_anti_idor(): void
    {
        $pemilik = $this->buatPemilik();
        $penghuniA = $this->buatPenghuniDenganKamar('03', 'Citra Dewi', 'citra@kostpro.test');
        $penghuniB = $this->buatPenghuniDenganKamar('04', 'Dina Putri', 'dina@kostpro.test');

        $idPembayaran = DB::table('pembayaran')->insertGetId([
            'id_penghunian' => $penghuniA['id_penghunian'],
            'jenis_pembayaran' => 'dp',
            'tanggal_bayar' => '2026-11-02',
            'periode_tagihan' => '2026-11-01',
            'jumlah' => 300000,
            'metode_pembayaran' => 'Transfer',
            'status' => 'terverifikasi',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 1. Tamu -> redirect /login
        $this->get("/pembayaran/{$idPembayaran}/struk")
            ->assertRedirect(route('login'));

        // 2. Pemilik -> 200 application/pdf
        $resPemilik = $this->actingAs($pemilik)
            ->get("/pembayaran/{$idPembayaran}/struk")
            ->assertOk();

        $this->assertStringContainsString('application/pdf', (string) $resPemilik->headers->get('content-type'));
        $this->assertStringContainsString("Struk-KOSTPRO-{$idPembayaran}.pdf", (string) $resPemilik->headers->get('content-disposition'));
        $this->assertStringStartsWith('%PDF-', (string) $resPemilik->getContent());

        // 3. Penghuni pemilik transaksi -> 200 application/pdf
        $resPemilikTransaksi = $this->actingAs($penghuniA['user'])
            ->get("/pembayaran/{$idPembayaran}/struk")
            ->assertOk();

        $this->assertStringContainsString('application/pdf', (string) $resPemilikTransaksi->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', (string) $resPemilikTransaksi->getContent());

        // 4. Penghuni lain -> 403 (anti-IDOR)
        $this->actingAs($penghuniB['user'])
            ->get("/pembayaran/{$idPembayaran}/struk")
            ->assertForbidden();
    }

    public function test_portal_penghuni_menampilkan_tombol_struk_pdf_hanya_untuk_pembayaran_terverifikasi(): void
    {
        $penghuniA = $this->buatPenghuniDenganKamar('05', 'Eka Sari', 'eka@kostpro.test');

        $idTerverifikasi = DB::table('pembayaran')->insertGetId([
            'id_penghunian' => $penghuniA['id_penghunian'],
            'jenis_pembayaran' => 'dp',
            'tanggal_bayar' => '2026-11-02',
            'jumlah' => 300000,
            'metode_pembayaran' => 'Transfer',
            'status' => 'terverifikasi',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $idMenunggu = DB::table('pembayaran')->insertGetId([
            'id_penghunian' => $penghuniA['id_penghunian'],
            'jenis_pembayaran' => 'pelunasan',
            'tanggal_bayar' => '2026-11-05',
            'jumlah' => 300000,
            'metode_pembayaran' => 'Transfer',
            'status' => 'menunggu_verifikasi',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($penghuniA['user'])
            ->get(route('penghuni.dashboard'))
            ->assertOk()
            ->assertSee(route('pembayaran.struk', ['id' => $idTerverifikasi]), false)
            ->assertDontSee(route('pembayaran.struk', ['id' => $idMenunggu]), false);
    }

    public function test_template_kuitansi_pdf_menggunakan_format_resmi_dan_tanggal_indonesia(): void
    {
        $pemilik = $this->buatPemilik();
        $data = $this->buatPenghuniDenganKamar('06', 'Farah Nabila', 'farah@kostpro.test', 'bulanan', 600000, 300000, '2026-12-05');

        $bayarRes = $this->actingAs($pemilik, 'sanctum')->postJson('/api/pembayaran', [
            'id_penghunian' => $data['id_penghunian'],
            'jenis_pembayaran' => 'dp',
            'jumlah' => 300000,
            'tanggal_bayar' => '2026-12-18',
            'metode_pembayaran' => 'transfer',
        ])->assertCreated();

        $idPembayaran = $bayarRes->json('data.pembayaran.id_pembayaran');

        $detail = $this->actingAs($pemilik, 'sanctum')
            ->getJson("/api/pembayaran/{$idPembayaran}")
            ->assertOk()
            ->assertJsonPath('data.periode_label', 'Desember 2026')
            ->json('data');

        $html = view('pdf.struk-pembayaran', [
            'detail' => $detail,
            'tanggalCetak' => \Carbon\Carbon::parse('2026-12-23 13:52:00', 'Asia/Jakarta'),
        ])->render();

        $this->assertStringContainsString('KUITANSI PEMBAYARAN', $html);
        $this->assertStringContainsString('Telah terima dari', $html);
        $this->assertStringContainsString('Uang sejumlah', $html);
        $this->assertStringContainsString('# Tiga Ratus Ribu Rupiah #', $html);
        $this->assertStringContainsString('Untuk pembayaran', $html);
        $this->assertStringContainsString('Metode / Status', $html);
        $this->assertStringContainsString('Jumlah : Rp 300.000', $html);
        $this->assertStringContainsString('18 Desember 2026', $html);
        $this->assertStringContainsString('23 Desember 2026, 13:52 WIB', $html);
        $this->assertStringContainsString('Desember 2026', $html);
        $this->assertStringContainsString('Transfer', $html);
        $this->assertStringNotContainsString('December', $html);
        $this->assertStringNotContainsString('18 Dec 2026', $html);
        $this->assertStringNotContainsString('border-radius', $html);
        $this->assertStringNotContainsString('#006948', $html);
        $this->assertStringNotContainsString('[Materai Rp 10.000]', $html);

        // Nominal > Rp 5.000.000 menampilkan kotak materai
        $detailBesar = $detail;
        $detailBesar['jumlah'] = 6000000;
        $htmlBesar = view('pdf.struk-pembayaran', [
            'detail' => $detailBesar,
            'tanggalCetak' => \Carbon\Carbon::parse('2026-12-23 13:52:00', 'Asia/Jakarta'),
        ])->render();
        $this->assertStringContainsString('# Enam Juta Rupiah #', $htmlBesar);
        $this->assertStringContainsString('[Materai Rp 10.000]', $htmlBesar);
    }
}
