<?php

namespace App\Http\Controllers\Ibu;

use App\Http\Controllers\Controller;
use App\Models\SesiKelas;
use Illuminate\Http\Request;

class NilaiController extends Controller
{
    public function index(Request $request)
    {
        $ibu = $request->user()->ibuWali;

        $nilai = $ibu
            ? $ibu->nilaiTes()
                ->with('sesiKelas.kelas')
                ->orderByDesc(
                    SesiKelas::select('tanggal')
                        ->whereColumn(
                            'sesi_kelas.id',
                            'nilai_tes.sesi_kelas_id'
                        )
                        ->limit(1)
                )
                ->orderByDesc('nilai_tes.id')
                ->get()
            : collect();

        return view('ibu.nilai', [
            'nilai' => $nilai,
            'terakhir' => $nilai->first(),
            'rataPre' => round(
                (float) ($nilai->avg('pretest') ?? 0),
                1
            ),
            'rataPost' => round(
                (float) ($nilai->avg('posttest') ?? 0),
                1
            ),
        ]);
    }
}