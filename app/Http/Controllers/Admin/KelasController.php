<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\Pengumuman;
use App\Models\Posyandu;
use App\Models\SesiKelas;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class KelasController extends Controller
{
    public function index(Request $request): View
    {
        $query = Kelas::with([
            'posyandu',
            'kader',
            'sesiBerikutnya',
        ])->withCount('peserta');

        $query->when($request->filled('q'), function ($query) use ($request) {
            $cari = $request->string('q')->toString();

            $query->where(function ($subquery) use ($cari) {
                $subquery->where('nama', 'like', "%{$cari}%")
                    ->orWhereHas('posyandu', function ($posyandu) use ($cari) {
                        $posyandu->where('nama', 'like', "%{$cari}%");
                    });
            });
        });

        $query->when($request->filled('posyandu_id'), function ($query) use ($request) {
            $query->where('posyandu_id', $request->input('posyandu_id'));
        });

        $kelas = $query
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString();

        $sesiQuery = SesiKelas::query();

        $sesiBerikutnya = (clone $sesiQuery)
            ->where('status', 'terjadwal')
            ->whereDate('tanggal', '>=', today())
            ->orderBy('tanggal')
            ->orderBy('jam_mulai')
            ->first();

        $kelasAktif = Kelas::where('status', 'aktif');

        $statistik = [
            'aktif' => (clone $kelasAktif)->count(),

            'selesai' => (clone $sesiQuery)
                ->where('status', 'selesai')
                ->count(),

            'terjadwal' => (clone $sesiQuery)
                ->where('status', 'terjadwal')
                ->count(),

            'total_sesi' => (clone $sesiQuery)->count(),

            'kapasitas' => (clone $kelasAktif)->sum('kapasitas'),

            'berikutnya' => $sesiBerikutnya,
        ];

        $posyandu = Posyandu::orderBy('nama')->get();

        return view('admin.kelas.index', compact(
            'kelas',
            'statistik',
            'posyandu'
        ));
    }

    public function create(): View
    {
        return view('admin.kelas.form', [
            'kelas' => new Kelas([
                'kapasitas' => 20,
                'status' => 'aktif',
            ]),
            ...$this->dataForm(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasiKelas($request);

        $dataSesi = $request->validate([
            'topik' => ['required', 'string', 'max:150'],
            'tanggal' => ['required', 'date', 'after_or_equal:today'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => [
                'required',
                'date_format:H:i',
                'after:jam_mulai',
            ],
        ], [
            'topik.required' => 'Topik sesi pertama wajib diisi.',
            'tanggal.required' => 'Tanggal sesi pertama wajib diisi.',
            'tanggal.after_or_equal' => 'Tanggal sesi tidak boleh sebelum hari ini.',
            'jam_selesai.after' => 'Jam selesai harus setelah jam mulai.',
        ]);

        $this->pastikanKaderSesuai($data);

        DB::transaction(function () use ($data, $dataSesi) {
            $kelas = Kelas::create($data);

            $sesi = $kelas->sesiKelas()->create([
                'pertemuan_ke' => 1,
                'topik' => $dataSesi['topik'],
                'tanggal' => $dataSesi['tanggal'],
                'jam_mulai' => $dataSesi['jam_mulai'],
                'jam_selesai' => $dataSesi['jam_selesai'],
                'status' => 'terjadwal',
            ]);

            $this->umumkanJadwal(
                $kelas,
                $sesi,
                'Jadwal kelas baru'
            );
        });

        return redirect()
            ->route('admin.kelas.index')
            ->with('success', 'Kelas dan sesi pertama berhasil dibuat. Pengumuman jadwal juga berhasil diterbitkan.');
    }

    public function show(Kelas $kelas): RedirectResponse
    {
        return redirect()->route('admin.kelas.edit', $kelas);
    }

    public function edit(Kelas $kelas): View
    {
        $kelas->load([
            'posyandu',
            'kader',
            'sesiKelas',
        ]);

        return view('admin.kelas.form', [
            'kelas' => $kelas,
            ...$this->dataForm(),
        ]);
    }

    public function update(Request $request, Kelas $kelas): RedirectResponse
    {
        $data = $this->validasiKelas($request);

        $this->pastikanKaderSesuai($data);

        $kelas->update($data);

        return redirect()
            ->route('admin.kelas.index')
            ->with('success', "Data kelas {$kelas->nama} berhasil diperbarui.");
    }

    public function destroy(Kelas $kelas): RedirectResponse
    {
        if (!$kelas->bolehDihapus()) {
            return redirect()
                ->route('admin.kelas.index')
                ->with(
                    'error',
                    'Kelas tidak dapat dihapus karena sudah memiliki sesi, peserta, atau pengumuman terkait. Ubah status kelas menjadi nonaktif jika tidak digunakan lagi.'
                );
        }

        try {
            $kelas->delete();
        } catch (QueryException) {
            return redirect()
                ->route('admin.kelas.index')
                ->with(
                    'error',
                    'Kelas tidak dapat dihapus karena masih terhubung dengan data lain.'
                );
        }

        return redirect()
            ->route('admin.kelas.index')
            ->with('success', 'Data kelas berhasil dihapus.');
    }

    private function validasiKelas(Request $request): array
    {
        return $request->validate([
            'nama' => ['required', 'string', 'max:100'],

            'kelompok_usia' => [
                'required',
                Rule::in(array_keys(Kelas::KELOMPOK_USIA)),
            ],

            'posyandu_id' => [
                'required',
                'integer',
                'exists:posyandu,id',
            ],

            'kader_id' => [
                'required',
                'integer',
                'exists:users,id',
            ],

            'lokasi' => ['required', 'string', 'max:150'],

            'kapasitas' => [
                'required',
                'integer',
                'min:1',
                'max:50',
            ],

            'status' => [
                'required',
                Rule::in(['aktif', 'nonaktif']),
            ],
        ], [
            'nama.required' => 'Nama kelas wajib diisi.',
            'kelompok_usia.required' => 'Kelompok usia wajib dipilih.',
            'kelompok_usia.in' => 'Kelompok usia yang dipilih tidak tersedia.',
            'posyandu_id.required' => 'Posyandu wajib dipilih.',
            'posyandu_id.exists' => 'Posyandu yang dipilih tidak ditemukan.',
            'kader_id.required' => 'Kader penanggung jawab wajib dipilih.',
            'kader_id.exists' => 'Akun Kader tidak ditemukan.',
            'lokasi.required' => 'Lokasi kelas wajib diisi.',
            'kapasitas.required' => 'Kapasitas kelas wajib diisi.',
            'kapasitas.min' => 'Kapasitas minimal satu balita.',
            'kapasitas.max' => 'Kapasitas maksimal 50 balita.',
            'status.required' => 'Status kelas wajib dipilih.',
        ]);
    }

    private function pastikanKaderSesuai(array $data): void
    {
        $sesuai = User::query()
            ->whereKey($data['kader_id'])
            ->where('role', 'kader')
            ->where('status', 'aktif')
            ->where('posyandu_id', $data['posyandu_id'])
            ->exists();

        if (!$sesuai) {
            throw ValidationException::withMessages([
                'kader_id' => 'Kader harus berstatus aktif dan berasal dari Posyandu yang sama dengan kelas.',
            ]);
        }
    }

    private function dataForm(): array
    {
        $posyandu = Posyandu::orderBy('nama')->get();

        $kader = User::with('posyandu')
            ->where('role', 'kader')
            ->where('status', 'aktif')
            ->whereNotNull('posyandu_id')
            ->orderBy('name')
            ->get()
            ->groupBy(fn ($item) => $item->posyandu?->nama ?? 'Posyandu tidak diketahui');

        return compact('posyandu', 'kader');
    }

    private function umumkanJadwal(
        Kelas $kelas,
        SesiKelas $sesi,
        string $judul
    ): void {
        $tanggal = $sesi->tanggal->translatedFormat('l, d F Y');

        $isi = "Jadwal kelas {$kelas->nama} telah diterbitkan.\n\n"
            . "Topik: {$sesi->topik}\n"
            . "Tanggal: {$tanggal}\n"
            . "Waktu: {$sesi->jam()} WIB\n"
            . "Lokasi: {$kelas->lokasi}\n\n"
            . "Silakan mengikuti kegiatan sesuai jadwal yang telah ditentukan.";

        Pengumuman::kirim(
            $judul,
            $isi,
            $kelas->id
        );
    }
}
