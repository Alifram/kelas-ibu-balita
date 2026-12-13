<?php

namespace App\Http\Controllers\Kader;

use App\Http\Controllers\Controller;
use App\Models\IbuWali;
use App\Models\NilaiTes;
use App\Models\SesiKelas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class NilaiTesController extends Controller
{
    /**
     * Memastikan Kader memiliki hak akses modul nilai.
     */
    private function pastikanHakAkses(Request $request): void
    {
        if (!$request->user()->punyaAkses('nilai')) {
            abort(403, 'Anda tidak memiliki hak akses modul penilaian.');
        }
    }

    /**
     * Memastikan sesi merupakan milik Kader yang login.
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
     * Memastikan sesi dapat digunakan untuk penilaian.
     */
    private function pastikanStatusSesi(SesiKelas $sesi): void
    {
        if (!in_array($sesi->status, ['berlangsung', 'selesai'], true)) {
            abort(403, 'Penilaian hanya tersedia untuk sesi yang sedang berlangsung atau sudah selesai.');
        }
    }

    /**
     * Menampilkan daftar sesi untuk penilaian.
     */
    public function index(Request $request): View
    {
        $this->pastikanHakAkses($request);

        $sesi = SesiKelas::query()
            ->with(['kelas.posyandu'])
            ->whereHas('kelas', function ($query) use ($request) {
                $query->where('kader_id', $request->user()->id);
            })
            ->whereIn('status', ['berlangsung', 'selesai'])
            ->withCount('nilaiTes')
            ->withCount([
                'kehadiran as jumlah_balita_hadir' => function ($query) {
                    $query->where('status', 'hadir');
                },
            ])
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(10);

        return view('kader.nilai.index', compact('sesi'));
    }

    /**
     * Menampilkan form input pre-test atau post-test.
     */
    public function edit(
        Request $request,
        SesiKelas $sesi,
        string $jenis
    ): View|RedirectResponse {
        $this->pastikanHakAkses($request);
        $this->pastikanMilikKader($request, $sesi);
        $this->pastikanStatusSesi($sesi);

        if (!in_array($jenis, ['pre', 'post'], true)) {
            abort(404);
        }

        $kolomNilai = $jenis === 'pre' ? 'pretest' : 'posttest';

        $sesi->load(['kelas.posyandu']);

        // Satu Ibu/Wali hanya ditampilkan satu kali,
        // meskipun memiliki lebih dari satu Balita yang hadir.
        $peserta = IbuWali::query()
            ->whereHas('balita', function ($query) use ($sesi) {
                $query->where('kelas_id', $sesi->kelas_id)
                    ->whereHas('kehadiran', function ($kehadiran) use ($sesi) {
                        $kehadiran
                            ->where('sesi_kelas_id', $sesi->id)
                            ->where('status', 'hadir');
                    });
            })
            ->with([
                'balita' => function ($query) use ($sesi) {
                    $query->where('kelas_id', $sesi->kelas_id)
                        ->whereHas('kehadiran', function ($kehadiran) use ($sesi) {
                            $kehadiran
                                ->where('sesi_kelas_id', $sesi->id)
                                ->where('status', 'hadir');
                        });
                },
                'nilaiTes' => function ($query) use ($sesi) {
                    $query->where('sesi_kelas_id', $sesi->id);
                },
            ])
            ->orderBy('nama')
            ->get();

        return view('kader.nilai.edit', compact(
            'sesi',
            'jenis',
            'kolomNilai',
            'peserta'
        ));
    }

    /**
     * Menyimpan nilai peserta yang hadir.
     */
    public function update(
        Request $request,
        SesiKelas $sesi,
        string $jenis
    ): RedirectResponse {
        $this->pastikanHakAkses($request);
        $this->pastikanMilikKader($request, $sesi);
        $this->pastikanStatusSesi($sesi);

        if (!in_array($jenis, ['pre', 'post'], true)) {
            abort(404);
        }

        if ($sesi->status !== 'berlangsung') {
            return back()->with(
                'error',
                'Nilai hanya dapat diubah ketika sesi sedang berlangsung.'
            );
        }

        $kolomNilai = $jenis === 'pre' ? 'pretest' : 'posttest';

        // Ambil ID Ibu/Wali yang memiliki Balita hadir.
        $pesertaIds = IbuWali::query()
            ->whereHas('balita', function ($query) use ($sesi) {
                $query->where('kelas_id', $sesi->kelas_id)
                    ->whereHas('kehadiran', function ($kehadiran) use ($sesi) {
                        $kehadiran
                            ->where('sesi_kelas_id', $sesi->id)
                            ->where('status', 'hadir');
                    });
            })
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $inputNilai = $request->input('nilai');

        if (!is_array($inputNilai) || count($pesertaIds) === 0) {
            return back()
                ->withErrors([
                    'nilai' => 'Belum terdapat Ibu/Wali dengan Balita berstatus hadir untuk dinilai.',
                ])
                ->withInput();
        }

        // Cegah pengiriman ID peserta asing atau peserta yang terlewat.
        $idsDikirim = array_map(
            'intval',
            array_keys($inputNilai)
        );

        if (
            count($idsDikirim) !== count($pesertaIds)
            || array_diff($idsDikirim, $pesertaIds)
            || array_diff($pesertaIds, $idsDikirim)
        ) {
            return back()
                ->withErrors([
                    'nilai' => 'Daftar peserta tidak sesuai dengan peserta yang hadir. Muat ulang halaman dan coba kembali.',
                ])
                ->withInput();
        }

        $validated = $request->validate([
            'nilai' => [
                'required',
                'array',
            ],
            'nilai.*' => [
                'nullable',
                'numeric',
                'between:0,100',
            ],
        ], [
            'nilai.required' => 'Data nilai wajib diisi.',
            'nilai.*.numeric' => 'Nilai harus berupa angka.',
            'nilai.*.between' => 'Nilai harus berada antara 0 sampai 100.',
        ]);

        DB::transaction(function () use (
            $sesi,
            $validated,
            $kolomNilai
        ) {
            foreach ($validated['nilai'] as $ibuWaliId => $skor) {
                // Nilai kosong tidak menghapus nilai yang sudah tersimpan.
                if ($skor === null || $skor === '') {
                    continue;
                }

                NilaiTes::updateOrCreate(
                    [
                        'sesi_kelas_id' => $sesi->id,
                        'ibu_wali_id' => (int) $ibuWaliId,
                    ],
                    [
                        $kolomNilai => $skor,
                    ]
                );
            }
        });

        return redirect()
            ->route('kader.nilai.edit', [
                'sesi' => $sesi->id,
                'jenis' => $jenis,
            ])
            ->with(
                'success',
                'Nilai ' . ($jenis === 'pre' ? 'pre-test' : 'post-test') . ' berhasil disimpan.'
            );
    }
}
