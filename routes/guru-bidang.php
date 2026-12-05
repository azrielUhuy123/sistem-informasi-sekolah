<?php

use App\Http\Controllers\Elearning\ElearningKomentarController;
use App\Http\Controllers\Elearning\ElearningKomentarReplyController;
use App\Http\Controllers\Guru\AbsensiController;
use App\Http\Controllers\Guru\DashboardGuruBidangController;
use App\Http\Controllers\Guru\DokumenGuruController;
use App\Http\Controllers\Guru\ElearningController;
use App\Http\Controllers\Guru\JadwalSayaController;
use App\Http\Controllers\Guru\WaliKelasController;
use App\Http\Controllers\Guru\NilaiController;
use App\Http\Controllers\Guru\NomorSuratGuruController;
use App\Http\Controllers\Guru\PerkembanganSiswaController;
use App\Http\Controllers\Guru\PengajuanJadwalController;
use App\Http\Controllers\Guru\PengajuanSuratController;
use App\Http\Controllers\Guru\StatusValidasiController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'approved', 'penugasan:guru', 'menu.route'])
    ->prefix('guru-bidang')
    ->name('guru-bidang.')
    ->group(function () {
        Route::get('/dashboard', [DashboardGuruBidangController::class, 'index'])->name('dashboard');

        Route::get('/jadwal-saya', [JadwalSayaController::class, 'index'])->name('jadwal-saya.index');
        Route::post('/jadwal-saya/pilih-slot', [JadwalSayaController::class, 'pilihSlot'])->name('jadwal-saya.pilih-slot');
        Route::delete('/jadwal-saya/{id}/hapus', [JadwalSayaController::class, 'hapusSlot'])->name('jadwal-saya.hapus-slot');
        Route::post('/jadwal-saya/submit', [JadwalSayaController::class, 'submitJadwal'])->name('jadwal-saya.submit');
        Route::resource('pengajuan-jadwal', PengajuanJadwalController::class)->only(['index', 'create', 'store']);

        Route::get('/status-validasi', [StatusValidasiController::class, 'index'])->name('status-validasi.index');
        Route::get('/kelas-saya', [WaliKelasController::class, 'kelasDiampu'])->name('kelas-saya.index');

        Route::get('/absensi', [AbsensiController::class, 'index'])->name('absensi.index');
        Route::post('/absensi', [AbsensiController::class, 'store'])->name('absensi.store');
        Route::get('/absensi/{absensi}/edit', [AbsensiController::class, 'edit'])->name('absensi.edit');
        Route::put('/absensi/{absensi}', [AbsensiController::class, 'update'])->name('absensi.update');
        Route::get('/rekap-absensi', [AbsensiController::class, 'rekap'])->name('absensi.rekap');
        Route::get('/rekap-absensi/export', [AbsensiController::class, 'exportPdf'])->name('absensi.export');
        Route::get('/rekap-bulanan', [AbsensiController::class, 'rekapBulanan'])->name('absensi.rekap-bulanan');
        Route::patch('/rekap-bulanan/absensi', [AbsensiController::class, 'updateMonthlyAttendance'])->name('absensi.rekap-bulanan.update');
        Route::get('/rekap-bulanan/export/pdf', [AbsensiController::class, 'exportMonthlyPdf'])->name('absensi.rekap-bulanan.export.pdf');
        Route::get('/rekap-bulanan/export/excel', [AbsensiController::class, 'exportMonthlyExcel'])->name('absensi.rekap-bulanan.export.excel');
        Route::get('/rekap-semester/export/pdf', [AbsensiController::class, 'exportSemesterPdf'])->name('absensi.rekap-semester.export.pdf');
        Route::get('/rekap-semester/export/excel', [AbsensiController::class, 'exportSemesterExcel'])->name('absensi.rekap-semester.export.excel');
        Route::get('/rekap-semester', [AbsensiController::class, 'rekapSemester'])->name('absensi.rekap-semester');

        Route::get('/nilai', [NilaiController::class, 'index'])->name('nilai.index');
        Route::post('/nilai', [NilaiController::class, 'store'])->name('nilai.store');
        Route::get('/perkembangan-siswa', [PerkembanganSiswaController::class, 'index'])->name('perkembangan.index');
        Route::post('/perkembangan-siswa', [PerkembanganSiswaController::class, 'store'])->name('perkembangan.store');

        Route::resource('e-learning', ElearningController::class);
        Route::post('/e-learning/upload-image', [ElearningController::class, 'uploadImage'])->name('e-learning.upload-image');
        Route::post('/e-learning/{elearning}/komentar', [ElearningKomentarController::class, 'store'])->name('e-learning.komentar.store');
        Route::post('/e-learning-komentar/{komentar}/reply', [ElearningKomentarReplyController::class, 'store'])->name('e-learning.reply.store');

        Route::get('/dokumen/surat', [DokumenGuruController::class, 'index'])->name('dokumen.surat');
        Route::resource('pengajuan-surat', PengajuanSuratController::class);
        Route::get('/nomor-surat', [NomorSuratGuruController::class, 'index'])->name('nomor-surat.index');
        Route::post('/nomor-surat/generate', [NomorSuratGuruController::class, 'generate'])->name('nomor-surat.generate');
    });
