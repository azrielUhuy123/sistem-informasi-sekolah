<?php

use App\Http\Controllers\AssignmentContextController;
use App\Http\Controllers\GatewayController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'approved'])->group(function () {
    Route::get(
        '/employee-change-items/{item}/evidence',
        [\App\Http\Controllers\Guru\PegawaiChangeController::class, 'evidence']
    )->name('pegawai-changes.evidence');

    Route::get('/profile/overview', [ProfileController::class, 'index'])->name('profile.index');
    Route::get('/profile/detail', [ProfileController::class, 'detail'])->name('profile.detail');
    Route::put('/profile/detail', [ProfileController::class, 'updateDetail'])->name('profile.detail.update');

    Route::get('/profile/pegawai/perubahan', [\App\Http\Controllers\Guru\PegawaiChangeController::class, 'index'])
        ->name('profile.pegawai-changes.index');
    Route::get('/profile/pegawai/perubahan/create', [\App\Http\Controllers\Guru\PegawaiChangeController::class, 'create'])
        ->name('profile.pegawai-changes.create');
    Route::post('/profile/pegawai/perubahan', [\App\Http\Controllers\Guru\PegawaiChangeController::class, 'store'])
        ->name('profile.pegawai-changes.store');
    Route::get('/profile/pegawai/perubahan/{pegawaiChangeRequest}', [\App\Http\Controllers\Guru\PegawaiChangeController::class, 'show'])
        ->name('profile.pegawai-changes.show');
});

Route::middleware('auth')->group(function () {
    Route::get('/notifications', [NotificationController::class, 'index'])
        ->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])
        ->name('notifications.readAll');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'read'])
        ->name('notifications.read');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/switch-penugasan/{type}', [AssignmentContextController::class, 'switch'])
        ->name('assignment.switch');

    Route::get('/dashboard', function (Request $request) {
        $user = $request->user();
        $dashboardUrl = $user->getDashboardUrl();

        if ($dashboardUrl === route('dashboard')) {
            return view('dashboard');
        }

        return redirect($dashboardUrl);
    })->name('dashboard');
});

Route::get('/{any?}', [GatewayController::class, 'index'])
    ->where(
        'any',
        '^(?!((login|forgot-password|reset-password|verify-email|email|confirm-password|profile|dashboard|notifications|employee-change-items|kepsek|walikelas|guru-bidang|operator|siswa|ppdb|ekskul|admin)(?:/.*)?)).*$'
    )
    ->name('gateway');

require __DIR__.'/superadmin.php';
require __DIR__.'/admin.php';
require __DIR__.'/operator.php';
require __DIR__.'/guru.php';
require __DIR__.'/siswa.php';
require __DIR__.'/ppdb-public.php';
require __DIR__.'/ppdb-admin.php';
require __DIR__.'/pindahan-public.php';
require __DIR__.'/pindahan-admin.php';
require __DIR__.'/auth.php';
