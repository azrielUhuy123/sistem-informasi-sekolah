<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| OPERATOR CONTROLLERS
|--------------------------------------------------------------------------
*/
use App\Http\Controllers\Tu\DashboardController;
use App\Http\Controllers\Tu\KelasController;
use App\Http\Controllers\Tu\SiswaController;
use App\Http\Controllers\Tu\NisGeneratorController;
use App\Http\Controllers\Tu\SearchController;
use App\Http\Controllers\Tu\GuruController;
use App\Http\Controllers\Tu\JadwalController;
use App\Http\Controllers\Tu\RuanganController;
use App\Http\Controllers\Tu\TahunAjaranController;
use App\Http\Controllers\Tu\WaliKelasController;
use App\Http\Controllers\Tu\ArsipDokumenController;
use App\Http\Controllers\Tu\DataKepegawaianController;
use App\Http\Controllers\Tu\MataPelajaranController;
use App\Http\Controllers\Tu\PenempatanSiswaController;
use App\Http\Controllers\Tu\AngkatanController;
use App\Http\Controllers\Tu\RombelController;
use App\Http\Controllers\Tu\DataKepegawaianExportController;
use App\Http\Controllers\Tu\DokumenController;
use App\Http\Controllers\Tu\PengajuanSuratController;
use App\Http\Controllers\Tu\NomorSuratTuController;
use App\Http\Controllers\Tu\EkskulController;
use App\Http\Controllers\Tu\AkunController;
use App\Http\Controllers\Tu\JadwalFinalController;
use App\Http\Controllers\Tu\PegawaiChangeVerificationController;
use App\Http\Controllers\Tu\EmployeeManagementController;

