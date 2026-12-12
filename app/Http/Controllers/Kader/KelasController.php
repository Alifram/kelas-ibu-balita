<?php

namespace App\Http\Controllers\Kader;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\SesiKelas;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KelasController extends Controller
{
    /**
     * Menampilkan kelas yang ditugaskan kepada Kader.
     */
    public function index(Request $request): View
    {
        $kader = $request->user();

        $query = Kelas::with([
            'posyandu',
            'sesiBerikutnya',
        ])
            ->withCount('peserta')
            ->where('kader_id', $kader->id);

        if ($request->filled('status')) {
            $request->validate([
                'status' => ['required', 'in:aktif,nonaktif'],
            ]);

            $query->where('status', $request->input('status'));
        }

        $kelas = $query
            ->orderBy('status')
            ->orderBy('nama')
            ->get();

        $sesiSaya = SesiKelas::whereHas('kelas', function ($query) use ($kader) {
            $query->where('kader_id', $kader->id);
        });

        $statistik = [
            'kelas' => $kelas->where('status', 'aktif')->count(),

            'sesi_bulan_ini' => (clone $sesiSaya)
                ->whereMonth('tanggal', now()->month)
                ->whereYear('tanggal', now()->year)
                ->count(),

            'peserta' => $kelas->sum('peserta_count'),

            'selesai' => (clone $sesiSaya)
                ->where('status', 'selesai')
                ->count(),
        ];

        return view('kader.kelas.index', compact(
            'kelas',
            'statistik'
        ));
    }

    /**
     * Menampilkan detail kelas milik Kader yang sedang login.
     */
    public function show(Request $request, Kelas $kelas): View
    {
        abort_unless(
            (int) $kelas->kader_id === (int) $request->user()->id,
            403
        );

        $kelas->load([
            'posyandu',
            'sesiKelas',
            'peserta.ibuWali',
        ]);

        return view('kader.kelas.show', compact('kelas'));
    }
}
