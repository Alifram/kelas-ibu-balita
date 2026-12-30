<?php

namespace App\Http\Controllers\Ibu;

use App\Http\Controllers\Controller;
use App\Models\Balita;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KesehatanController extends Controller
{
    /**
     * Menampilkan informasi dan riwayat kesehatan anak
     * milik Ibu/Wali yang sedang login.
     */
    public function index(Request $request, Balita $balita): View
    {
        $ibu = $request->user()->ibuWali;

        abort_unless($ibu, 404);

        $anak = $ibu->balita()
            ->whereKey($balita->id)
            ->where('aktif', true)
            ->with([
                'kelas',
                'pengukuran' => function ($query) {
                    $query->orderByDesc('tanggal')
                        ->orderByDesc('id');
                },
            ])
            ->firstOrFail();

        $pengukuranTerakhir = $anak->pengukuran->first();

        return view('ibu.kesehatan', compact(
            'anak',
            'pengukuranTerakhir'
        ));
    }
}
