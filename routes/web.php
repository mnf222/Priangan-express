<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\GantiPasswordController;
use App\Http\Controllers\PaketController;
use App\Http\Middleware\PaksaGantiPassword;
use App\Http\Middleware\PeranMiddleware;
use Illuminate\Support\Facades\Route;

// Login
Route::get('/', fn () => view('auth.login'))->name('login');
Route::post('/login-proses', [AuthController::class, 'login']);

// Wajib login
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/ganti-password', [GantiPasswordController::class, 'form'])->name('password.ganti');
    Route::post('/ganti-password', [GantiPasswordController::class, 'update']);

    Route::middleware(PaksaGantiPassword::class)->group(function () {

        // Admin Loket
        Route::middleware(PeranMiddleware::class . ':admin')->group(function () {
            Route::get('/dashboard/loket', [PaketController::class, 'index']);
            Route::get('/paket', [PaketController::class, 'index']);
            Route::get('/paket/tambah', [PaketController::class, 'create']);
            Route::post('/paket/store', [PaketController::class, 'store']);
        });

        // Manajer (Tarif & Laporan menyusul di Fase 3)
        Route::middleware(PeranMiddleware::class . ':manajer')->group(function () {
            Route::get('/dashboard/manajer', fn () => view('manajer.dashboard'));
        });
    });
});
