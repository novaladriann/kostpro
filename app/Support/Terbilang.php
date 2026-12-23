<?php

namespace App\Support;

class Terbilang
{
    private const SATUAN = [
        '',
        'Satu',
        'Dua',
        'Tiga',
        'Empat',
        'Lima',
        'Enam',
        'Tujuh',
        'Delapan',
        'Sembilan',
        'Sepuluh',
        'Sebelas',
    ];

    public static function rupiah(int|float|string|null $nominal): string
    {
        $angka = (int) round((float) ($nominal ?? 0));

        if ($angka === 0) {
            return 'Nol Rupiah';
        }

        $prefix = $angka < 0 ? 'Minus ' : '';
        $teks = trim(preg_replace('/\s+/', ' ', self::konversi(abs($angka))) ?? '');

        return $prefix . $teks . ' Rupiah';
    }

    public static function ekstrakKota(?string $alamat): ?string
    {
        $bersih = trim((string) ($alamat ?? ''));
        if ($bersih === '') {
            return null;
        }

        $bagian = array_values(array_filter(
            array_map('trim', explode(',', $bersih)),
            fn (string $part) => $part !== ''
        ));

        if (empty($bagian)) {
            return null;
        }

        // Ambil segmen terakhir yang bukan kode pos / provinsi singkat
        $kandidat = end($bagian);
        $kandidat = trim((string) preg_replace('/\b\d{5}\b/', '', (string) $kandidat));
        $kandidat = trim((string) preg_replace('/^(Kota|Kab\.?|Kabupaten)\s+/i', '', $kandidat));

        // Hindari mengambil alamat jalan ("Jl. ...") sebagai nama kota
        if ($kandidat === '' || preg_match('/^(Jl\.?|Jalan|Gg\.?|Gang|RT|RW|No\.?)\b/i', $kandidat)) {
            return null;
        }

        return $kandidat;
    }

    private static function konversi(int $angka): string
    {
        if ($angka < 12) {
            return self::SATUAN[$angka];
        }

        if ($angka < 20) {
            return self::konversi($angka - 10) . ' Belas';
        }

        if ($angka < 100) {
            return self::konversi(intdiv($angka, 10)) . ' Puluh ' . self::konversi($angka % 10);
        }

        if ($angka < 200) {
            return 'Seratus ' . self::konversi($angka - 100);
        }

        if ($angka < 1000) {
            return self::konversi(intdiv($angka, 100)) . ' Ratus ' . self::konversi($angka % 100);
        }

        if ($angka < 2000) {
            return 'Seribu ' . self::konversi($angka - 1000);
        }

        if ($angka < 1000000) {
            return self::konversi(intdiv($angka, 1000)) . ' Ribu ' . self::konversi($angka % 1000);
        }

        if ($angka < 1000000000) {
            return self::konversi(intdiv($angka, 1000000)) . ' Juta ' . self::konversi($angka % 1000000);
        }

        if ($angka < 1000000000000) {
            return self::konversi(intdiv($angka, 1000000000)) . ' Miliar ' . self::konversi($angka % 1000000000);
        }

        return self::konversi(intdiv($angka, 1000000000000)) . ' Triliun ' . self::konversi($angka % 1000000000000);
    }
}
