<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Admin\PosyanduController;
use App\Http\Controllers\Admin\AkunController;
use App\Http\Controllers\Admin\KelasController;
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
            });

        Route::get('/ibu/dashboard', [DashboardController::class, 'index'])
            ->middleware('role:ibu')
            ->name('ibu.dashboard');
    });
});
