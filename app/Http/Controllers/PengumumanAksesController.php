<?php

namespace App\Http\Controllers;

use App\Models\Pengumuman;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PengumumanAksesController extends Controller
{
    private function query(Request $request): Builder
    {
        $user = $request->user();

        if ($user->isKader()) {
            $kelasIds = $user->kelasDiampu()->pluck('id');
        } elseif ($user->isIbu()) {
            $kelasIds = $user->kelasIds();
        } else {
            abort(403);
        }

        return Pengumuman::query()
            ->where(function (Builder $query) use ($kelasIds) {
                $query->whereNull('kelas_id')
                    ->orWhereIn('kelas_id', $kelasIds);
            });
    }

    public function index(Request $request): View
    {
        $pengumuman = $this->query($request)
            ->with('kelas')
            ->latest()
            ->paginate(10);

        $role = $request->user()->role;

        return view(
            $role . '.pengumuman.index',
            compact('pengumuman')
        );
    }

    public function show(
        Request $request,
        Pengumuman $pengumuman
    ): View {
        abort_unless(
            $this->query($request)
                ->whereKey($pengumuman->id)
                ->exists(),
            404
        );

        $pengumuman->load('kelas');

        $role = $request->user()->role;

        return view(
            $role . '.pengumuman.show',
            compact('pengumuman')
        );
    }
}