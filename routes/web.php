<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AkunPasswordController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\LaporanKeuanganController;
use App\Http\Controllers\PembayaranController;
use App\Http\Controllers\PenghunianController;
use App\Http\Controllers\PengaturanSewaController;
use App\Http\Controllers\PortalPenghuniController;

/*
|--------------------------------------------------------------------------
| Halaman Awal
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return redirect()->route('login');
});


/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
*/

// Login Pemilik
Route::get('/login', [AuthController::class, 'showLogin'])
    ->name('login');

Route::post('/login', [AuthController::class, 'login'])
    ->name('login.process');

// Login Penghuni
Route::get('/login/penghuni', [AuthController::class, 'showLoginPenghuni'])
    ->name('login.penghuni');

Route::post('/login/penghuni', [AuthController::class, 'loginPenghuni'])
    ->name('login.penghuni.process');


/*
|--------------------------------------------------------------------------
| Area Pemilik
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'pemilik'])->group(function () {

    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');

    Route::get('/denah', function () {
        return view('denah');
    })->name('denah');

    // Halaman Pembayaran & Tagihan (resources/views/pembayaran.blade.php)
    // Dibuka juga dari popup "Catat DP sekarang" di halaman penghuni: /pembayaran?kamar=..&penghunian=..&jenis=DP
    Route::get('/pembayaran', function () {
        return view('pembayaran');
    })->name('pembayaran');

    Route::get('/laporan', [LaporanKeuanganController::class, 'index'])
        ->name('laporan.index');

    Route::get('/laporan/export/csv', [LaporanKeuanganController::class, 'exportCsv'])
        ->name('laporan.export.csv');

    Route::get('/laporan/export/pdf', [LaporanKeuanganController::class, 'exportPdf'])
        ->name('laporan.export.pdf');

    Route::get('/pengaturan-sewa', [PengaturanSewaController::class, 'index'])
        ->name('pengaturan-sewa.index');

    Route::put('/pengaturan-sewa', [PengaturanSewaController::class, 'update'])
        ->name('pengaturan-sewa.update');

    Route::put('/pengaturan-sewa/profil-kost', [PengaturanSewaController::class, 'updateProfilKost'])
        ->name('pengaturan-sewa.profil-kost.update');

    // Perhitungan DP dan tenggat pelunasan.
    Route::post('/penghunian/{id}/hitung', [
        PenghunianController::class,
        'hitung',
    ])->name('penghunian.hitung');

    Route::put('/penghunian/{id}/tenggat', [
        PenghunianController::class,
        'ubahTenggat',
    ])->name('penghunian.ubah-tenggat');

    Route::put('/penghunian/{id}/tenggat-berikutnya', [
        PenghunianController::class,
        'tenggatBerikutnya',
    ])->name('penghunian.tenggat-berikutnya');

    Route::get('/penghuni', function () {
        return view('penghuni');
    })->name('penghuni');

    // Halaman Komplain & Kerusakan (masih dalam pengembangan)
    Route::get('/komplain', function () {
        return view('komplain');
    })->name('komplain');
});



/*
|--------------------------------------------------------------------------
| Area Penghuni
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'penghuni'])->group(function () {

    Route::get('/penghuni/dashboard', [PortalPenghuniController::class, 'dashboard'])
        ->name('penghuni.dashboard');

    Route::post('/penghuni/komplain', [PortalPenghuniController::class, 'storeKomplain'])
        ->name('penghuni.komplain.store');
});


/*
|--------------------------------------------------------------------------
| Struk Pembayaran PDF (Pemilik & Penghuni Terverifikasi)
|--------------------------------------------------------------------------
*/

Route::get('/pembayaran/{id}/struk', [PembayaranController::class, 'struk'])
    ->middleware('auth')
    ->whereNumber('id')
    ->name('pembayaran.struk');


/*
|--------------------------------------------------------------------------
| Keamanan Akun (Pemilik & Penghuni)
|--------------------------------------------------------------------------
*/

Route::put('/akun/password', [AkunPasswordController::class, 'update'])
    ->middleware('auth')
    ->name('akun.password.update');


/*
|--------------------------------------------------------------------------
| Logout
|--------------------------------------------------------------------------
*/

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');
