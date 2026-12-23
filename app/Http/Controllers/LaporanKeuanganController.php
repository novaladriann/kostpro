<?php

namespace App\Http\Controllers;

use App\Services\LaporanKeuanganService;
use App\Support\Terbilang;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanKeuanganController extends Controller
{
    public function __construct(
        private LaporanKeuanganService $laporanKeuanganService
    ) {
    }

    public function index(Request $request): View
    {
        [$bulan, $tahun] = $this->resolvePeriode($request);
        $laporan = $this->laporanKeuanganService->getLaporan($bulan, $tahun);

        return view('laporan', [
            'laporan' => $laporan,
            'daftarBulan' => LaporanKeuanganService::BULAN_INDONESIA,
            'pilihanTahun' => $this->laporanKeuanganService->getPilihanTahun($laporan['tahun']),
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        [$bulan, $tahun] = $this->resolvePeriode($request);
        $laporan = $this->laporanKeuanganService->getLaporan($bulan, $tahun);
        $filename = 'Laporan-Keuangan-KOSTPRO-' . $laporan['periode_slug'] . '.csv';

        return response()->streamDownload(function () use ($laporan) {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }

            // UTF-8 BOM agar Excel langsung membaca karakter & pemisah dengan benar.
            fwrite($out, "\xEF\xBB\xBF");

            $ringkasan = $laporan['ringkasan'];

            fputcsv($out, ['KOSTPRO - Laporan Keuangan']);
            fputcsv($out, ['Periode', $laporan['periode_label']]);
            fputcsv($out, ['Total Pemasukan Terverifikasi', $ringkasan['total_pemasukan']]);
            fputcsv($out, ['Jumlah Transaksi Terverifikasi', $ringkasan['jumlah_transaksi']]);
            fputcsv($out, ['Total Sisa Tagihan Aktif', $ringkasan['total_tunggakan']]);
            fputcsv($out, ['Jumlah Kamar Menunggak', $ringkasan['jumlah_kamar_menunggak']]);
            fputcsv($out, []);

            fputcsv($out, ['RINCIAN PEMASUKAN TERVERIFIKASI']);
            fputcsv($out, [
                'No',
                'Tanggal Bayar',
                'No. Referensi',
                'Nama Penghuni',
                'Kamar',
                'Lantai',
                'Jenis Pembayaran',
                'Metode Pembayaran',
                'Nominal (Rp)',
            ]);

            foreach ($laporan['rincian_pemasukan'] as $i => $item) {
                fputcsv($out, [
                    $i + 1,
                    $item['tanggal_bayar_label'],
                    $item['nomor_referensi'],
                    $this->safeCsvCell($item['nama_penghuni']),
                    'Kamar ' . $item['no_kamar'],
                    'Lantai ' . $item['lantai'],
                    $item['jenis_label'],
                    $item['metode_pembayaran'],
                    $item['jumlah'],
                ]);
            }

            fputcsv($out, ['', '', '', '', '', '', '', 'TOTAL PEMASUKAN', $ringkasan['total_pemasukan']]);

            if (!empty($laporan['daftar_tunggakan'])) {
                fputcsv($out, []);
                fputcsv($out, ['DAFTAR TUNGGAKAN AKTIF']);
                fputcsv($out, [
                    'No',
                    'Kamar',
                    'Lantai',
                    'Nama Penghuni',
                    'Jatuh Tempo',
                    'Status',
                    'Sisa Tagihan (Rp)',
                ]);

                foreach ($laporan['daftar_tunggakan'] as $i => $row) {
                    fputcsv($out, [
                        $i + 1,
                        'Kamar ' . $row['no_kamar'],
                        'Lantai ' . $row['lantai'],
                        $this->safeCsvCell($row['nama_penghuni']),
                        $row['jatuh_tempo_label'],
                        $row['status_label'],
                        $row['sisa_tagihan'],
                    ]);
                }

                fputcsv($out, ['', '', '', '', '', 'TOTAL SISA TAGIHAN', $ringkasan['total_tunggakan']]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportPdf(Request $request): Response
    {
        [$bulan, $tahun] = $this->resolvePeriode($request);
        $laporan = $this->laporanKeuanganService->getLaporan($bulan, $tahun);
        $profil = DB::table('kos as k')
            ->leftJoin('pemilik as p', 'p.id_pemilik', '=', 'k.id_pemilik')
            ->first(['k.nama_kost', 'k.alamat', 'p.nama_pemilik']);
        $tanggalCetak = Carbon::now('Asia/Jakarta');

        $pdf = Pdf::loadView('pdf.laporan-keuangan', [
            'laporan' => $laporan,
            'namaKost' => $profil?->nama_kost ?: 'KOSTPRO',
            'alamatKost' => $profil?->alamat,
            'kotaKost' => Terbilang::ekstrakKota($profil?->alamat),
            'namaPemilik' => $profil?->nama_pemilik ?: ($request->user()?->name ?: 'Pemilik Kost'),
            'tanggalCetak' => $tanggalCetak,
        ])->setPaper('a4', 'portrait');

        return $pdf->download('Laporan-Keuangan-KOSTPRO-' . $laporan['periode_slug'] . '.pdf');
    }

    private function resolvePeriode(Request $request): array
    {
        $now = Carbon::now('Asia/Jakarta');
        $rawBulan = $request->query('bulan', $now->month);
        $bulan = (is_string($rawBulan) && strtolower(trim($rawBulan)) === 'semua')
            ? 'semua'
            : (int) $rawBulan;

        $tahun = (int) $request->query('tahun', $now->year);

        return [$bulan, $tahun];
    }

    private function safeCsvCell(string $value): string
    {
        return preg_match('/^[=+\-@]/', $value) ? "'" . $value : $value;
    }
}
