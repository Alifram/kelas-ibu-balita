<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\Materi;
use App\Models\Pengumuman;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DistribusiController extends Controller
{
    public function index(Request $request): View
    {
        $semuaMateri = Materi::withCount('kelas')
            ->orderBy('judul')
            ->get();

        $dipilih = $semuaMateri->firstWhere(
            'id',
            (int) $request->input('materi_id')
        ) ?? $semuaMateri->first();

        $materi = $dipilih?->load('kelas.posyandu');

        $kelas = Kelas::with('posyandu')
            ->where('status', 'aktif')
            ->orderBy('posyandu_id')
            ->orderBy('nama')
            ->get();

        $statistik = [
            'materi' => $semuaMateri->count(),

            'kelas_aktif' => Kelas::where('status', 'aktif')
                ->count(),

            'kelas_menerima' => Kelas::where('status', 'aktif')
                ->has('materi')
                ->count(),

            'distribusi' => $semuaMateri->sum('kelas_count'),
        ];

        return view('admin.distribusi.index', compact(
            'semuaMateri',
            'materi',
            'kelas',
            'statistik'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'materi_id' => [
                'required',
                'integer',
                'exists:materi,id',
            ],

            'kelas_ids' => [
                'required',
                'array',
                'min:1',
            ],

            'kelas_ids.*' => [
                'required',
                'integer',
                'distinct',
                'exists:kelas,id',
            ],
        ], [
            'materi_id.required' => 'Materi wajib dipilih.',
            'materi_id.exists' => 'Materi yang dipilih tidak ditemukan.',

            'kelas_ids.required' => 'Pilih minimal satu kelas tujuan.',
            'kelas_ids.min' => 'Pilih minimal satu kelas tujuan.',
            'kelas_ids.*.distinct' => 'Terdapat pilihan kelas yang duplikat.',
            'kelas_ids.*.exists' => 'Salah satu kelas yang dipilih tidak ditemukan.',
        ]);

        $materi = Materi::findOrFail($data['materi_id']);

        $kelasIds = collect($data['kelas_ids'])
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        $kelasTujuan = Kelas::whereIn('id', $kelasIds)
            ->where('status', 'aktif')
            ->get();

        if ($kelasTujuan->count() !== $kelasIds->count()) {
            throw ValidationException::withMessages([
                'kelas_ids' => 'Semua kelas tujuan harus berstatus aktif.',
            ]);
        }

        $sudahAda = $materi->kelas()->pluck('kelas.id');

        $baru = $kelasIds->diff($sudahAda)->values();

        if ($baru->isEmpty()) {
            return redirect()
                ->route('admin.distribusi.index', [
                    'materi_id' => $materi->id,
                ])
                ->with(
                    'error',
                    'Materi sudah pernah didistribusikan ke semua kelas yang dipilih.'
                );
        }

        DB::transaction(function () use ($materi, $baru) {
            $materi->kelas()->attach($baru->all());

            $kelasBaru = Kelas::whereIn('id', $baru)->get();

            foreach ($kelasBaru as $kelas) {
                Pengumuman::kirim(
                    'Materi baru: '.$materi->judul,
                    "Materi \"{$materi->judul}\" ({$materi->kategori}) "
                        ."kini tersedia untuk kelas {$kelas->nama}. "
                        ."Buka menu Materi untuk membacanya.",
                    $kelas->id
                );
            }
        });

        $dilewati = $kelasIds->count() - $baru->count();

        $pesan = "Materi berhasil didistribusikan ke {$baru->count()} kelas. "
            .'Pengumuman otomatis berhasil diterbitkan.';

        if ($dilewati > 0) {
            $pesan .= " {$dilewati} kelas dilewati karena sudah menerima materi ini.";
        }

        return redirect()
            ->route('admin.distribusi.index', [
                'materi_id' => $materi->id,
            ])
            ->with('success', $pesan);
    }

    public function destroy(
        Materi $materi,
        Kelas $kelas
    ): RedirectResponse {
        $terhapus = $materi->kelas()
            ->where('kelas.id', $kelas->id)
            ->exists();

        if (!$terhapus) {
            return redirect()
                ->route('admin.distribusi.index', [
                    'materi_id' => $materi->id,
                ])
                ->with(
                    'error',
                    'Materi tersebut tidak sedang didistribusikan ke kelas yang dipilih.'
                );
        }

        $materi->kelas()->detach($kelas->id);

        return redirect()
            ->route('admin.distribusi.index', [
                'materi_id' => $materi->id,
            ])
            ->with(
                'success',
                "Materi berhasil ditarik dari kelas {$kelas->nama}."
            );
    }
}
