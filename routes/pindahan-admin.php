<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PPDB\PindahanDashboardController;
use App\Http\Controllers\PPDB\PindahanPengaturanController;
use App\Http\Controllers\PPDB\PindahanPendaftarController;

Route::middleware([
        'auth',
        'approved',
        'penugasan:ppdb',
        'menu.route'
    ])
    ->prefix('ppdb/pindahan')
    ->name('ppdb.pindahan.')
    ->group(function () {
        Route::get('/dashboard', [PindahanDashboardController::class, 'index'])->name('dashboard');

        Route::get('/pengaturan', [PindahanPengaturanController::class, 'index'])->name('pengaturan.index');
        Route::post('/pengaturan', [PindahanPengaturanController::class, 'store'])->name('pengaturan.store');

        Route::get('/pendaftar', [PindahanPendaftarController::class, 'index'])->name('pendaftar.index');
        Route::get('/pendaftar/{pendaftar}', [PindahanPendaftarController::class, 'show'])->name('pendaftar.show');
        Route::get('/pendaftar/{pendaftar}/dokumen/{field}', [PindahanPendaftarController::class, 'document'])
            ->whereIn('field', ['surat_pindah', 'surat_keluar_dapodik', 'printout_nisn', 'raport', 'akta_lahir', 'kartu_keluarga'])
            ->name('pendaftar.document');

        Route::get('/excel', [PindahanPendaftarController::class, 'excel'])->name('excel');
        Route::get('/pdf', [PindahanPendaftarController::class, 'pdf'])->name('pdf');

        Route::post('/pendaftar/{pendaftar}/terima', [PindahanPendaftarController::class, 'terima'])->name('pendaftar.terima');
        Route::get('/pendaftar/{pendaftar}/verifikasi', [PindahanPendaftarController::class, 'formVerifikasi'])->name('pendaftar.form-verifikasi');
        Route::post('/pendaftar/{pendaftar}/tolak', [PindahanPendaftarController::class, 'tolak'])->name('pendaftar.tolak');

        Route::get('/diterima/export', [PindahanPendaftarController::class, 'exportDiterima'])->name('diterima.export');
        Route::get('/diterima', [PindahanPendaftarController::class, 'diterima'])->name('diterima.index');
        Route::post('/diterima/{pendaftar}/resend-email', [PindahanPendaftarController::class, 'resendEmailDiterima'])->name('diterima.resend-email');

        Route::get('/ditolak', [PindahanPendaftarController::class, 'ditolak'])->name('ditolak.index');
        Route::get('/verifikasi', [PindahanPendaftarController::class, 'verifikasi'])->name('verifikasi.index');
        Route::get('/daftar-ulang/pendaftar', [PindahanPendaftarController::class, 'daftarUlang'])->name('daftar-ulang.index');
        Route::post('/daftar-ulang/{pendaftar}/konfirmasi', [PindahanPendaftarController::class, 'konfirmasiDaftarUlang'])->name('daftar-ulang.konfirmasi');

        Route::get('/penempatan-kelas', [PindahanPendaftarController::class, 'penempatanKelas'])->name('penempatan-kelas.index');
        Route::post('/penempatan-kelas/{pendaftar}', [PindahanPendaftarController::class, 'simpanPenempatanKelas'])->name('penempatan-kelas.simpan');
    });
