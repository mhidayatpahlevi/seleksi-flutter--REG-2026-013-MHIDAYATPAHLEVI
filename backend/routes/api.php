<?php

use App\Http\Controllers\PresensiController;
use App\Http\Middleware\TokenPegawai;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->controller(PresensiController::class)->group(function (): void {
    Route::post('login', 'login')->middleware('throttle:10,1');
    Route::middleware(TokenPegawai::class)->group(function (): void {
        Route::post('logout', 'logout');
        Route::get('me', 'profil');
        Route::get('presensi', 'riwayat');
        Route::get('presensi/hari-ini', 'hariIni');
        Route::post('presensi/masuk', 'masuk');
        Route::post('presensi/pulang', 'pulang');
    });
});
