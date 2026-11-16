<?php

use App\Http\Controllers\Api\KurirApiController;
use App\Http\Middleware\KurirAktif;
use App\Http\Middleware\KurirSudahGantiPassword;
use Illuminate\Support\Facades\Route;

// Semua route di file ini otomatis berawalan /api
Route::prefix('kurir')->group(function () {

    // Tanpa token
    Route::post('login', [KurirApiController::class, 'login'])->middleware('throttle:10,1');

    // Wajib token Sanctum + akun kurir aktif
    Route::middleware(['auth:sanctum', KurirAktif::class])->group(function () {
        Route::post('ganti-password', [KurirApiController::class, 'gantiPassword']);
        Route::post('logout', [KurirApiController::class, 'logout']);

        // Hanya setelah password sementara diganti
        Route::middleware(KurirSudahGantiPassword::class)->group(function () {
            Route::get('tugas', [KurirApiController::class, 'tugas']);
            Route::post('paket/{id}/status', [KurirApiController::class, 'updateStatus'])->whereNumber('id');
            Route::get('cod-info', [KurirApiController::class, 'codInfo']);
        });
    });
});
