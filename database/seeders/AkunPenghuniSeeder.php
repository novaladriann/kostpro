<?php

namespace Database\Seeders;

use App\Models\Komplain;
use App\Models\Pembayaran;
use App\Models\Penghuni;
use App\Models\Penghunian;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AkunPenghuniSeeder extends Seeder
{
    /**
     * Menautkan penghuni aktif ke akun User ber-role 'penghuni' secara idempoten.
     */
    public function run(): void
    {
        $daftarAkun = [
            [
                'id_penghuni' => 2,
                'name' => 'Teh Erin',
                'email' => 'penghuni@kostpro.test',
                'password' => 'penghuni123',
                'seed_demo_activity' => true,
            ],
            [
                'id_penghuni' => 3,
                'name' => 'Teh Azizah',
                'email' => 'azizah@kostpro.test',
                'password' => 'penghuni123',
                'seed_demo_activity' => false,
            ],
        ];

        foreach ($daftarAkun as $akun) {
            $penghuni = Penghuni::find($akun['id_penghuni']);

            if (!$penghuni) {
                continue;
            }

            $user = User::updateOrCreate(
                ['email' => $akun['email']],
                [
                    'name' => $akun['name'],
                    'password' => Hash::make($akun['password']),
                    'role' => 'penghuni',
                ]
            );

            $penghuni->update([
                'user_id' => $user->id,
                'email' => $akun['email'],
            ]);

            $penghunianAktif = Penghunian::where('id_penghuni', $penghuni->id_penghuni)
                ->where('status', 'aktif')
                ->first();

            if (!$penghunianAktif) {
                continue;
            }

            // Pastikan penghuni demo memiliki skema sewa siap tampil di Portal Penghuni.
            if (empty($penghunianAktif->skema_sewa)) {
                $hargaKamar = (float) ($penghunianAktif->kamar?->harga ?? 1600000);
                $penghunianAktif->update([
                    'penyewa_utama' => true,
                    'skema_sewa' => 'bulanan',
                    'total_sewa' => $hargaKamar,
                    'dp_minimum' => round($hargaKamar * 0.5, 2),
                    'tenggat_pelunasan' => now()->addDays(12)->toDateString(),
                    'status_pembayaran' => 'belum_lunas',
                ]);
            }

            if ($akun['seed_demo_activity']) {
                Pembayaran::firstOrCreate(
                    [
                        'id_penghunian' => $penghunianAktif->id_penghunian,
                        'jenis_pembayaran' => 'dp',
                        'metode_pembayaran' => 'transfer',
                    ],
                    [
                        'tanggal_bayar' => now()->subDays(5)->toDateString(),
                        'periode_tagihan' => now()->startOfMonth()->toDateString(),
                        'jumlah' => (float) ($penghunianAktif->dp_minimum ?: 800000),
                        'status' => 'terverifikasi',
                    ]
                );

                Komplain::firstOrCreate(
                    [
                        'id_kamar' => $penghunianAktif->id_kamar,
                        'id_penghuni' => $penghuni->id_penghuni,
                        'judul' => 'AC kurang dingin',
                    ],
                    [
                        'kategori' => 'fasilitas',
                        'deskripsi' => 'Suhu AC terasa kurang dingin sejak kemarin sore, mohon jadwal cuci AC.',
                        'prioritas' => 'sedang',
                        'status' => 'diproses',
                        'catatan_penanganan' => 'Teknisi AC dijadwalkan datang besok pukul 10.00 WIB.',
                        'tanggal_lapor' => now()->subDay(),
                        'tanggal_selesai' => null,
                    ]
                );
            }
        }
    }
}
