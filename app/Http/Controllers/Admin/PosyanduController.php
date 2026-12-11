<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\IbuWali;
use App\Models\Kehadiran;
use App\Models\NilaiTes;
use App\Models\Posyandu;
use App\Models\SesiKelas;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PosyanduController extends Controller
{
    public function index(Request $request)
    {
        $query = Posyandu::query()
            ->withCount([
                'kader',
                'kelas as kelas_aktif_count' => function ($query) {
                    $query->where('status', 'aktif');
                },
                'balita as balita_aktif_count' => function ($query) {
                    $query->where('balita.aktif', true);
                },
            ]);

        $query->when($request->filled('q'), function ($query) use ($request) {
            $kataKunci = $request->q;

            $query->where(function ($subQuery) use ($kataKunci) {
                $subQuery->where('nama', 'like', "%{$kataKunci}%")
                    ->orWhere('desa', 'like', "%{$kataKunci}%");
            });
        });

        $query->when($request->filled('desa'), function ($query) use ($request) {
            $query->where('desa', $request->desa);
        });

        $posyandus = $query
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString();

        $statistik = [
            'total_posyandu' => Posyandu::count(),

            'total_desa' => Posyandu::query()
                ->distinct()
                ->count('desa'),

            'total_kader' => User::where('role', 'kader')
                ->where('status', 'aktif')
                ->count(),

            'sesi_selesai' => SesiKelas::where('status', 'selesai')
                ->count(),

            'perlu_perhatian' => Posyandu::whereDoesntHave(
                'kelas',
                fn ($query) => $query->where('status', 'aktif')
            )->count(),
        ];

        return view('admin.posyandu.index', compact(
            'posyandus',
            'statistik'
        ));
    }

    public function create()
    {
        return view('admin.posyandu.form', [
            'posyandu' => new Posyandu(),
            'mode' => 'create',
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);

        Posyandu::create($data);

        return redirect()
            ->route('admin.posyandu.index')
            ->with('success', 'Data Posyandu berhasil ditambahkan.');
    }

    public function show(Posyandu $posyandu)
    {
        $posyandu->load('kader');

        $kelas = $posyandu->kelas()
            ->with('kader')
            ->withCount('balita')
            ->orderBy('kelompok_usia')
            ->get();

        $kelas->each(function ($item) {
            $sesiBerikutnya = $item->sesiKelas()
                ->where('status', 'terjadwal')
                ->whereDate('tanggal', '>=', today())
                ->orderBy('tanggal')
                ->orderBy('jam_mulai')
                ->first();

            $item->setRelation('sesiBerikutnya', $sesiBerikutnya);
        });

        $sesiQuery = SesiKelas::query()
            ->whereHas('kelas', function ($query) use ($posyandu) {
                $query->where('posyandu_id', $posyandu->id);
            });

        $statistik = [
            'total_ibu' => $posyandu->ibuWali()->count(),

            'total_balita' => $posyandu->balita()
                ->where('balita.aktif', true)
                ->count(),

            'sesi_selesai' => (clone $sesiQuery)
                ->where('status', 'selesai')
                ->count(),

            'total_sesi' => (clone $sesiQuery)->count(),

            'persen_kehadiran' => $posyandu->persenKehadiran(),

            'rata_pretest' => NilaiTes::whereHas(
                'sesiKelas.kelas',
                fn ($query) => $query->where('posyandu_id', $posyandu->id)
            )->avg('pretest'),

            'rata_posttest' => NilaiTes::whereHas(
                'sesiKelas.kelas',
                fn ($query) => $query->where('posyandu_id', $posyandu->id)
            )->avg('posttest'),
        ];

        $aktivitasTerakhir = SesiKelas::with('kelas')
            ->whereHas('kelas', function ($query) use ($posyandu) {
                $query->where('posyandu_id', $posyandu->id);
            })
            ->where('status', 'selesai')
            ->orderByDesc('tanggal')
            ->orderByDesc('jam_mulai')
            ->limit(5)
            ->get();

        return view('admin.posyandu.show', compact(
            'posyandu',
            'kelas',
            'statistik',
            'aktivitasTerakhir'
        ));
    }

    public function edit(Posyandu $posyandu)
    {
        return view('admin.posyandu.form', [
            'posyandu' => $posyandu,
            'mode' => 'edit',
        ]);
    }

    public function update(Request $request, Posyandu $posyandu)
    {
        $posyandu->update($this->validasi($request));

        return redirect()
            ->route('admin.posyandu.show', $posyandu)
            ->with('success', 'Data Posyandu berhasil diperbarui.');
    }

    public function destroy(Posyandu $posyandu)
    {
        if (
            $posyandu->kelas()->exists()
            || $posyandu->ibuWali()->exists()
            || $posyandu->kader()->exists()
        ) {
            return redirect()
                ->route('admin.posyandu.index')
                ->with(
                    'error',
                    'Posyandu tidak dapat dihapus karena masih memiliki data kelas, Ibu/Wali, atau akun Kader.'
                );
        }

        $posyandu->delete();

        return redirect()
            ->route('admin.posyandu.index')
            ->with('success', 'Data Posyandu berhasil dihapus.');
    }

    private function validasi(Request $request): array
    {
        return $request->validate([
            'nama' => ['required', 'string', 'max:100'],

            'desa' => [
                'required',
                'string',
                Rule::in(Posyandu::DESA),
            ],

            'alamat' => ['required', 'string', 'max:255'],

            'ketua' => ['nullable', 'string', 'max:100'],

            'no_hp' => [
                'nullable',
                'string',
                'regex:/^[0-9+\-\s]{8,20}$/',
            ],

            'jadwal_pelayanan' => ['nullable', 'string', 'max:150'],
        ], [
            'nama.required' => 'Nama Posyandu wajib diisi.',
            'desa.required' => 'Desa Posyandu wajib dipilih.',
            'desa.in' => 'Desa yang dipilih tidak tersedia.',
            'alamat.required' => 'Alamat Posyandu wajib diisi.',
            'no_hp.regex' => 'Nomor HP harus terdiri dari 8-20 karakter angka atau tanda +, -, dan spasi.',
        ]);
    }
}