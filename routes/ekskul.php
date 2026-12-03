<?php

use App\Http\Controllers\Guru\Ekskul\AbsensiEkskulController;
use App\Http\Controllers\Guru\Ekskul\CatatanPembinaanController;
use App\Http\Controllers\Guru\Ekskul\JadwalEkskulController;
use App\Http\Controllers\Guru\Ekskul\JurnalEkskulController;
use App\Http\Controllers\Guru\Ekskul\StatusValidasiEkskulController;
use App\Http\Controllers\Guru\EkskulAnggotaController;
use App\Http\Controllers\Guru\EkskulController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'approved', 'penugasan:ekskul', 'menu.route'])
    ->prefix('ekskul')
    ->name('ekskul.')
    ->group(function () {
        Route::get('/dashboard', [EkskulController::class, 'dashboard'])->name('dashboard');
        Route::get('/', [EkskulController::class, 'dashboard'])->name('index');

        Route::get('/anggota', [EkskulAnggotaController::class, 'index'])->name('anggota.index');
        Route::post('/anggota/store', [EkskulAnggotaController::class, 'store'])->name('anggota.store');
        Route::delete('/anggota/{id}', [EkskulAnggotaController::class, 'destroy'])->name('anggota.destroy');
        Route::get('/daftar-anggota', [EkskulAnggotaController::class, 'daftar'])->name('daftar-anggota');
        Route::delete('/daftar-anggota/{id}', [EkskulAnggotaController::class, 'destroy'])->name('daftar-anggota.destroy');

        Route::get('/absensi', [AbsensiEkskulController::class, 'index'])->name('absensi.index');
        Route::post('/absensi', [AbsensiEkskulController::class, 'store'])->name('absensi.store');
        Route::get('/rekap-absensi', [AbsensiEkskulController::class, 'rekap'])->name('absensi.rekap');

        Route::get('/jurnal', [JurnalEkskulController::class, 'index'])->name('jurnal.index');
        Route::post('/jurnal', [JurnalEkskulController::class, 'store'])->name('jurnal.store');
        Route::delete('/jurnal/{id}', [JurnalEkskulController::class, 'destroy'])->name('jurnal.destroy');

        Route::get('/catatan-pembinaan', [CatatanPembinaanController::class, 'index'])->name('pembinaan.index');
        Route::post('/catatan-pembinaan/store', [CatatanPembinaanController::class, 'store'])->name('pembinaan.store');

        Route::get('/jadwal', [JadwalEkskulController::class, 'index'])->name('jadwal.index');
        Route::post('/jadwal/store', [JadwalEkskulController::class, 'store'])->name('jadwal.store');
        Route::get('/jadwal/{jadwal}/edit', [JadwalEkskulController::class, 'edit'])->name('jadwal.edit');
        Route::put('/jadwal/{jadwal}', [JadwalEkskulController::class, 'update'])->name('jadwal.update');
        Route::delete('/jadwal/{jadwal}', [JadwalEkskulController::class, 'destroy'])->name('jadwal.destroy');
        Route::get('/status-validasi', [StatusValidasiEkskulController::class, 'index'])->name('validasi.index');
    });
