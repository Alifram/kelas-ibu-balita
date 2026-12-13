<?php

namespace App\Http\Controllers\Kader;

use App\Http\Controllers\Controller;
use App\Models\Balita;
use App\Models\Pengukuran;
use App\Models\SesiKelas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PengukuranController extends Controller
{
    /**
     * Memastikan Kader memiliki hak akses modul tumbuh kembang.
     */
    private function pastikanHakAkses(Request $request): void
    {
        if (!$request->user()->punyaAkses('tumbuh_kembang')) {
            abort(403, 'Anda tidak memiliki hak akses modul tumbuh kembang.');
        }
    }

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
     * Menampilkan daftar sesi yang dapat diakses untuk pengukuran.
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
            ->withCount('pengukuran')
            ->withCount([
                'kehadiran as jumlah_hadir' => function ($query) {
                    $query->where('status', 'hadir');
                },
            ])
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(10);

        return view('kader.pengukuran.index', compact('sesi'));
    }

    /**
     * Menampilkan form pencatatan atau hasil pengukuran sesi.
     */
    public function create(
        Request $request,
        SesiKelas $sesi
    ): View|RedirectResponse {
        $this->pastikanHakAkses($request);
        $this->pastikanMilikKader($request, $sesi);

        if (!in_array($sesi->status, ['berlangsung', 'selesai'], true)) {
            return redirect()
                ->route('kader.pengukuran.index')
                ->with(
                    'error',
                    'Pengukuran hanya tersedia untuk sesi yang sedang berlangsung atau sudah selesai.'
                );
        }

        $sesi->load(['kelas.posyandu']);

        $peserta = $sesi->kehadiran()
            ->where('status', 'hadir')
            ->with([
                'balita.ibuWali',
                'balita.pengukuran' => function ($query) use ($sesi) {
                    $query->where('sesi_kelas_id', $sesi->id);
                },
            ])
            ->get()
            ->pluck('balita')
            ->filter()
            ->values();

        return view('kader.pengukuran.create', compact(
            'sesi',
            'peserta'
        ));
    }

    /**
     * Menyimpan pengukuran Balita yang tercatat hadir.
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
                'Pengukuran hanya dapat disimpan ketika sesi sedang berlangsung.'
            );
        }

        $pesertaIds = $sesi->kehadiran()
            ->where('status', 'hadir')
            ->pluck('balita_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $inputPengukuran = $request->input('pengukuran');

        if (!is_array($inputPengukuran) || count($pesertaIds) === 0) {
            return back()
                ->withErrors([
                    'pengukuran' => 'Belum terdapat peserta dengan status hadir yang dapat diukur.',
                ])
                ->withInput();
        }

        $idsDikirim = array_map(
            'intval',
            array_keys($inputPengukuran)
        );

        if (
            count($idsDikirim) !== count($pesertaIds)
            || array_diff($idsDikirim, $pesertaIds)
            || array_diff($pesertaIds, $idsDikirim)
        ) {
            return back()
                ->withErrors([
                    'pengukuran' => 'Daftar Balita tidak sesuai dengan peserta yang hadir. Muat ulang halaman dan coba kembali.',
                ])
                ->withInput();
        }

        $validated = $request->validate([
            'pengukuran' => [
                'required',
                'array',
            ],
            'pengukuran.*.berat_badan' => [
                'required',
                'numeric',
                'between:1,40',
            ],
            'pengukuran.*.tinggi_badan' => [
                'required',
                'numeric',
                'between:40,130',
            ],
            'pengukuran.*.lingkar_kepala' => [
                'nullable',
                'numeric',
                'between:30,60',
            ],
            'pengukuran.*.catatan' => [
                'nullable',
                'string',
                'max:255',
            ],
        ], [
            'pengukuran.required' => 'Data pengukuran wajib diisi.',
            'pengukuran.*.berat_badan.required' => 'Berat badan setiap Balita wajib diisi.',
            'pengukuran.*.berat_badan.numeric' => 'Berat badan harus berupa angka.',
            'pengukuran.*.berat_badan.between' => 'Berat badan harus antara 1 sampai 40 kg.',
            'pengukuran.*.tinggi_badan.required' => 'Tinggi badan setiap Balita wajib diisi.',
            'pengukuran.*.tinggi_badan.numeric' => 'Tinggi badan harus berupa angka.',
            'pengukuran.*.tinggi_badan.between' => 'Tinggi badan harus antara 40 sampai 130 cm.',
            'pengukuran.*.lingkar_kepala.numeric' => 'Lingkar kepala harus berupa angka.',
            'pengukuran.*.lingkar_kepala.between' => 'Lingkar kepala harus antara 30 sampai 60 cm.',
            'pengukuran.*.catatan.max' => 'Catatan maksimal 255 karakter.',
        ]);

        $balita = Balita::query()
            ->whereIn('id', $pesertaIds)
            ->get()
            ->keyBy('id');

        DB::transaction(function () use (
            $sesi,
            $validated,
            $balita
        ) {
            foreach ($validated['pengukuran'] as $balitaId => $data) {
                $anak = $balita->get((int) $balitaId);

                if (!$anak) {
                    abort(403, 'Data peserta tidak tersedia untuk sesi ini.');
                }

                Pengukuran::updateOrCreate(
                    [
                        'balita_id' => $anak->id,
                        'sesi_kelas_id' => $sesi->id,
                    ],
                    [
                        'tanggal' => $sesi->tanggal,
                        'umur_bulan' => $anak->umurBulan(),
                        'berat_badan' => $data['berat_badan'],
                        'tinggi_badan' => $data['tinggi_badan'],
                        'lingkar_kepala' => $data['lingkar_kepala'] ?? null,
                        'status_risiko' => Pengukuran::STATUS_BELUM_DINILAI,
                        'keterangan' => 'Pengukuran telah dicatat dan menunggu penilaian tenaga kesehatan yang berwenang.',
                        'catatan' => $data['catatan'] ?? null,
                    ]
                );
            }
        });

        return redirect()
            ->route('kader.sesi.pengukuran.create', $sesi)
            ->with(
                'success',
                'Data pengukuran peserta yang hadir berhasil disimpan. Status penilaian masih menunggu tenaga kesehatan.'
            );
    }
}
