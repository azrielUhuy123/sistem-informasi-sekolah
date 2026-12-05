<?php

use App\Http\Controllers\Guru\AbsensiController;
use App\Http\Controllers\Guru\DashboardWaliKelasController;
use App\Http\Controllers\Guru\DokumenGuruController;
use App\Http\Controllers\Guru\ElearningController;
use App\Http\Controllers\Guru\KenaikanKelasGuruController;
use App\Http\Controllers\Guru\JadwalSayaController;
use App\Http\Controllers\Guru\NomorSuratGuruController;
use App\Http\Controllers\Guru\NilaiController;
use App\Http\Controllers\Guru\PengajuanSuratController;
use App\Http\Controllers\Guru\PerkembanganSiswaController;
use App\Http\Controllers\Guru\RaportController;
use App\Http\Controllers\Guru\StatusValidasiController;
use App\Http\Controllers\Guru\WaliKelasController;
use App\Http\Controllers\Elearning\ElearningKomentarController;
use App\Http\Controllers\Elearning\ElearningKomentarReplyController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'approved', 'penugasan:wali', 'menu.route'])
    ->prefix('walikelas')
    ->name('walikelas.')
    ->group(function () {
        Route::get('/dashboard', [DashboardWaliKelasController::class, 'index'])->name('dashboard');
        Route::get('/jadwal-saya', [JadwalSayaController::class, 'index'])->name('jadwal-saya.index');
        Route::post('/jadwal-saya/pilih-slot', [JadwalSayaController::class, 'pilihSlot'])->name('jadwal-saya.pilih-slot');
        Route::delete('/jadwal-saya/{id}/hapus', [JadwalSayaController::class, 'hapusSlot'])->name('jadwal-saya.hapus-slot');
        Route::post('/jadwal-saya/submit', [JadwalSayaController::class, 'submitJadwal'])->name('jadwal-saya.submit');
        Route::get('/status-validasi', [StatusValidasiController::class, 'index'])->name('status-validasi.index');
        Route::resource('e-learning', ElearningController::class);
        Route::post('/e-learning/upload-image', [ElearningController::class, 'uploadImage'])->name('e-learning.upload-image');
        Route::post('/e-learning/{elearning}/komentar', [ElearningKomentarController::class, 'store'])->name('e-learning.komentar.store');
        Route::post('/e-learning-komentar/{komentar}/reply', [ElearningKomentarReplyController::class, 'store'])->name('e-learning.reply.store');
        Route::get('/dokumen/surat', [DokumenGuruController::class, 'index'])->name('dokumen.surat');
        Route::resource('pengajuan-surat', PengajuanSuratController::class);
        Route::get('/nomor-surat', [NomorSuratGuruController::class, 'index'])->name('nomor-surat.index');
        Route::post('/nomor-surat/generate', [NomorSuratGuruController::class, 'generate'])->name('nomor-surat.generate');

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

        Route::get('/kenaikan-kelas', [KenaikanKelasGuruController::class, 'index'])->name('kenaikan.index');
        Route::post('/kenaikan-kelas', [KenaikanKelasGuruController::class, 'store'])->name('kenaikan.store');
        Route::patch('/kenaikan-kelas/submit', [KenaikanKelasGuruController::class, 'submit'])->name('kenaikan.submit');
        Route::patch('/kenaikan-kelas/cancel', [KenaikanKelasGuruController::class, 'cancelSubmission'])->name('kenaikan.cancel');
    });
