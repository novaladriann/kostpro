<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\LaporanKeuanganService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LaporanKeuanganTest extends TestCase
{
    use RefreshDatabase;

    private function buatFixtureKeuangan(): array
    {
        $idPemilik = DB::table('pemilik')->insertGetId([
            'nama_pemilik' => 'Pemilik Laporan',
            'email' => uniqid('pemilik-lp-') . '@test.com',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $idKost = DB::table('kos')->insertGetId([
            'nama_kost' => 'Kost Griya Laporan',
            'alamat' => 'Jl. Merdeka No. 10, Bandung',
            'id_pemilik' => $idPemilik,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $idKamar1 = DB::table('kamar')->insertGetId([
            'no_kamar' => '01',
            'lantai' => 1,
            'tipe_kamar' => 'Standard',
            'harga' => 1000000,
            'status' => 'terisi',
            'id_kost' => $idKost,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $idKamar2 = DB::table('kamar')->insertGetId([
            'no_kamar' => '12',
            'lantai' => 2,
            'tipe_kamar' => 'VIP',
            'harga' => 1500000,
            'status' => 'terisi',
            'id_kost' => $idKost,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $idPenghuni1 = DB::table('penghuni')->insertGetId([
            'nama_penghuni' => 'Rina Kusuma',
            'no_telepon' => '081234567891',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $idPenghuni2 = DB::table('penghuni')->insertGetId([
            'nama_penghuni' => 'Bagus Pratama',
            'no_telepon' => '081234567892',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $idPenghunian1 = DB::table('penghunian')->insertGetId([
            'id_kamar' => $idKamar1,
            'id_penghuni' => $idPenghuni1,
            'skema_sewa' => 'bulanan',
            'tanggal_mulai' => '2026-11-01',
            'status' => 'aktif',
            'penyewa_utama' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $idPenghunian2 = DB::table('penghunian')->insertGetId([
            'id_kamar' => $idKamar2,
            'id_penghuni' => $idPenghuni2,
            'skema_sewa' => 'bulanan',
            'tanggal_mulai' => '2026-11-01',
            'status' => 'aktif',
            'penyewa_utama' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 1) Terverifikasi Desember 2026 -> HARUS masuk laporan Desember 2026
        DB::table('pembayaran')->insert([
            'id_penghunian' => $idPenghunian1,
            'jenis_pembayaran' => 'pelunasan',
            'tanggal_bayar' => '2026-12-05',
            'periode_tagihan' => '2026-12-01',
            'jumlah' => 1000000,
            'metode_pembayaran' => 'transfer',
            'status' => 'terverifikasi',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 2) Menunggu verifikasi Desember 2026 -> HARUS diabaikan
        DB::table('pembayaran')->insert([
            'id_penghunian' => $idPenghunian2,
            'jenis_pembayaran' => 'cicilan',
            'tanggal_bayar' => '2026-12-10',
            'periode_tagihan' => '2026-12-01',
            'jumlah' => 500000,
            'metode_pembayaran' => 'qris',
            'status' => 'menunggu_verifikasi',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 3) Ditolak Desember 2026 -> HARUS diabaikan
        DB::table('pembayaran')->insert([
            'id_penghunian' => $idPenghunian2,
            'jenis_pembayaran' => 'cicilan',
            'tanggal_bayar' => '2026-12-11',
            'periode_tagihan' => '2026-12-01',
            'jumlah' => 300000,
            'metode_pembayaran' => 'tunai',
            'status' => 'ditolak',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 4) Terverifikasi November 2026 -> HARUS diabaikan pada filter Desember 2026, tapi MASUK pada bulan=semua
        DB::table('pembayaran')->insert([
            'id_penghunian' => $idPenghunian2,
            'jenis_pembayaran' => 'dp',
            'tanggal_bayar' => '2026-11-15',
            'periode_tagihan' => '2026-11-01',
            'jumlah' => 750000,
            'metode_pembayaran' => 'qris',
            'status' => 'terverifikasi',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Tagihan aktif belum lunas & terlambat pada Kamar 12
        DB::table('tagihan')->insert([
            'id_penghunian' => $idPenghunian2,
            'jenis_tagihan' => 'bulanan',
            'periode' => '2026-12-01',
            'kode_periode' => '2026-12',
            'jatuh_tempo' => '2026-12-05',
            'jumlah_tagihan' => 1500000,
            'jumlah_terbayar' => 500000,
            'sisa_tagihan' => 1000000,
            'status' => 'belum_lunas',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [
            'id_penghunian_1' => $idPenghunian1,
            'id_penghunian_2' => $idPenghunian2,
        ];
    }

    public function test_proteksi_akses_halaman_dan_export_laporan_keuangan(): void
    {
        // Tamu diarahkan ke /login
        $this->get('/laporan')->assertRedirect('/login');
        $this->get('/laporan/export/csv')->assertRedirect('/login');
        $this->get('/laporan/export/pdf')->assertRedirect('/login');

        // Role penghuni ditolak (403)
        $penghuni = User::factory()->create(['role' => 'penghuni']);
        $this->actingAs($penghuni)->get('/laporan')->assertForbidden();
        $this->actingAs($penghuni)->get('/laporan/export/csv')->assertForbidden();
        $this->actingAs($penghuni)->get('/laporan/export/pdf')->assertForbidden();

        // Role pemilik diizinkan (200)
        $pemilik = User::factory()->create(['role' => 'pemilik']);
        $this->actingAs($pemilik)
            ->get('/laporan?bulan=12&tahun=2026')
            ->assertOk()
            ->assertSee('Laporan Keuangan')
            ->assertSee('Desember 2026');
    }

    public function test_akurasi_perhitungan_filter_bulan_tahun_dan_hemat_query(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 23, 12, 0, 0, 'Asia/Jakarta'));

        try {
            $this->buatFixtureKeuangan();
            $service = app(LaporanKeuanganService::class);

            // Verifikasi hanya 2 query SQL dieksekusi oleh getLaporan()
            DB::flushQueryLog();
            DB::enableQueryLog();
            $desember = $service->getLaporan(12, 2026);
            $queryCount = count(DB::getQueryLog());
            DB::disableQueryLog();

            $this->assertSame(2, $queryCount);
            $this->assertSame('Desember 2026', $desember['periode_label']);
            $this->assertSame(1000000.0, $desember['ringkasan']['total_pemasukan']);
            $this->assertSame(1, $desember['ringkasan']['jumlah_transaksi']);
            $this->assertSame(1000000.0, $desember['ringkasan']['total_tunggakan']);
            $this->assertSame(1, $desember['ringkasan']['jumlah_kamar_menunggak']);
            $this->assertSame('Rina Kusuma', $desember['rincian_pemasukan'][0]['nama_penghuni']);
            $this->assertSame('Transfer', $desember['rincian_pemasukan'][0]['metode_pembayaran']);
            $this->assertSame('terlambat', $desember['daftar_tunggakan'][0]['status']);
            $this->assertSame('Bagus Pratama', $desember['daftar_tunggakan'][0]['nama_penghuni']);

            // Filter semua bulan (1 tahun penuh) mencakup November + Desember (hanya terverifikasi)
            $tahunan = $service->getLaporan('semua', 2026);
            $this->assertSame('Tahun 2026', $tahunan['periode_label']);
            $this->assertSame(1750000.0, $tahunan['ringkasan']['total_pemasukan']);
            $this->assertSame(2, $tahunan['ringkasan']['jumlah_transaksi']);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_export_csv_dan_pdf_mengembalikan_konten_dan_header_valid(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 23, 12, 0, 0, 'Asia/Jakarta'));

        try {
            $this->buatFixtureKeuangan();
            $pemilik = User::factory()->create(['role' => 'pemilik']);

            // Export CSV
            $csvResponse = $this->actingAs($pemilik)
                ->get('/laporan/export/csv?bulan=12&tahun=2026');

            $csvResponse->assertOk();
            $this->assertStringContainsString('text/csv', (string) $csvResponse->headers->get('content-type'));
            $this->assertStringContainsString(
                'Laporan-Keuangan-KOSTPRO-desember-2026.csv',
                (string) $csvResponse->headers->get('content-disposition')
            );

            $csvBody = $csvResponse->streamedContent();
            $this->assertStringStartsWith("\xEF\xBB\xBF", $csvBody);
            $this->assertStringContainsString('Rina Kusuma', $csvBody);
            $this->assertStringContainsString('1000000', $csvBody);
            $this->assertStringContainsString('Desember 2026', $csvBody);
            // Transaksi bulan November (750000) tidak masuk di CSV Desember
            $this->assertStringNotContainsString('750000', $csvBody);

            // Export PDF
            $pdfResponse = $this->actingAs($pemilik)
                ->get('/laporan/export/pdf?bulan=12&tahun=2026');

            $pdfResponse->assertOk();
            $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('content-type'));
            $this->assertStringContainsString(
                'Laporan-Keuangan-KOSTPRO-desember-2026.pdf',
                (string) $pdfResponse->headers->get('content-disposition')
            );
            $this->assertStringStartsWith('%PDF-', (string) $pdfResponse->getContent());

            // Pastikan template PDF laporan memakai format hitam-putih resmi tanpa gaya web/pill warna
            $laporan = app(LaporanKeuanganService::class)->getLaporan(12, 2026);
            $htmlPdf = view('pdf.laporan-keuangan', [
                'laporan' => $laporan,
                'namaKost' => 'Kost Griya Laporan',
                'alamatKost' => 'Jl. Merdeka No. 10, Bandung',
                'kotaKost' => 'Bandung',
                'namaPemilik' => 'Pemilik Laporan',
                'tanggalCetak' => Carbon::create(2026, 12, 23, 17, 34, 0, 'Asia/Jakarta'),
            ])->render();

            $this->assertStringContainsString('KOST GRIYA LAPORAN', $htmlPdf);
            $this->assertStringContainsString('I. Ikhtisar Keuangan', $htmlPdf);
            $this->assertStringContainsString('II. Rincian Pemasukan Terverifikasi', $htmlPdf);
            $this->assertStringContainsString('III. Daftar Tunggakan Aktif', $htmlPdf);
            $this->assertStringContainsString('TOTAL PEMASUKAN', $htmlPdf);
            $this->assertStringContainsString('TOTAL SISA TAGIHAN', $htmlPdf);
            $this->assertStringContainsString('Bandung, 23 Desember 2026', $htmlPdf);
            $this->assertStringContainsString('Pengelola / Pemilik Kost,', $htmlPdf);
            $this->assertStringNotContainsString('border-radius', $htmlPdf);
            $this->assertStringNotContainsString('#006948', $htmlPdf);
        } finally {
            Carbon::setTestNow();
        }
    }
}
