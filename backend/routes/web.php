<?php

use App\Http\Controllers\AbsenNipController;
use App\Http\Controllers\AdminPegawaiController;
use App\Http\Controllers\JamKerjaController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\UnitKerjaController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'login')->middleware('guest')->name('login');
Route::post('/login', [PortalController::class, 'login'])->middleware(['guest', 'throttle:10,1'])->name('login.submit');
Route::middleware('auth')->controller(PortalController::class)->group(function (): void {
    Route::get('/dashboard', 'dashboard')->name('dashboard');
    Route::get('/profil', 'profil')->name('profil');
    Route::get('/riwayat', 'riwayat')->name('riwayat');
    Route::post('/logout', 'logout')->name('logout');
});

Route::middleware(['auth', 'can:admin'])->prefix('admin')->group(function (): void {
    Route::post('absen', [AbsenNipController::class, 'buka'])->name('absen.buka');
    Route::get('dashboard', [AdminPegawaiController::class, 'dashboard'])->name('admin.dashboard');
    Route::get('riwayat', [AdminPegawaiController::class, 'riwayat'])->name('admin.riwayat');
    Route::get('unit-kerja', [UnitKerjaController::class, 'index'])->name('admin.unit.index');
    Route::post('unit-kerja', [UnitKerjaController::class, 'store'])->name('admin.unit.store');
    Route::get('jam-kerja', [JamKerjaController::class, 'edit'])->name('admin.jam');
    Route::put('jam-kerja', [JamKerjaController::class, 'update'])->name('admin.jam.update');
    Route::get('rekap', [AdminPegawaiController::class, 'rekap'])->name('admin.rekap');
    Route::get('unit-kerja/{unit}/edit', [UnitKerjaController::class, 'edit'])->whereNumber('unit')->name('admin.unit.edit');
    Route::put('unit-kerja/{unit}', [UnitKerjaController::class, 'update'])->whereNumber('unit')->name('admin.unit.update');
    Route::delete('unit-kerja/{unit}', [UnitKerjaController::class, 'destroy'])->whereNumber('unit')->name('admin.unit.destroy');
    Route::resource('pegawai', AdminPegawaiController::class)->parameters(['pegawai' => 'pegawai'])->where(['pegawai' => '[0-9]+']);
});

Route::controller(AbsenNipController::class)->prefix('absen')->group(function (): void {
    Route::get('/', 'index')->name('absen.index');
    Route::post('cari', 'cari')->middleware('throttle:60,1')->name('absen.cari');
    Route::post('/', 'simpan')->middleware('throttle:30,1')->name('absen.simpan');
    Route::post('tutup', 'tutup')->name('absen.tutup');
});
