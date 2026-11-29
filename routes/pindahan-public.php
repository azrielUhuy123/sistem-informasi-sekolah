<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PPDB\PindahanPublicController;

Route::prefix('ppdb/pindahan')
    ->name('ppdb.pindahan.')
    ->group(function () {
        Route::get('/', [PindahanPublicController::class, 'informasi'])->name('informasi');
        Route::get('/alur', [PindahanPublicController::class, 'alur'])->name('alur');
        Route::get('/daftar', [PindahanPublicController::class, 'create'])->name('create');
        Route::post('/daftar', [PindahanPublicController::class, 'store'])->name('store');
        Route::get('/bukti/{no}', [PindahanPublicController::class, 'bukti'])
            ->where('no', '.*')
            ->middleware('signed')
            ->name('bukti');
        Route::get('/status', [PindahanPublicController::class, 'statusForm'])->name('status');
        Route::post('/status', [PindahanPublicController::class, 'cekStatus'])
            ->middleware('throttle:5,1')
            ->name('status.cek');
        Route::get('/status/{pendaftar}', [PindahanPublicController::class, 'statusByLink'])
            ->middleware('signed')
            ->name('status.link');
        Route::get('/daftar-ulang', [PindahanPublicController::class, 'formDaftarUlang'])->name('daftar-ulang');
        Route::post('/daftar-ulang', [PindahanPublicController::class, 'simpanDaftarUlang'])->name('daftar-ulang.simpan');
        Route::get('/daftar-ulang/token/{token}', [PindahanPublicController::class, 'daftarUlangTokenForm'])->name('daftar-ulang.token');
        Route::post('/daftar-ulang/token/{token}', [PindahanPublicController::class, 'konfirmasiDaftarUlangToken'])
            ->middleware('throttle:10,1')
            ->name('daftar-ulang.token.simpan');
    });
