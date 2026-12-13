<?php

namespace App\Http\Controllers\Kader;

use App\Http\Controllers\Controller;
use App\Models\LaporanKelas;
use App\Models\SesiKelas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LaporanController extends Controller
{
    /**
     * Memastikan sesi merupakan milik Kader yang sedang login.
     */
    private function pastikanMilikKader(
        Request $request,
        SesiKelas $sesi
    ): void {
        if (
            $sesi->kelas()
                ->where('kader_id', $request->user()->id)
                ->doesntExist()
        ) {
            abort(403, 'Anda tidak memiliki akses ke sesi kelas ini.');
        }
    }

    /**
     * Menampilkan daftar sesi yang sudah selesai.
     */
    public function index(Request $request): View
    {
        $sesi = SesiKelas::query()
            ->with(['kelas.posyandu', 'laporan'])
            ->where('status', 'selesai')
            ->whereHas('kelas', function ($query) use ($request) {
                $query->where('kader_id', $request->user()->id);
            })
            ->orderByDesc('tanggal')
            ->orderByDesc('pertemuan_ke')
            ->paginate(10);

        return view('kader.laporan.index', compact('sesi'));
    }

    /**
     * Menampilkan form laporan satu sesi.
     */
    public function create(
        Request $request,
        SesiKelas $sesi
    ): View {
        $this->pastikanMilikKader($request, $sesi);

        if ($sesi->status !== 'selesai') {
            abort(403, 'Laporan hanya dapat dibuat untuk sesi yang sudah selesai.');
        }

        $sesi->load([
            'kelas.posyandu',
            'kehadiran',
            'nilaiTes',
            'pengukuran',
            'laporanKelas',
        ]);

        $laporan = $sesi->laporanKelas;

        // Laporan terkirim menggunakan data ringkasan yang sudah disimpan.
        // Draf atau laporan baru menggunakan data terbaru dari sesi.
        $ringkasan = $laporan?->status === 'terkirim'
            ? [
                'jumlah_hadir' => $laporan->jumlah_hadir,
                'jumlah_tidak_hadir' => $laporan->jumlah_tidak_hadir,
                'rata_pretest' => $laporan->rata_pretest,
                'rata_posttest' => $laporan->rata_posttest,
                'jumlah_diukur' => $laporan->jumlah_diukur,
                'jumlah_berisiko' => $laporan->jumlah_berisiko,
            ]
            : LaporanKelas::ringkasanDari($sesi);

        return view('kader.laporan.form', compact(
            'sesi',
            'laporan',
            'ringkasan'
        ));
    }

    /**
     * Menyimpan draf atau mengirim laporan.
     */
    public function store(
        Request $request,
        SesiKelas $sesi
    ): RedirectResponse {
        $this->pastikanMilikKader($request, $sesi);

        if ($sesi->status !== 'selesai') {
            abort(403, 'Laporan hanya dapat dibuat untuk sesi yang sudah selesai.');
        }

        // Pemeriksaan awal agar laporan terkirim langsung ditolak.
        $laporanLama = $sesi->laporanKelas;

        if ($laporanLama?->status === 'terkirim') {
            return redirect()
                ->route('kader.laporan.index')
                ->with('error', 'Laporan sudah dikirim dan tidak dapat diubah.');
        }

        $data = $request->validate([
            'catatan' => ['required', 'string', 'max:2000'],
            'kendala' => ['nullable', 'string', 'max:1000'],
            'aksi' => ['required', 'in:draf,kirim'],
        ], [
            'catatan.required' => 'Catatan kegiatan wajib diisi.',
            'catatan.max' => 'Catatan kegiatan maksimal 2.000 karakter.',
            'kendala.max' => 'Kendala maksimal 1.000 karakter.',
            'aksi.required' => 'Pilih simpan draf atau kirim laporan.',
            'aksi.in' => 'Pilihan tindakan tidak valid.',
        ]);

        $ringkasan = LaporanKelas::ringkasanDari($sesi);

        // Laporan tidak dapat dikirim jika belum ada data kehadiran.
        if (
            $data['aksi'] === 'kirim'
            && (
                $ringkasan['jumlah_hadir']
                + $ringkasan['jumlah_tidak_hadir']
            ) === 0
        ) {
            throw ValidationException::withMessages([
                'aksi' => 'Laporan belum dapat dikirim karena data kehadiran belum tersedia.',
            ]);
        }

        // Transaksi dan penguncian untuk mencegah perubahan bersamaan.
        $berhasilDisimpan = DB::transaction(function () use (
            $sesi,
            $request,
            $data,
            $ringkasan
        ) {
            // Kunci sesi agar proses penyimpanan untuk sesi yang sama
            // tidak berjalan bersamaan.
            SesiKelas::query()
                ->whereKey($sesi->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Periksa ulang status laporan di dalam transaksi.
            $laporanTerbaru = LaporanKelas::query()
                ->where('sesi_kelas_id', $sesi->id)
                ->lockForUpdate()
                ->first();

            if ($laporanTerbaru?->status === 'terkirim') {
                return false;
            }

            LaporanKelas::updateOrCreate(
                [
                    'sesi_kelas_id' => $sesi->id,
                ],
                array_merge($ringkasan, [
                    'kader_id' => $request->user()->id,
                    'catatan' => $data['catatan'],
                    'kendala' => $data['kendala'] ?? null,
                    'status' => $data['aksi'] === 'kirim'
                        ? 'terkirim'
                        : 'draf',
                    'dikirim_at' => $data['aksi'] === 'kirim'
                        ? now()
                        : null,
                ])
            );

            return true;
        });

        // Jika laporan sudah dikirim oleh proses lain,
        // perubahan ditolak.
        if (! $berhasilDisimpan) {
            return redirect()
                ->route('kader.laporan.index')
                ->with('error', 'Laporan sudah dikirim dan tidak dapat diubah.');
        }

        $pesan = $data['aksi'] === 'kirim'
            ? 'Laporan berhasil dikirim ke Puskesmas.'
            : 'Draf laporan berhasil disimpan.';

        return redirect()
            ->route('kader.laporan.index')
            ->with('success', $pesan);
    }
}
