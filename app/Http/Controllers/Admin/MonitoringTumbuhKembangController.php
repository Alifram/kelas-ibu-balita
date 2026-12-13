<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Balita;
use App\Models\Pengukuran;
use App\Models\Posyandu;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MonitoringTumbuhKembangController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->validate([
            'posyandu_id' => [
                'nullable',
                'integer',
                'exists:posyandu,id',
            ],
            'status' => [
                'nullable',
                'in:normal,berisiko,belum_dinilai',
            ],
            'cari' => [
                'nullable',
                'string',
                'max:100',
            ],
        ], [
            'posyandu_id.exists' => 'Posyandu tidak ditemukan.',
            'status.in' => 'Status pengukuran tidak valid.',
            'cari.max' => 'Pencarian maksimal 100 karakter.',
        ]);

        $balitaQuery = Balita::query()
            ->with([
                'ibuWali.posyandu',
                'kelas',
                'pengukuranTerakhir',
            ])
            ->where('aktif', true);

        if (!empty($filter['posyandu_id'])) {
            $balitaQuery->whereHas(
                'ibuWali',
                fn ($query) => $query->where(
                    'posyandu_id',
                    $filter['posyandu_id']
                )
            );
        }

        if (!empty($filter['cari'])) {
            $cari = $filter['cari'];

            $balitaQuery->where(function ($query) use ($cari) {
                $query->where('nama', 'like', "%{$cari}%")
                    ->orWhereHas('ibuWali', function ($ibu) use ($cari) {
                        $ibu->where('nama', 'like', "%{$cari}%");
                    });
            });
        }

        $dasar = clone $balitaQuery;

        $statistik = [
            'total' => (clone $dasar)->count(),

            'diukur' => (clone $dasar)
                ->whereHas('pengukuran')
                ->count(),

            'normal' => (clone $dasar)
                ->whereHas('pengukuranTerakhir', function ($query) {
                    $query->where('status_risiko', 'normal');
                })
                ->count(),

            'berisiko' => (clone $dasar)
                ->whereHas('pengukuranTerakhir', function ($query) {
                    $query->where('status_risiko', 'berisiko');
                })
                ->count(),

            'belum_dinilai' => (clone $dasar)
                ->where(function ($query) {
                    $query->doesntHave('pengukuranTerakhir')
                        ->orWhereHas('pengukuranTerakhir', function ($pengukuran) {
                            $pengukuran->where(function ($status) {
                                $status->whereNull('status_risiko')
                                    ->orWhere(
                                        'status_risiko',
                                        'belum_dinilai'
                                    );
                            });
                        });
                })
                ->count(),
        ];

        if (!empty($filter['status'])) {
            if ($filter['status'] === 'belum_dinilai') {
                $balitaQuery->where(function ($query) {
                    $query->doesntHave('pengukuranTerakhir')
                        ->orWhereHas('pengukuranTerakhir', function ($pengukuran) {
                            $pengukuran->where(function ($status) {
                                $status->whereNull('status_risiko')
                                    ->orWhere(
                                        'status_risiko',
                                        'belum_dinilai'
                                    );
                            });
                        });
                });
            } else {
                $balitaQuery->whereHas(
                    'pengukuranTerakhir',
                    fn ($query) => $query->where(
                        'status_risiko',
                        $filter['status']
                    )
                );
            }
        }

        $balita = $balitaQuery
            ->orderBy('nama')
            ->paginate(15)
            ->withQueryString();

        $posyandu = Posyandu::query()
            ->orderBy('nama')
            ->get();

        return view('admin.tumbuh-kembang.index', compact(
            'balita',
            'posyandu',
            'statistik'
        ));
    }

    public function riwayat(Balita $balita): View
    {
        $balita->load([
            'ibuWali.posyandu',
            'kelas',
        ]);

        $riwayat = Pengukuran::query()
            ->where('balita_id', $balita->id)
            ->with('sesiKelas')
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(15);

        return view('admin.tumbuh-kembang.riwayat', compact(
            'balita',
            'riwayat'
        ));
    }
}
