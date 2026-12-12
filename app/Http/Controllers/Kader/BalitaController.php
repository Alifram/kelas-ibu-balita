<?php

namespace App\Http\Controllers\Kader;

use App\Http\Controllers\Controller;
use App\Models\Balita;
use App\Models\IbuWali;
use App\Models\Kelas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BalitaController extends Controller
{
    private function posyanduId(Request $request): int
    {
        abort_unless(
            $request->user()->isKader()
            && $request->user()->posyandu_id,
            403,
            'Anda belum ditempatkan di Posyandu.'
        );

        return (int) $request->user()->posyandu_id;
    }

    private function pastikanMilikPosyandu(
        Request $request,
        Balita $balita
    ): void {
        abort_unless(
            (int) $balita->ibuWali->posyandu_id
                === $this->posyanduId($request),
            403,
            'Anda tidak memiliki akses ke data Balita ini.'
        );
    }

    public function index(Request $request)
    {
        $posyanduId = $this->posyanduId($request);

        $balita = Balita::query()
            ->with(['ibuWali', 'kelas'])
            ->whereHas('ibuWali', function ($query) use ($posyanduId) {
                $query->where('posyandu_id', $posyanduId);
            })
            ->when($request->filled('q'), function ($query) use ($request) {
                $cari = $request->string('q')->toString();

                $query->where('nama', 'like', "%{$cari}%");
            })
            ->when($request->filled('kelas_id'), function ($query) use ($request) {
                $query->where('kelas_id', $request->input('kelas_id'));
            })
            ->orderByDesc('aktif')
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString();

        $kelas = Kelas::query()
            ->where('posyandu_id', $posyanduId)
            ->orderBy('nama')
            ->get();

        return view('kader.balita.index', compact('balita', 'kelas'));
    }

    public function create(Request $request)
    {
        $balita = new Balita([
            'ibu_wali_id' => $request->query('ibu_wali_id'),
            'aktif' => true,
        ]);

        return view(
            'kader.balita.form',
            $this->dataForm($request, $balita)
        );
    }

    public function store(Request $request)
    {
        $balita = DB::transaction(function () use ($request) {
            $balita = new Balita();

            $this->simpan($request, $balita);

            return $balita;
        });

        $pesan = $balita->kelas
            ? "Data berhasil disimpan. {$balita->nama} terdaftar di kelas {$balita->kelas->nama}."
            : "Data berhasil disimpan. Belum tersedia kelas aktif yang sesuai untuk {$balita->nama}.";

        return redirect()
            ->route('kader.balita.index')
            ->with('success', $pesan);
    }

    public function show(Request $request, Balita $balita)
    {
        $this->pastikanMilikPosyandu($request, $balita);

        return redirect()->route('kader.balita.edit', $balita);
    }

    public function edit(Request $request, Balita $balita)
    {
        $this->pastikanMilikPosyandu($request, $balita);

        return view(
            'kader.balita.form',
            $this->dataForm($request, $balita)
        );
    }

    public function update(Request $request, Balita $balita)
    {
        $this->pastikanMilikPosyandu($request, $balita);

        DB::transaction(function () use ($request, $balita) {
            $this->simpan($request, $balita);
        });

        return redirect()
            ->route('kader.balita.index')
            ->with('success', 'Data Balita berhasil diperbarui.');
    }

    public function destroy(Request $request, Balita $balita)
    {
        $this->pastikanMilikPosyandu($request, $balita);

        $punyaRiwayat = $balita->kehadiran()->exists()
            || $balita->pengukuran()->exists();

        if ($punyaRiwayat) {
            $balita->update([
                'aktif' => false,
                'kelas_id' => null,
            ]);

            return back()->with(
                'success',
                'Balita memiliki riwayat kegiatan atau pengukuran. Data hanya dinonaktifkan agar riwayat tetap tersimpan.'
            );
        }

        $balita->delete();

        return back()->with(
            'success',
            'Data Balita berhasil dihapus.'
        );
    }

    private function simpan(
        Request $request,
        Balita $balita
    ): Balita {
        $posyanduId = $this->posyanduId($request);

        $data = $request->validate([
            'ibu_wali_id' => [
                'required',
                Rule::exists('ibu_wali', 'id')
                    ->where('posyandu_id', $posyanduId)
                    ->where('aktif', true),
            ],
            'nama' => ['required', 'string', 'max:100'],
            'nik' => [
                'nullable',
                'digits:16',
                Rule::unique('balita', 'nik')->ignore($balita->id),
            ],
            'jenis_kelamin' => [
                'required',
                Rule::in(['L', 'P']),
            ],
            'tanggal_lahir' => [
                'required',
                'date',
                'before_or_equal:today',
            ],
            'berat_lahir' => [
                'nullable',
                'numeric',
                'between:0.5,6',
            ],
            'panjang_lahir' => [
                'nullable',
                'numeric',
                'between:30,60',
            ],
            'kelas_id' => [
                'nullable',
                'integer',
                Rule::exists('kelas', 'id')
                    ->where('posyandu_id', $posyanduId)
                    ->where('status', 'aktif'),
            ],
            'aktif' => ['nullable', 'boolean'],
        ], [
            'ibu_wali_id.required' => 'Silakan pilih Ibu/Wali.',
            'ibu_wali_id.exists' => 'Ibu/Wali tidak ditemukan, tidak aktif, atau bukan dari Posyandu Anda.',
            'nama.required' => 'Nama Balita wajib diisi.',
            'nik.digits' => 'NIK Balita harus terdiri dari 16 angka.',
            'nik.unique' => 'NIK tersebut sudah digunakan oleh Balita lain.',
            'jenis_kelamin.required' => 'Jenis kelamin wajib dipilih.',
            'tanggal_lahir.required' => 'Tanggal lahir wajib diisi.',
            'tanggal_lahir.before_or_equal' => 'Tanggal lahir tidak boleh melebihi hari ini.',
            'berat_lahir.between' => 'Berat lahir harus antara 0,5 sampai 6 kg.',
            'panjang_lahir.between' => 'Panjang lahir harus antara 30 sampai 60 cm.',
            'kelas_id.exists' => 'Kelas tidak tersedia atau bukan milik Posyandu Anda.',
        ]);

        $aktif = $request->boolean('aktif', true);

        $kelompokUsia = Balita::kelompokUsiaDari(
            (int) \Illuminate\Support\Carbon::parse(
                $data['tanggal_lahir']
            )->diffInMonths(now())
        );

        if ($kelompokUsia === null) {
            throw ValidationException::withMessages([
                'tanggal_lahir' => 'Usia Balita harus berada dalam kelompok usia maksimal 60 bulan.',
            ]);
        }

        $balita->fill($data);
        $balita->aktif = $aktif;

        if (!$aktif) {
            $balita->kelas_id = null;
        } elseif (!empty($data['kelas_id'])) {
            $kelas = Kelas::query()
                ->withCount('peserta')
                ->findOrFail($data['kelas_id']);

            if ($kelas->kelompok_usia !== $kelompokUsia) {
                throw ValidationException::withMessages([
                    'kelas_id' => 'Kelompok usia kelas tidak sesuai dengan usia Balita.',
                ]);
            }

            $kelasLama = $balita->exists
                ? $balita->getOriginal('kelas_id')
                : null;

            $sudahDiKelas = (int) $kelasLama === (int) $kelas->id;

            if (
                !$sudahDiKelas
                && $kelas->peserta_count >= $kelas->kapasitas
            ) {
                throw ValidationException::withMessages([
                    'kelas_id' => 'Kelas yang dipilih sudah mencapai kapasitas maksimal.',
                ]);
            }

            $balita->kelas_id = $kelas->id;
        } else {
            $balita->kelas_id = $balita
                ->cariKelasOtomatis($posyanduId)?->id;
        }

        $balita->save();

        return $balita->load('kelas');
    }

    private function dataForm(
        Request $request,
        Balita $balita
    ): array {
        $posyanduId = $this->posyanduId($request);

        return [
            'balita' => $balita,
            'ibu' => IbuWali::query()
                ->where('posyandu_id', $posyanduId)
                ->where('aktif', true)
                ->orderBy('nama')
                ->get(),
            'kelas' => Kelas::query()
                ->where('posyandu_id', $posyanduId)
                ->where('status', 'aktif')
                ->orderBy('nama')
                ->get(),
        ];
    }
}
