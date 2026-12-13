<?php

namespace App\Http\Controllers\Kader;

use App\Http\Controllers\Controller;
use App\Models\SesiKelas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SesiController extends Controller
{
    /**
     * Memastikan sesi merupakan milik Kader yang sedang login.
     */
    private function pastikanMilikKader(
        Request $request,
        SesiKelas $sesi
    ): void {
        if (
            $sesi->kelas()->where('kader_id', $request->user()->id)->doesntExist()
        ) {
            abort(403, 'Anda tidak memiliki akses ke sesi kelas ini.');
        }
    }

    /**
     * Menampilkan detail sesi.
     */
    public function show(Request $request, SesiKelas $sesi): View
    {
        $this->pastikanMilikKader($request, $sesi);

        $sesi->load([
            'kelas.posyandu',
            'kelas.peserta.ibuWali',
            'kehadiran',
            'nilaiTes',
            'pengukuran',
            'laporanKelas',
        ]);

        return view('kader.sesi.show', compact('sesi'));
    }

    /**
     * Memulai sesi kelas.
     */
    public function mulai(Request $request, SesiKelas $sesi): RedirectResponse
    {
        $this->pastikanMilikKader($request, $sesi);

        if ($sesi->status !== 'terjadwal') {
            return back()->with(
                'error',
                'Sesi hanya dapat dimulai jika statusnya masih terjadwal.'
            );
        }

        if ($sesi->tanggal->isFuture()) {
            return back()->with(
                'error',
                'Sesi belum dapat dimulai karena tanggal pelaksanaannya belum tiba.'
            );
        }

        $adaSesiBerlangsung = SesiKelas::query()
            ->where('kelas_id', $sesi->kelas_id)
            ->where('status', 'berlangsung')
            ->whereKeyNot($sesi->id)
            ->exists();

        if ($adaSesiBerlangsung) {
            return back()->with(
                'error',
                'Masih ada sesi lain yang sedang berlangsung pada kelas ini.'
            );
        }

        $sesi->update([
            'status' => 'berlangsung',
            'mulai_at' => now(),
        ]);

        return back()->with(
            'success',
            'Sesi kelas berhasil dimulai.'
        );
    }

    /**
     * Mengakhiri sesi kelas.
     */
    public function akhiri(Request $request, SesiKelas $sesi): RedirectResponse
    {
        $this->pastikanMilikKader($request, $sesi);

        if ($sesi->status !== 'berlangsung') {
            return back()->with(
                'error',
                'Hanya sesi yang sedang berlangsung yang dapat diakhiri.'
            );
        }

        if (!$sesi->kehadiran()->exists()) {
            return back()->with(
                'error',
                'Sesi belum dapat diakhiri. Catat kehadiran peserta terlebih dahulu.'
            );
        }

        DB::transaction(function () use ($sesi) {
            $sesi->update([
                'status' => 'selesai',
                'selesai_at' => now(),
            ]);
        });

        return back()->with(
            'success',
            'Sesi kelas berhasil diakhiri. Silakan lanjutkan pengisian laporan kelas.'
        );
    }
}