/*
|--------------------------------------------------------------------------
| OPERATOR ROUTES
|--------------------------------------------------------------------------
*/
Route::middleware([
        'auth',
        'approved',
        'role:guru',
        'operator.mode',
        'menu.route',
    ])
    ->prefix('operator')
    ->name('operator.')
    ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | DASHBOARD
        |--------------------------------------------------------------------------
        */
        Route::get('/dashboard', [DashboardController::class, 'index'])
            ->name('dashboard');
        
        /*
        |--------------------------------------------------------------------------
        | SWITCH MODE
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/switch-mode/{mode}',
            function ($mode) {

                if (
                    in_array(
                        $mode,
                        [
                            'operasional',
                            'ppdb'
                        ]
                    )
                ) {

                    session([
                        'operator_mode' => $mode
                    ]);

                }

                return back();
            }
        )->name('switch-mode');

        /*
        |--------------------------------------------------------------------------
        | KELAS & ROMBEL
        |--------------------------------------------------------------------------
        */
        Route::middleware(['approved', 'tahun.aktif', 'feature:operator.academic'])
            ->prefix('kelas')
            ->name('kelas.')
            ->group(function () {

                // ===== GRUP KELAS =====
                Route::get('/', [KelasController::class, 'index'])->name('index');
                Route::get('/grup/create', [KelasController::class, 'createGrup'])->name('grup.create');
                Route::post('/grup', [KelasController::class, 'storeGrup'])->name('grup.store');

                // ===== ROMBEL =====
                Route::prefix('rombel')->name('rombel.')->group(function () {

                    Route::get('/{kelas_grup}',
                        [KelasController::class, 'rombelIndex']
                    )->name('index');

                    Route::get('/{id}/show',
                        [KelasController::class, 'showRombel']
                    )->name('show');

                    Route::get('/{rombel}/export',
                        [KelasController::class, 'exportRombel']
                    )->name('export');

                    Route::get('/{kelas_grup}/create',
                        [KelasController::class, 'createRombel']
                    )->name('create');

                    Route::post('/{kelas_grup}',
                        [KelasController::class, 'storeRombel']
                    )->name('store');

                    Route::get('/{id}/edit', [KelasController::class, 'editRombel'])
                        ->name('edit');
                    Route::put('/{id}', [KelasController::class, 'updateRombel'])
                        ->name('update');
                    Route::delete('/{id}', [KelasController::class, 'destroy'])
                        ->name('destroy');
                });

                Route::get('/{id}/wali', [KelasController::class, 'wali'])
                    ->name('wali');
            Route::post('/{id}/wali', [KelasController::class, 'storeWali'])
                    ->name('wali.store');
            });

            
        /*
        |--------------------------------------------------------------------------
        | SISWA
        |--------------------------------------------------------------------------
        */
        Route::get('/generate-nis', [NisGeneratorController::class, 'index'])
            ->middleware('feature:operator.nis_generate')
            ->name('generate-nis.index');
        Route::get('/generate-nis/export', [NisGeneratorController::class, 'export'])
            ->middleware('feature:operator.nis_generate')
            ->name('generate-nis.export');
        Route::post('/generate-nis', [NisGeneratorController::class, 'store'])
            ->middleware('feature:operator.nis_generate')
            ->name('generate-nis.store');

        Route::get('/siswa/search/ajax', [SiswaController::class, 'ajaxSearch'])
            ->middleware('feature:operator.academic')
            ->name('siswa.search');
        Route::post('/siswa/bulk', [SiswaController::class, 'bulkAction'])->name('siswa.bulk');
        Route::post('/siswa/import', [SiswaController::class, 'importExcel'])->name('siswa.import');
        Route::post('/siswa/{id}/restore', [SiswaController::class, 'restore'])->name('siswa.restore');
        Route::delete('/siswa/{id}/force-delete', [SiswaController::class, 'forceDelete'])->name('siswa.forceDelete');
        Route::post('/siswa/{siswa}/reset-password', [SiswaController::class, 'resetPassword'])
            ->middleware('feature:operator.academic')
            ->name('siswa.reset-password');
        Route::resource('siswa', SiswaController::class)
            ->middleware('feature:operator.academic');
        /*
        |--------------------------------------------------------------------------
        | AJAX (ANGKATAN → GRUP → ROMBEL)
        |--------------------------------------------------------------------------
        */
        Route::prefix('ajax')->name('ajax.')->group(function () {

            Route::get('/kelas-grup', [SiswaController::class, 'ajaxGrup'])->name('kelas-grup');
            Route::get('/kelas', [SiswaController::class, 'ajaxKelas'])->name('kelas');
            Route::get('/siswa-table', [SiswaController::class, 'ajaxTable'])->name('siswa-table');
        });

        /*
        |--------------------------------------------------------------------------
        | GURU
        |--------------------------------------------------------------------------
        */
        Route::get('/guru/search/ajax', [GuruController::class, 'ajaxSearch'])
            ->middleware('feature:operator.academic')
            ->name('guru.search');
        Route::get('/guru/{id}/detail', [GuruController::class, 'detail'])->name('guru.detail');
        Route::resource('guru', GuruController::class)
            ->except(['create'])
            ->middleware('feature:operator.academic');

        /*
        |--------------------------------------------------------------------------
        | SEARCH GLOBAL
        |--------------------------------------------------------------------------
        */
        Route::get('/search', [SearchController::class, 'index'])->name('search');
        Route::get('/search-ajax', [SearchController::class, 'ajax'])->name('search.ajax');

        /*
        |--------------------------------------------------------------------------
        | JADWAL
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/jadwal-final',
            [JadwalFinalController::class, 'index']
        )->middleware('feature:operator.academic')->name('jadwal-final.index');
        Route::post(
            '/jadwal-final/export',
            [JadwalFinalController::class, 'export']
        )->middleware('feature:operator.academic')->name('jadwal-final.export');
        /*
        |--------------------------------------------------------------------------
        | MATA PELAJARAN
        |--------------------------------------------------------------------------
        */
        Route::get('/mapel/search/ajax', [MataPelajaranController::class, 'ajaxSearch'])->name('mapel.search');
        Route::post('/mapel/bulk', [MataPelajaranController::class, 'bulkAction'])->name('mapel.bulk');
        Route::post('/mapel/{id}/restore', [MataPelajaranController::class, 'restore'])->name('mapel.restore');
        Route::delete('/mapel/{id}/force-delete', [MataPelajaranController::class, 'forceDelete'])->name('mapel.forceDelete');
        Route::get('/mapel/{id}/detail', [MataPelajaranController::class, 'show'])->name('mapel.detail');
        Route::resource('mapel', MataPelajaranController::class)
            ->middleware('feature:operator.academic');

        /*
        |--------------------------------------------------------------------------
        | TAHUN AJARAN
        |--------------------------------------------------------------------------
        */
        Route::get('/tahun/search/ajax', [TahunAjaranController::class, 'ajaxSearch'])->name('tahun.search');
        Route::post('/tahun/bulk', [TahunAjaranController::class, 'bulkAction'])->name('tahun.bulk');
        Route::post('/tahun/{id}/restore', [TahunAjaranController::class, 'restore'])->name('tahun.restore');
        Route::delete('/tahun/{id}/force-delete', [TahunAjaranController::class, 'forceDelete'])->name('tahun.forceDelete');
        Route::resource('tahun', TahunAjaranController::class)
            ->except(['show'])
            ->middleware('feature:operator.academic');

        Route::post('/tahun/tutup',
            [TahunAjaranController::class, 'tutupTahun']
        )->name('tahun.tutup');
        Route::post('/tahun/{id}/aktifkan', 
            [TahunAjaranController::class, 'aktifkan']
        )->name('tahun.aktifkan');
        Route::post('/tahun/lanjut-semester', [TahunAjaranController::class, 'lanjutSemester'])
            ->name('tahun.lanjutSemester');

        

        /*
        |--------------------------------------------------------------------------
        | RUANGAN & WALI KELAS
        |--------------------------------------------------------------------------
        */
        Route::resource('ruangan', RuanganController::class)
            ->except(['show'])
            ->middleware('feature:operator.academic');
        Route::resource('walikelas', WaliKelasController::class)
            ->except(['show', 'edit', 'update'])
            ->middleware('feature:operator.academic');

         /*
        |--------------------------------------------------------------------------
        | SURAT
        |--------------------------------------------------------------------------
        */

        // Dokumen Sekolah
        Route::get('/dokumen-sekolah', [DokumenController::class, 'sekolah'])
            ->middleware('feature:operator.documents')
            ->name('dokumen.sekolah');

        // Dokumen Siswa
        Route::get('/dokumen-siswa', [DokumenController::class, 'siswa'])
            ->middleware('feature:operator.documents')
            ->name('dokumen.siswa');

        // Form Tambah Dokumen
        Route::get('/dokumen/create/{jenis}', [DokumenController::class, 'create'])
            ->name('dokumen.create');

        // Simpan Dokumen
        Route::post('/dokumen/store', [DokumenController::class, 'store'])
            ->name('dokumen.store');

        // Hapus Dokumen
        Route::delete('/dokumen/{id}', [DokumenController::class, 'destroy'])
            ->name('dokumen.destroy');

            // Form Edit
        Route::get('/dokumen/{id}/edit', [DokumenController::class, 'edit'])
            ->name('dokumen.edit');

        // Update Dokumen
        Route::put('/dokumen/{id}', [DokumenController::class, 'update'])
            ->name('dokumen.update');

        /*
        |--------------------------------------------------------------------------
        | DATA KEPEGAWAIAN
        |--------------------------------------------------------------------------
        */
        Route::get('/pegawai', [EmployeeManagementController::class, 'index'])
            ->name('pegawai.employees');

        Route::get('/datakepegawaian', [EmployeeManagementController::class, 'employees'])
            ->middleware('feature:operator.academic')
            ->name('datakepegawaian.index');

        Route::resource('datakepegawaian', DataKepegawaianController::class)
            ->except(['index'])
            ->middleware('feature:operator.academic');
        Route::get(
    '/datakepegawaian/export/excel',
    [DataKepegawaianExportController::class, 'export']
)->name('datakepegawaian.export.excel');

        Route::get('/datakepegawaian/{id}/detail',
            [DataKepegawaianController::class, 'show'])
            ->name('datakepegawaian.detail');

        Route::get('/pegawai/perubahan', [EmployeeManagementController::class, 'changes'])
            ->name('pegawai-changes.index');
        Route::get('/pegawai/perubahan/{pegawaiChangeRequest}', [PegawaiChangeVerificationController::class, 'show'])
            ->name('pegawai-changes.show');
        Route::patch('/pegawai/perubahan/item/{item}/approve', [PegawaiChangeVerificationController::class, 'approve'])
            ->name('pegawai-changes.approve');
        Route::patch('/pegawai/perubahan/item/{item}/reject', [PegawaiChangeVerificationController::class, 'reject'])
            ->name('pegawai-changes.reject');

        Route::patch('/datakepegawaian/{id}/read-message',[DataKepegawaianController::class, 'readMessage'])
            ->name('datakepegawaian.read-message');

        Route::post(
            '/datakepegawaian/{pegawai}/request-account',
            [DataKepegawaianController::class, 'createAccount']
        )->name('datakepegawaian.request-account');

        Route::post(
            '/datakepegawaian/{pegawai}/create-account',
            [DataKepegawaianController::class,'createAccount']
        )->name('datakepegawaian.create-account');

        Route::get('/pengajuan-surat',[PengajuanSuratController::class, 'index'])
            ->middleware('feature:operator.documents')
            ->name('pengajuan-surat.index');

        Route::get('/pengajuan-surat/export', [PengajuanSuratController::class, 'exportExcel'])
            ->middleware('feature:operator.documents')
            ->name('pengajuan-surat.export');

        Route::get('/pengajuan-surat/create',[PengajuanSuratController::class, 'create'])
            ->middleware('feature:operator.documents')
            ->name('pengajuan-surat.create');

        Route::post('/pengajuan-surat/store',[PengajuanSuratController::class, 'store'])
            ->middleware('feature:operator.documents')
            ->name('pengajuan-surat.store');

        Route::get('/pengajuan-surat/{id}',[PengajuanSuratController::class, 'show'])
            ->middleware('feature:operator.documents')
            ->name('pengajuan-surat.show');

        Route::get('/pengajuan-surat/{id}/edit', [PengajuanSuratController::class, 'edit'])
            ->middleware('feature:operator.documents')
            ->name('pengajuan-surat.edit');

        Route::put(
            '/pengajuan-surat/{id}',
            [PengajuanSuratController::class, 'update']
        )->middleware('feature:operator.documents')->name('pengajuan-surat.update');

        Route::delete(
            '/pengajuan-surat/{id}',
            [PengajuanSuratController::class, 'destroy']
        )->middleware('feature:operator.documents')->name('pengajuan-surat.destroy');

        Route::get(
    '/nomor-surat',
    [NomorSuratTuController::class, 'index']
        )->middleware('feature:operator.documents')->name('nomor-surat.index');

