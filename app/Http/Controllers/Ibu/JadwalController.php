<?php

namespace App\Http\Controllers\Ibu;

use App\Http\Controllers\Controller;
use App\Models\SesiKelas;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JadwalController extends Controller
{
    /**
     * Menampilkan jadwal kelas anak milik Ibu/Wali.
     */
    public function index(Request $request): View
    {
        $kelasIds = $request->user()->kelasIds();

        $jadwal = SesiKelas::query()
            ->with('kelas.posyandu')
            ->whereIn('kelas_id', $kelasIds)
            ->where('status', '!=', 'dibatalkan')
            ->orderBy('tanggal')
            ->orderBy('jam_mulai')
            ->get();

        $jadwalMendatang = $jadwal->filter(
            fn ($sesi) => $sesi->tanggal->toDateString() >= now()->toDateString()
        )->values();

        $riwayatJadwal = $jadwal->filter(
            fn ($sesi) => $sesi->tanggal->toDateString() < now()->toDateString()
        )->sortByDesc('tanggal')->values();

        return view('ibu.jadwal', compact(
            'jadwalMendatang',
            'riwayatJadwal'
        ));
    }
}