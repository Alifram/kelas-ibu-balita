
<?php

use App\Http\Controllers\Admin\AkunController;
use App\Http\Controllers\Admin\DistribusiController;
use App\Http\Controllers\Admin\KelasController;
use App\Http\Controllers\Admin\MonitoringTumbuhKembangController;
use App\Http\Controllers\Admin\LaporanProgramController;
use App\Http\Controllers\Admin\MateriController;
use App\Http\Controllers\Admin\MonitoringNilaiController;
use App\Http\Controllers\Admin\PengumumanController as AdminPengumumanController;
use App\Http\Controllers\Admin\PosyanduController;
use App\Http\Controllers\Admin\SesiKelasController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Ibu\NilaiController as IbuNilaiController;
use App\Http\Controllers\Ibu\KesehatanController;
use App\Http\Controllers\Ibu\JadwalController;
use App\Http\Controllers\Kader\BalitaController;
use App\Http\Controllers\Kader\IbuWaliController;
use App\Http\Controllers\Kader\KehadiranController;
use App\Http\Controllers\Kader\KelasController as KaderKelasController;
use App\Http\Controllers\Kader\KegiatanController;
use App\Http\Controllers\Kader\LaporanController as KaderLaporanController;
use App\Http\Controllers\Kader\NilaiTesController;
use App\Http\Controllers\Kader\PengukuranController;
use App\Http\Controllers\Kader\PengumumanController;
use App\Http\Controllers\Kader\PosyanduController as KaderPosyanduController;
use App\Http\Controllers\Kader\SesiController;
use App\Http\Controllers\MateriAksesController;
use App\Http\Controllers\PengumumanAksesController;
use App\Http\Controllers\ProfilController;
use Illuminate\Support\Facades\Route;

