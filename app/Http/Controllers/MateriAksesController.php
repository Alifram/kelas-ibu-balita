<?php

namespace App\Http\Controllers;

use App\Models\Materi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MateriAksesController extends Controller
{
    /**
     * Menentukan ID kelas yang boleh dilihat pengguna.
     */
    private function kelasIds(Request $request)
    {
        $user = $request->user();

        if ($user->isKader()) {
            return $user->kelasDiampu()->pluck('id');
        }

        if ($user->isIbu()) {
            return $user->kelasIds();
        }

        return collect();
    }

    /**
     * Menampilkan daftar materi sesuai hak akses pengguna.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $kelasIds = $this->kelasIds($request);

        $materi = Materi::untuk($user)
            ->with([
                'kelas' => fn ($query) => $query
                    ->whereIn('kelas.id', $kelasIds),
            ])
            ->when(
                in_array($request->kategori, Materi::KATEGORI, true),
                fn (Builder $query) => $query->where(
                    'kategori',
                    $request->kategori
                )
            )
            ->when(
                array_key_exists($request->tipe, Materi::TIPE_LABEL),
                fn (Builder $query) => $query->where(
                    'tipe',
                    $request->tipe
                )
            )
            ->latest()
            ->get();

        return view('materi.index', compact('materi'));
    }

    /**
     * Menampilkan detail materi setelah memeriksa hak akses.
     */
    public function show(Request $request, Materi $materi)
    {
        abort_unless(
            Materi::untuk($request->user())
                ->whereKey($materi->id)
                ->exists(),
            404
        );

        return view('materi.show', compact('materi'));
    }

    /**
     * Menampilkan atau mengunduh berkas materi.
     */
    public function unduh(Request $request, Materi $materi)
    {
        abort_unless(
            $materi->file_path
                && Materi::untuk($request->user())
                    ->whereKey($materi->id)
                    ->exists()
                && Storage::disk('materials')->exists($materi->file_path),
            404
        );

        if ($request->boolean('tampil')) {
            return Storage::disk('materials')->response(
                $materi->file_path,
                $materi->file_nama
            );
        }

        return Storage::disk('materials')->download(
            $materi->file_path,
            $materi->file_nama
        );
    }
}
