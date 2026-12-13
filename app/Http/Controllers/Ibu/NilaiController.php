<?php

namespace App\Http\Controllers\Ibu;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class NilaiController extends Controller
{
    public function index(Request $request)
    {
        $ibu = $request->user()->ibuWali;

        $nilai = $ibu
            ? $ibu->nilaiTes()
                ->with('sesiKelas.kelas')
                ->get()
                ->sortByDesc(
                    fn ($item) => $item->sesiKelas?->tanggal
                )
                ->values()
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
