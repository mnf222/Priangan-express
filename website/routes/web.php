<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\GantiPasswordController;
use App\Http\Middleware\PaksaGantiPassword;
use App\Http\Middleware\PeranMiddleware;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PaketController;
use App\Http\Controllers\TrackingController;
use App\Http\Controllers\SetoranCodController;
use App\Http\Controllers\KurirController;
use App\Http\Controllers\PelangganController;


// ---------- Publik (tanpa login) ----------
Route::get('/cek-resi', [TrackingController::class, 'index'])
    ->middleware('throttle:30,1')
    ->name('cek-resi');

// Login
Route::get('/', fn () => view('auth.login'))->name('login');
Route::post('/login-proses', [AuthController::class, 'login']);

// ---------- Wajib login ----------
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/ganti-password', [GantiPasswordController::class, 'form'])->name('password.ganti');
    Route::post('/ganti-password', [GantiPasswordController::class, 'update']);

    Route::middleware(PaksaGantiPassword::class)->group(function () {

        // Admin dan Manajer: hanya MELIHAT data kurir, pelanggan, tarif
        Route::middleware(PeranMiddleware::class . ':admin,manajer')->group(function () {
            Route::get('/kurir', [KurirController::class, 'index']);
Route::get('/pelanggan', [PelangganController::class, 'index']);
        });




        // Khusus Admin Loket
        Route::middleware(PeranMiddleware::class . ':admin')->group(function () {
            Route::get('/dashboard/loket', [PaketController::class, 'index']);

Route::get('/paket', [PaketController::class, 'index']);
Route::get('/paket/tambah', [PaketController::class, 'create']);
Route::get('/paket/zona', [PaketController::class, 'zonaPreview'])->middleware('throttle:60,1');
Route::post('/paket/store', [PaketController::class, 'store']);
Route::get('/paket/{paket}', [PaketController::class, 'show'])->whereNumber('paket');
Route::post('/paket/{paket}/transit', [PaketController::class, 'transit'])->whereNumber('paket');
Route::post('/paket/{paket}/tugaskan', [PaketController::class, 'tugaskan'])->whereNumber('paket');
Route::post('/paket/{paket}/retur', [PaketController::class, 'retur'])->whereNumber('paket');
Route::get('/setoran-cod', [SetoranCodController::class, 'index']);
Route::post('/setoran-cod/{paket}', [SetoranCodController::class, 'store'])->whereNumber('paket');
Route::get('/kurir/tambah', [KurirController::class, 'create']);
Route::post('/kurir', [KurirController::class, 'store']);
Route::get('/kurir/{id}/edit', [KurirController::class, 'edit'])->whereNumber('id');
Route::post('/kurir/{id}', [KurirController::class, 'update'])->whereNumber('id');
Route::post('/kurir/{id}/nonaktifkan', [KurirController::class, 'nonaktifkan'])->whereNumber('id');
Route::post('/kurir/{id}/aktifkan', [KurirController::class, 'aktifkan'])->whereNumber('id');
Route::post('/kurir/{id}/reset-password', [KurirController::class, 'resetPassword'])->whereNumber('id');
Route::get('/pelanggan/tambah', [PelangganController::class, 'create']);
Route::post('/pelanggan', [PelangganController::class, 'store']);
Route::get('/pelanggan/{pelanggan}/edit', [PelangganController::class, 'edit'])->whereNumber('pelanggan');
Route::post('/pelanggan/{pelanggan}', [PelangganController::class, 'update'])->whereNumber('pelanggan');
        });
        

        // Khusus Manajer
        Route::middleware(PeranMiddleware::class . ':manajer')->group(function () {
            // [MANAJER]
        });
    });
});