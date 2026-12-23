<?php

namespace Database\Seeders;

use App\Models\PengaturanSewa;
use App\Models\Penghuni;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Akun pemilik (idempoten)
        User::updateOrCreate(
            ['email' => 'pemilik@gmail.com'],
            [
                'name' => 'Pemilik Kost',
                'password' => Hash::make('password123'),
                'role' => 'pemilik',
            ]
        );

        // Akun penghuni uji awal (idempoten)
        $penghuniUji = User::updateOrCreate(
            ['email' => 'penghuni@gmail.com'],
            [
                'name' => 'Penghuni Uji',
                'password' => Hash::make('password123'),
                'role' => 'penghuni',
            ]
        );

        Penghuni::firstOrCreate(
            ['user_id' => $penghuniUji->id],
            [
                'nama_penghuni' => 'Penghuni Uji',
                'no_telepon' => '081234567890',
                'email' => 'penghuni@gmail.com',
                'alamat' => 'Cirebon',
            ]
        );

        PengaturanSewa::firstOrCreate(
            [],
            ['dp_minimum_tahunan' => 300000]
        );

        $this->call([
            PemilikSeeder::class,
            KostSeeder::class,
            KamarSeeder::class,
            PenghuniSeeder::class,
            PenghunianSeeder::class,
            AkunPenghuniSeeder::class,
        ]);
    }
}
