<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\PPDB\DashboardController;
use App\Http\Controllers\PPDB\PengaturanController;
use App\Http\Controllers\PPDB\PendaftarController;

Route::middleware([
        'auth',
        'approved',
        'role:guru',
        'menu.route'
    ])
    ->prefix('tu/ppdb')
    ->name('tu.ppdb.')
    ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | DASHBOARD
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/dashboard',
            [DashboardController::class, 'index']
        )->name('dashboard');

        /*
        |--------------------------------------------------------------------------
        | PENGATURAN
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/pengaturan',
            [PengaturanController::class, 'index']
        )->name('pengaturan.index');

        Route::post(
            '/pengaturan',
            [PengaturanController::class, 'store']
        )->name('pengaturan.store');

        /*
        |--------------------------------------------------------------------------
        | PENDAFTAR
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/pendaftar',
            [PendaftarController::class, 'index']
        )->name('pendaftar.index');

        Route::get(
            '/pendaftar/{pendaftar}',
            [PendaftarController::class, 'show']
        )->name('pendaftar.show');

        Route::get(
            '/pendaftar/{pendaftar}/dokumen/{field}',
            [PendaftarController::class, 'document']
        )->whereIn('field', ['kartu_keluarga', 'ktp', 'ijazah', 'akta_lahir', 'kartu_kip', 'foto'])
            ->name('pendaftar.document');

                        Route::get('/excel', [PendaftarController::class,'excel'])
                    ->name('excel');

                Route::get('/pdf', [PendaftarController::class,'pdf'])
                    ->name('pdf');


        /*
        |--------------------------------------------------------------------------
        | VERIFIKASI
        |--------------------------------------------------------------------------
        */

        Route::post(
            '/pendaftar/{pendaftar}/terima',
            [PendaftarController::class, 'terima']
        )->name('pendaftar.terima');

        Route::get(
            '/pendaftar/{pendaftar}/verifikasi',
            [PendaftarController::class, 'formVerifikasi']
        )->name('pendaftar.verifikasi');

        Route::get(
            '/pendaftar/{pendaftar}/verifikasi',
            [PendaftarController::class, 'formVerifikasi']
        )->name('pendaftar.form-verifikasi');

        Route::post(
            '/pendaftar/{pendaftar}/tolak',
            [PendaftarController::class, 'tolak']
        )->name('pendaftar.tolak');
        /*
        |--------------------------------------------------------------------------
        | FILTER STATUS
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/diterima/export',
            [PendaftarController::class, 'exportDiterima']
        )->name('diterima.export');

        Route::get(
            '/diterima',
            [PendaftarController::class, 'diterima']
        )->name('diterima.index');

        Route::post(
            '/diterima/{pendaftar}/resend-email',
            [PendaftarController::class, 'resendEmailDiterima']
        )->name('diterima.resend-email');

        Route::get(
            '/ditolak',
            [PendaftarController::class, 'ditolak']
        )->name('ditolak.index');

        Route::get(
            '/verifikasi',
            [PendaftarController::class, 'verifikasi']
        )->name('verifikasi.index');

        Route::get(
            '/daftar-ulang',
            [PendaftarController::class, 'daftarUlang']
        )->name('daftar-ulang.index');

        Route::get(
            '/penempatan-kelas',
            [PendaftarController::class, 'penempatanKelas']
        )->name('penempatan-kelas.index');

        Route::post(
            '/penempatan-kelas/{pendaftar}',
            [PendaftarController::class, 'simpanPenempatanKelas']
        )->name('penempatan-kelas.simpan');

        Route::post(
            '/daftar-ulang/{pendaftar}/konfirmasi',
            [PendaftarController::class, 'konfirmasiDaftarUlang']
        )->name('daftar-ulang.konfirmasi');

        Route::get(
            '/generate-nis',
            [PendaftarController::class, 'generateNisIndex']
        )->name('generate-nis.index');

        Route::post(
            '/generate-nis',
            [PendaftarController::class, 'generateNisStore']
        )->name('generate-nis.store');
    });