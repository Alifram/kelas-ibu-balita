<?php

namespace App\Http\Controllers\Kader;

use App\Http\Controllers\Controller;
use App\Models\SesiKelas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KehadiranController extends Controller
{
    /**
     * Memastikan Kader memiliki hak akses modul kehadiran.
     */
    private function pastikanHakAkses(Request $request): void
    {
        if (!$request->user()->punyaAkses('kehadiran')) {
            abort(403, 'Anda tidak memiliki hak akses modul kehadiran.');
        }
    }

    /**
     * Menampilkan daftar sesi untuk pengelolaan kehadiran.
     */
    public function index(Request $request): \Illuminate\View\View
    {
        $this->pastikanHakAkses($request);

        $sesi = SesiKelas::query()
            ->with([
                'kelas' => function ($query) {
                    $query->with('posyandu')->withCount('peserta');
                },
            ])
            ->whereHas('kelas', function ($query) use ($request) {
                $query->where('kader_id', $request->user()->id);
            })
            ->whereIn('status', ['berlangsung', 'selesai'])
            ->withCount('kehadiran')
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(10);

        return view('kader.kehadiran.index', compact('sesi'));
    }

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
     * Menyimpan atau memperbarui kehadiran seluruh peserta sesi.
     */
    public function store(
        Request $request,
        SesiKelas $sesi
    ): RedirectResponse {
        $this->pastikanHakAkses($request);
        $this->pastikanMilikKader($request, $sesi);

        if ($sesi->status !== 'berlangsung') {
            return back()->with(
                'error',
                'Kehadiran hanya dapat dicatat ketika sesi sedang berlangsung.'
            );
        }

        // Ambil hanya Balita aktif yang terdaftar di kelas sesi ini.
        $pesertaIds = $sesi->kelas
            ->peserta()
            ->pluck('balita.id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $inputKehadiran = $request->input('kehadiran');

        if (!is_array($inputKehadiran)) {
            return back()
                ->withErrors([
                    'kehadiran' => 'Data kehadiran peserta belum diisi.',
                ])
                ->withInput();
        }

        // Pastikan tidak ada ID peserta asing atau peserta yang terlewat.
        $idsDikirim = array_map(
            'intval',
            array_keys($inputKehadiran)
        );

        if (
            count($idsDikirim) !== count($pesertaIds)
            || array_diff($idsDikirim, $pesertaIds)
            || array_diff($pesertaIds, $idsDikirim)
        ) {
            return back()
                ->withErrors([
                    'kehadiran' => 'Daftar peserta tidak sesuai dengan peserta aktif pada kelas ini. Muat ulang halaman dan coba kembali.',
                ])
                ->withInput();
        }

        $validated = $request->validate([
            'kehadiran' => [
                'required',
                'array',
            ],
            'kehadiran.*.status' => [
                'required',
                'in:hadir,sakit,izin,tidak_hadir',
            ],
            'kehadiran.*.catatan' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ], [
            'kehadiran.required' => 'Data kehadiran wajib diisi.',
            'kehadiran.*.status.required' => 'Status kehadiran setiap peserta wajib dipilih.',
            'kehadiran.*.status.in' => 'Status kehadiran yang dipilih tidak valid.',
            'kehadiran.*.catatan.max' => 'Catatan kehadiran maksimal 1.000 karakter.',
        ]);

        DB::transaction(function () use ($sesi, $validated) {
            foreach ($validated['kehadiran'] as $balitaId => $data) {
                $sesi->kehadiran()->updateOrCreate(
                    [
                        'balita_id' => (int) $balitaId,
                    ],
                    [
                        'status' => $data['status'],
                        'catatan' => $data['catatan'] ?? null,
                    ]
                );
            }
        });

        return redirect()
            ->route('kader.sesi.show', $sesi)
            ->with(
                'success',
                'Kehadiran seluruh peserta berhasil disimpan.'
            );
    }
}
