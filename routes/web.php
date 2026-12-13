<?php

use App\Http\Controllers\Admin\SesiKelasController;
use App\Http\Controllers\Kader\SesiController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Admin\PosyanduController;
use App\Http\Controllers\Admin\AkunController;
use App\Http\Controllers\Admin\KelasController;
use App\Http\Controllers\Kader\KehadiranController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Kader\IbuWaliController;
use App\Http\Controllers\Kader\BalitaController;
use App\Http\Controllers\Kader\KelasController as KaderKelasController;

Route::redirect('/', '/login');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])
        ->name('login');

    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('logout');

    Route::get('/ganti-password', [PasswordController::class, 'edit'])
        ->name('password.edit');

    Route::put('/ganti-password', [PasswordController::class, 'update'])
        ->name('password.update');

    Route::middleware('password.changed')->group(function () {
        Route::get('/admin/dashboard', [DashboardController::class, 'index'])
            ->middleware('role:admin')
            ->name('admin.dashboard');

        Route::middleware('role:admin')
            ->prefix('admin')
            ->name('admin.')
            ->group(function () {
                Route::resource('posyandu', PosyanduController::class);
                Route::resource('akun', AkunController::class);
                Route::resource('kelas', KelasController::class)
                    ->parameters(['kelas' => 'kelas']);
                // Manajemen sesi kelas
                Route::post('/kelas/{kelas}/sesi', [SesiKelasController::class, 'store'])
                    ->name('kelas.sesi.store');

                Route::get('/sesi/{sesi}/edit', [SesiKelasController::class, 'edit'])
                    ->name('sesi.edit');

                Route::put('/sesi/{sesi}', [SesiKelasController::class, 'update'])
                    ->name('sesi.update');

                Route::delete('/sesi/{sesi}', [SesiKelasController::class, 'destroy'])
                    ->name('sesi.destroy');
            });

        Route::middleware('role:kader')
            ->prefix('kader')
            ->name('kader.')
            ->group(function () {
                Route::get('/dashboard', [DashboardController::class, 'index'])
                    ->name('dashboard');

                Route::resource('ibu', IbuWaliController::class);
                Route::resource('balita', BalitaController::class)
                    ->parameters(['balita' => 'balita']);

                Route::get('/kelas', [KaderKelasController::class, 'index'])
                    ->name('kelas.index');

                Route::get('/kelas/{kelas}', [KaderKelasController::class, 'show'])
                    ->name('kelas.show');

                Route::get('/sesi/{sesi}', [SesiController::class, 'show'])
                    ->name('sesi.show');

                Route::post('/sesi/{sesi}/kehadiran', [
                        KehadiranController::class,
                        'store',
                    ])->name('sesi.kehadiran.store');

                Route::post('/sesi/{sesi}/mulai', [SesiController::class, 'mulai'])
                    ->name('sesi.mulai');

                Route::post('/sesi/{sesi}/akhiri', [SesiController::class, 'akhiri'])
                    ->name('sesi.akhiri');
            });

        Route::get('/ibu/dashboard', [DashboardController::class, 'index'])
            ->middleware('role:ibu')
            ->name('ibu.dashboard');
    });
});