Route::get('/', function (\Illuminate\Http\Request $request) {
    $user = $request->user();

    if (!$user) {
        return redirect()->route('login');
    }

    if ($user->must_change_password) {
        return redirect()->route('password.edit');
    }

    return match ($user->role) {
        'admin' => redirect()->route('admin.dashboard'),
        'kader' => redirect()->route('kader.dashboard'),
        'ibu' => redirect()->route('ibu.dashboard'),
        default => abort(403, 'Role akun tidak dikenali.'),
    };
});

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
        Route::middleware('role:ibu,kader')->group(function () {
            Route::get('/profil', [ProfilController::class, 'edit'])
                ->name('profil.edit');

            Route::put('/profil', [ProfilController::class, 'update'])
                ->name('profil.update');
        });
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

                Route::post('/kelas/{kelas}/sesi', [SesiKelasController::class, 'store'])
                    ->name('kelas.sesi.store');

                Route::get('/sesi/{sesi}/edit', [SesiKelasController::class, 'edit'])
                    ->name('sesi.edit');

                Route::put('/sesi/{sesi}', [SesiKelasController::class, 'update'])
                    ->name('sesi.update');

                Route::delete('/sesi/{sesi}', [SesiKelasController::class, 'destroy'])
                    ->name('sesi.destroy');

                Route::resource('materi', MateriController::class)
                    ->except(['show']);

                Route::resource('pengumuman', AdminPengumumanController::class)
                    ->except(['show']);

                Route::get('/distribusi', [DistribusiController::class, 'index'])
                    ->name('distribusi.index');

                Route::post('/distribusi', [DistribusiController::class, 'store'])
                    ->name('distribusi.store');

                Route::delete('/distribusi/{materi}/{kelas}', [
                    DistribusiController::class,
                    'destroy',
                ])->name('distribusi.destroy');

                Route::get('/nilai', [
                    MonitoringNilaiController::class,
                    'index',
                ])->name('nilai.index');

                Route::get('/laporan', [
                    LaporanProgramController::class,
                    'index',
                ])->name('laporan.index');

                Route::get('/laporan/{laporan}', [
                    LaporanProgramController::class,
                    'show',
                ])->name('laporan.show');

                Route::get('/tumbuh-kembang', [
                    MonitoringTumbuhKembangController::class,
                    'index',
                ])->name('tumbuh-kembang.index');

                Route::get('/tumbuh-kembang/{balita}/riwayat', [
                    MonitoringTumbuhKembangController::class,
                    'riwayat',
                ])->name('tumbuh-kembang.riwayat');
            });

        Route::middleware('role:ibu')
            ->prefix('ibu')
            ->name('ibu.')
            ->group(function () {
                Route::get('/dashboard', [DashboardController::class, 'index'])
                    ->name('dashboard');




                Route::get('/materi', [MateriAksesController::class, 'index'])
                    ->name('materi.index');

                Route::get('/materi/{materi}', [MateriAksesController::class, 'show'])
                    ->name('materi.show');

                Route::get('/pengumuman', [PengumumanAksesController::class, 'index'])
                    ->name('pengumuman.index');

                Route::get('/pengumuman/{pengumuman}', [PengumumanAksesController::class, 'show'])
                    ->name('pengumuman.show');

                Route::get('/jadwal', [
                    JadwalController::class,
                    'index',
                ])->name('jadwal');

                Route::get('/kesehatan/{balita}', [
                    KesehatanController::class,
                    'index',
                ])->name('kesehatan');

                Route::get('/nilai', [
                    IbuNilaiController::class,
                    'index',
                ])->name('nilai');
            });

        Route::middleware('role:kader')
            ->prefix('kader')
            ->name('kader.')
            ->group(function () {
                Route::get('/dashboard', [DashboardController::class, 'index'])
                    ->name('dashboard');

                Route::get('/posyandu', [
                    KaderPosyanduController::class,
                    'edit',
                ])->name('posyandu.edit');


                Route::get('/laporan', [
                    KaderLaporanController::class,
                    'index',
                ])->name('laporan.index');

                Route::get('/laporan/{sesi}/buat', [
                    KaderLaporanController::class,
                    'create',
                ])->name('laporan.create');

                Route::post('/laporan/{sesi}', [
                    KaderLaporanController::class,
                    'store',
                ])->name('laporan.store');

                Route::get('/nilai', [
                    NilaiTesController::class,
                    'index',
                ])->name('nilai.index');

                Route::get('/sesi/{sesi}/nilai/{jenis}', [
                    NilaiTesController::class,
                    'edit',
                ])->name('nilai.edit');

                Route::put('/sesi/{sesi}/nilai/{jenis}', [
                    NilaiTesController::class,
                    'update',
                ])->name('nilai.update');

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

                Route::get('/kehadiran', [
                    KehadiranController::class,
                    'index',
                ])->name('kehadiran.index');

                Route::get('/pengukuran', [
                    PengukuranController::class,
                    'index',
                ])->name('pengukuran.index');

                Route::get('/sesi/{sesi}/pengukuran', [
                    PengukuranController::class,
                    'create',
                ])->name('sesi.pengukuran.create');

                Route::post('/sesi/{sesi}/pengukuran', [
                    PengukuranController::class,
                    'store',
                ])->name('sesi.pengukuran.store');

                Route::post('/sesi/{sesi}/mulai', [SesiController::class, 'mulai'])
                    ->name('sesi.mulai');

                Route::post('/sesi/{sesi}/akhiri', [SesiController::class, 'akhiri'])
                    ->name('sesi.akhiri');

                Route::get('/materi', [MateriAksesController::class, 'index'])
                    ->name('materi.index');

                Route::get('/materi/{materi}', [MateriAksesController::class, 'show'])
                    ->name('materi.show');

                Route::get('/pengumuman', [PengumumanAksesController::class, 'index'])
                    ->name('pengumuman.index');

                Route::get('/pengumuman/{pengumuman}', [PengumumanAksesController::class, 'show'])
                    ->name('pengumuman.show');
            });

        Route::get('/ibu/dashboard', [DashboardController::class, 'index'])
            ->middleware('role:ibu')
            ->name('ibu.dashboard');

        Route::get('/materi/{materi}/unduh', [
            MateriAksesController::class,
            'unduh',
        ])->name('materi.unduh');
    });
});
