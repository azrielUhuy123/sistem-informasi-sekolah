<?php

use App\Http\Controllers\Guru\AbsensiController;
use App\Http\Controllers\Guru\DashboardWaliKelasController;
use App\Http\Controllers\Guru\KenaikanKelasGuruController;
use App\Http\Controllers\Guru\NilaiController;
use App\Http\Controllers\Guru\PerkembanganSiswaController;
use App\Http\Controllers\Guru\RaportController;
use App\Http\Controllers\Guru\WaliKelasController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'approved', 'penugasan:wali', 'menu.route'])
    ->prefix('walikelas')
    ->name('walikelas.')
    ->group(function () {
        Route::get('/dashboard', [DashboardWaliKelasController::class, 'index'])->name('dashboard');
        Route::get('/kelas-saya', [WaliKelasController::class, 'kelasSaya'])->name('kelas-saya');
        Route::get('/siswa/{siswa}', [WaliKelasController::class, 'show'])->name('kelas-saya.show');

        Route::get('/raport/{siswa}', [RaportController::class, 'show'])->name('raport.show');
        Route::get('/raport/{siswa}/pdf', [RaportController::class, 'pdf'])->name('raport.pdf');

        Route::get('/absensi', [AbsensiController::class, 'index'])->name('absensi.index');
        Route::post('/absensi', [AbsensiController::class, 'store'])->name('absensi.store');
        Route::get('/absensi/{absensi}/edit', [AbsensiController::class, 'edit'])->name('absensi.edit');
        Route::put('/absensi/{absensi}', [AbsensiController::class, 'update'])->name('absensi.update');
        Route::get('/rekap-absensi', [AbsensiController::class, 'rekap'])->name('absensi.rekap');
        Route::get('/rekap-absensi/export', [AbsensiController::class, 'exportPdf'])->name('absensi.export');

        Route::get('/nilai', [NilaiController::class, 'index'])->name('nilai.index');
        Route::post('/nilai', [NilaiController::class, 'store'])->name('nilai.store');
        Route::get('/perkembangan-siswa', [PerkembanganSiswaController::class, 'index'])->name('perkembangan.index');
        Route::post('/perkembangan-siswa', [PerkembanganSiswaController::class, 'store'])->name('perkembangan.store');

        Route::get('/kenaikan-kelas', [KenaikanKelasGuruController::class, 'index'])->name('kenaikan.index');
        Route::post('/kenaikan-kelas', [KenaikanKelasGuruController::class, 'store'])->name('kenaikan.store');
        Route::patch('/kenaikan-kelas/submit', [KenaikanKelasGuruController::class, 'submit'])->name('kenaikan.submit');
        Route::patch('/kenaikan-kelas/cancel', [KenaikanKelasGuruController::class, 'cancelSubmission'])->name('kenaikan.cancel');
    });
