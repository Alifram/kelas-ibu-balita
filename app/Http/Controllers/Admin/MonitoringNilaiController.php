<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\NilaiTes;
use App\Models\Posyandu;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class MonitoringNilaiController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->validate([
            'posyandu_id' => [
                'nullable',
                'integer',
                'exists:posyandu,id',
            ],
            'kelas_id' => [
                'nullable',
                'integer',
                'exists:kelas,id',
            ],
            'bulan' => [
                'nullable',
                'date_format:Y-m',
            ],
        ], [
            'posyandu_id.exists' => 'Posyandu yang dipilih tidak ditemukan.',
            'kelas_id.exists' => 'Kelas yang dipilih tidak ditemukan.',
            'bulan.date_format' => 'Format bulan tidak valid.',
        ]);

        $query = NilaiTes::query()
            ->with([
                'sesiKelas.kelas.posyandu',
                'ibuWali',
            ])
            ->whereHas('sesiKelas', function ($sesi) use ($filter) {
                if (!empty($filter['kelas_id'])) {
                    $sesi->where('kelas_id', $filter['kelas_id']);
                }

                if (!empty($filter['posyandu_id'])) {
                    $sesi->whereHas('kelas', function ($kelas) use ($filter) {
                        $kelas->where(
                            'posyandu_id',
                            $filter['posyandu_id']
                        );
                    });
                }

                if (!empty($filter['bulan'])) {
                    $awal = Carbon::createFromFormat(
                        'Y-m-d',
                        $filter['bulan'] . '-01'
                    )->startOfDay();

                    $akhir = $awal->copy()->endOfMonth();

                    $sesi->whereBetween('tanggal', [$awal, $akhir]);
                }
            });

        $nilai = $query->get();

        $lengkap = $nilai->filter(
            fn ($item) => $item->peningkatan() !== null
        );

        $perKelas = $nilai
            ->groupBy(
                fn ($item) => $item->sesiKelas?->kelas_id
            )
            ->map(function ($grup) {
                $kelas = $grup->first()->sesiKelas?->kelas;

                if (!$kelas) {
                    return null;
                }

                return [
                    'kelas' => $kelas,
                    'peserta' => $grup
                        ->pluck('ibu_wali_id')
                        ->unique()
                        ->count(),
                    'pre' => round(
                        (float) ($grup->avg('pretest') ?? 0),
                        1
                    ),
                    'post' => round(
                        (float) ($grup->avg('posttest') ?? 0),
                        1
                    ),
                    'naik' => round(
                        (float) (
                            $grup
                                ->filter(
                                    fn ($item) => $item->peningkatan() !== null
                                )
                                ->avg(
                                    fn ($item) => $item->peningkatan()
                                ) ?? 0
                        ),
                        1
                    ),
                    'belum_post' => $grup
                        ->whereNull('posttest')
                        ->count(),
                ];
            })
            ->filter()
            ->sortBy([
                ['kelas.posyandu.nama', 'asc'],
                ['kelas.nama', 'asc'],
            ])
            ->values();

        $rincian = !empty($filter['kelas_id'])
            ? $nilai->sortBy(
                fn ($item) => $item->sesiKelas?->tanggal
            )->values()
            : collect();

        $posyandu = Posyandu::query()
            ->orderBy('nama')
            ->get();

        $kelasQuery = Kelas::with('posyandu');

        if (!empty($filter['posyandu_id'])) {
            $kelasQuery->where(
                'posyandu_id',
                $filter['posyandu_id']
            );
        }

        $kelas = $kelasQuery
            ->orderBy('nama')
            ->get();

        $statistik = [
            'dinilai' => $nilai
                ->pluck('ibu_wali_id')
                ->unique()
                ->count(),

            'pre' => round(
                (float) ($nilai->avg('pretest') ?? 0),
                1
            ),

            'post' => round(
                (float) ($nilai->avg('posttest') ?? 0),
                1
            ),

            'naik' => round(
                (float) (
                    $lengkap->avg(
                        fn ($item) => $item->peningkatan()
                    ) ?? 0
                ),
                1
            ),
        ];

        return view('admin.nilai.index', compact(
            'perKelas',
            'rincian',
            'posyandu',
            'kelas',
            'statistik'
        ));
    }
}