Route::post(
    '/nomor-surat/generate',
    [NomorSuratTuController::class, 'generate']
)->middleware('feature:operator.documents')->name('nomor-surat.generate');

Route::get(
    '/kelas/{kelasGrup}/export',
    [KelasController::class,'exportExcel']
)->name('kelas.export');

        
        
        Route::resource(
            'ekskul',
            EkskulController::class
        )->except(['show'])->middleware('feature:operator.academic');

        /*
        |--------------------------------------------------------------------------
        | PENEMPATAN SISWA
        |--------------------------------------------------------------------------
        */
        Route::prefix('penempatan-siswa')
            ->name('penempatan-siswa.')
            ->middleware('feature:operator.academic')
            ->group(function () {

                Route::get('/create', [PenempatanSiswaController::class, 'create'])->name('create');
                Route::post('/', [PenempatanSiswaController::class, 'store'])->name('store');
                Route::post('/naik-kelas', [PenempatanSiswaController::class, 'naikKelas'])->name('naik-kelas');
                Route::post('/{penempatan}/keluarkan',
                    [PenempatanSiswaController::class, 'keluarkan']
                )->name('keluarkan');
                Route::get(
                    '/{penempatan}/edit',
                    [PenempatanSiswaController::class, 'edit']
                )->name('edit');

                Route::put(
                    '/{penempatan}',
                    [PenempatanSiswaController::class, 'update']
                )->name('update');
                Route::get('/naik-kelas',
                    [PenempatanSiswaController::class, 'indexNaikKelas']
                )->name('naik-kelas.index');
                Route::get('/naik-kelas/mapping',
                    [PenempatanSiswaController::class, 'mappingNaikKelas']
                )->name('naik-kelas.mapping');
                
            });

        /*
        |--------------------------------------------------------------------------
        | ANGKATAN
        |--------------------------------------------------------------------------
        */
        Route::resource('angkatan', AngkatanController::class)
            ->except(['show'])
            ->middleware('feature:operator.academic');

        Route::post('angkatan/{angkatan}/toggle',
            [AngkatanController::class, 'toggleAktif'])
            ->name('angkatan.toggle');

        Route::prefix('akun')
        ->name('akun.')
        ->group(function () {

            Route::get(
                '/',
                [AkunController::class,'index']
            )->name('index');

            Route::get(
                '/{user}',
                [AkunController::class,'show']
            )->name('show');

            Route::post(
                '/{user}/reset-password',
                [AkunController::class,'resetPassword']
            )->name('reset-password');

            Route::post(
                '/{user}/toggle-status',
                [AkunController::class,'toggleStatus']
            )->name('toggle-status');
        });

    });
