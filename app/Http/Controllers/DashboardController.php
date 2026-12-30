<?php

namespace App\Http\Controllers;

use App\Models\Balita;
use App\Models\IbuWali;
use App\Models\Kehadiran;
use App\Models\Kelas;
use App\Models\LaporanKelas;
use App\Models\NilaiTes;
use App\Models\Pengukuran;
use App\Models\Pengumuman;
use App\Models\Posyandu;
use App\Models\SesiKelas;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        return match ($user->role) {
            'admin' => $this->admin(),
            'kader' => $this->kader($user),
            'ibu' => $this->ibu($user),
            default => abort(403, 'Role akun tidak dikenali.'),
        };
    }

    private function persen(int $bagian, int $total): int
    {
        return $total > 0
            ? (int) round(($bagian / $total) * 100)
            : 0;
    }

    /**
     * Dashboard Admin Puskesmas.
     * Admin dapat melihat seluruh data sistem.
     */
    private function admin()
    {
        $kehadiran = Kehadiran::query();
        $balitaAktif = Balita::where('aktif', true)->count();
        $ringkasanNilai = DB::table('nilai_tes')
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('COUNT(posttest) as post_terisi')
            ->selectRaw('COUNT(*) - COUNT(posttest) as post_kosong')
            ->selectRaw('AVG(CASE WHEN pretest IS NOT NULL AND posttest IS NOT NULL THEN posttest - pretest END) as rata_peningkatan')
            ->first();
        $kelasAktif = Kelas::where('status', 'aktif')->count();

        $jumlahHadir = (clone $kehadiran)
            ->where('status', 'hadir')
            ->count();

        $jumlahKehadiran = (clone $kehadiran)->count();

        $grafik = collect(range(5, 0))->map(function ($mundur) {
            $bulan = now()->startOfMonth()->subMonths($mundur);

            return [
                'label' => $bulan->translatedFormat('M'),
                'jumlah' => SesiKelas::where('status', 'selesai')
                    ->whereBetween('tanggal', [
                        $bulan->copy()->startOfMonth(),
                        $bulan->copy()->endOfMonth(),
                    ])
                    ->count(),
                'sekarang' => $mundur === 0,
            ];
        });

        return view('dashboard.admin', [
            'statistik' => [
                'posyandu' => Posyandu::count(),
                'desa' => Posyandu::distinct('desa')->count('desa'),
                'kader' => User::where('role', 'kader')
                    ->where('status', 'aktif')
                    ->count(),
                'kelas' => $kelasAktif,
                'sesi_selesai' => SesiKelas::where('status', 'selesai')->count(),
                'sesi_total' => SesiKelas::where('status', '!=', 'dibatalkan')->count(),
                'balita' => $balitaAktif,
                'ibu' => IbuWali::where('aktif', true)->count(),
                'hadir' => $this->persen($jumlahHadir, $jumlahKehadiran),
                'hadir_jumlah' => $jumlahHadir,
                'kehadiran_total' => $jumlahKehadiran,
            ],

            'grafik' => $grafik,
            'grafikMaks' => max(1, (int) $grafik->max('jumlah')),

            'pemantauan' => [
                [
                    'Pencatatan tumbuh kembang',
                    Balita::where('aktif', true)->has('pengukuran')->count(),
                    $balitaAktif,
                    'balita',
                ],
                [
                    'Penyelesaian post-test',
                    $ringkasanNilai->post_terisi,
                    $ringkasanNilai->total,
                    'peserta',
                ],
                [
                    'Distribusi materi',
                    Kelas::where('status', 'aktif')->has('materi')->count(),
                    $kelasAktif,
                    'kelas',
                ],
            ],

            'peningkatan' => round(
                $ringkasanNilai->rata_peningkatan ?? 0
            ),

            'jadwal' => SesiKelas::with([
                    'kelas.posyandu',
                    'kelas.kader',
                ])
                ->where('status', 'terjadwal')
                ->whereDate('tanggal', '>=', now()->toDateString())
                ->orderBy('tanggal')
                ->orderBy('jam_mulai')
                ->limit(4)
                ->get(),

            'perhatian' => [
                'berisiko' => Balita::where('aktif', true)
                    ->whereHas('pengukuranTerakhir', function ($query) {
                        $query->where('status_risiko', 'berisiko');
                    })
                    ->count(),

                'menunggu' => User::where('status', 'menunggu')->count(),

                'tanpa_kelas' => Posyandu::whereDoesntHave('kelas', function ($query) {
                    $query->where('status', 'aktif');
                })->pluck('nama'),

                'post_kosong' => $ringkasanNilai->post_kosong,

                'laporan_baru' => LaporanKelas::where('status', 'terkirim')
                    ->where('dikirim_at', '>=', now()->subDays(7))
                    ->count(),
            ],

            'pengumuman' => Pengumuman::with('kelas')
                ->latest()
                ->limit(3)
                ->get(),
        ]);
    }

    /**
     * Dashboard Kader.
     * Data dibatasi berdasarkan kader_id dan posyandu_id.
     */
    private function kader(User $kader)
    {
        $kelasQuery = Kelas::query()
            ->where('kader_id', $kader->id);

        if ($kader->posyandu_id) {
            $kelasQuery->where('posyandu_id', $kader->posyandu_id);
        } else {
            $kelasQuery->whereRaw('1 = 0');
        }

        $kelasIds = $kelasQuery->pluck('id');

        $sesi = SesiKelas::query()
            ->whereIn('kelas_id', $kelasIds);

        $kehadiran = Kehadiran::query()
            ->whereHas('sesiKelas', function ($query) use ($kelasIds) {
                $query->whereIn('kelas_id', $kelasIds);
            });

        return view('dashboard.kader', [
            'statistik' => [
                'kelas' => Kelas::whereIn('id', $kelasIds)
                    ->where('status', 'aktif')
                    ->count(),

                'peserta' => Balita::whereIn('kelas_id', $kelasIds)
                    ->where('aktif', true)
                    ->count(),

                'sesi_bulan_ini' => (clone $sesi)
                    ->whereMonth('tanggal', now()->month)
                    ->whereYear('tanggal', now()->year)
                    ->count(),

                'hadir' => $this->persen(
                    (clone $kehadiran)->where('status', 'hadir')->count(),
                    (clone $kehadiran)->count()
                ),
            ],

            'hariIni' => (clone $sesi)
                ->with('kelas')
                ->whereDate('tanggal', now()->toDateString())
                ->whereIn('status', ['terjadwal', 'berlangsung'])
                ->get(),

            'tugas' => [
                'laporan' => (clone $sesi)
                    ->with('kelas')
                    ->where('status', 'selesai')
                    ->where(function ($query) {
                        $query->doesntHave('laporan')
                            ->orWhereHas('laporan', function ($laporan) {
                                $laporan->where('status', 'draf');
                            });
                    })
                    ->get(),

                'post_kosong' => NilaiTes::whereNull('posttest')
                    ->whereHas('sesiKelas', function ($query) use ($kelasIds) {
                        $query->whereIn('kelas_id', $kelasIds);
                    })
                    ->count(),

                'berisiko' => Balita::whereIn('kelas_id', $kelasIds)
                    ->whereHas('pengukuranTerakhir', function ($query) {
                        $query->where('status_risiko', 'berisiko');
                    })
                    ->count(),
            ],

            'mendatang' => (clone $sesi)
                ->with('kelas')
                ->where('status', 'terjadwal')
                ->whereDate('tanggal', '>', now()->toDateString())
                ->orderBy('tanggal')
                ->limit(5)
                ->get(),

            'pengumuman' => Pengumuman::with('kelas')
                ->whereIn('kelas_id', $kelasIds)
                ->latest()
                ->limit(3)
                ->get(),
        ]);
    }

    /**
     * Dashboard Ibu/Wali.
     * Seluruh data diturunkan dari profil ibu yang terhubung ke akun.
     */
    private function ibu(User $user)
    {
        $ibu = $user->ibuWali;

        if (!$ibu) {
            return view('dashboard.ibu', [
                'ibu' => null,
                'anak' => collect(),
                'sesiBerikutnya' => null,
                'nilaiTerakhir' => null,
                'pengumuman' => collect(),
            ]);
        }

        $kelasIds = $user->kelasIds();

        return view('dashboard.ibu', [
            'ibu' => $ibu,

            'anak' => $ibu->balita()
                ->with(['kelas', 'pengukuranTerakhir'])
                ->where('aktif', true)
                ->get(),

            'sesiBerikutnya' => SesiKelas::with('kelas')
                ->whereIn('kelas_id', $kelasIds)
                ->whereIn('status', ['terjadwal', 'berlangsung'])
                ->whereDate('tanggal', '>=', now()->toDateString())
                ->orderBy('tanggal')
                ->orderBy('jam_mulai')
                ->first(),

            'nilaiTerakhir' => $ibu->nilaiTes()
                ->with('sesi.kelas')
                ->orderByDesc(\App\Models\SesiKelas::select('tanggal')
                    ->whereColumn('sesi_kelas.id', 'nilai_tes.sesi_kelas_id')
                    ->limit(1))
                ->orderByDesc('nilai_tes.id')
                ->first(),

                'pengumuman' => Pengumuman::with('kelas')
                ->where(function ($query) use ($kelasIds) {
                    $query->whereIn('kelas_id', $kelasIds)
                        ->orWhereNull('kelas_id');
                })
                ->latest()
                ->limit(3)
                ->get()
        ]);
    }
}
