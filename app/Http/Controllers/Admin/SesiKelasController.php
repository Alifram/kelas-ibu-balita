<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\SesiKelas;
use App\Models\Pengumuman;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SesiKelasController extends Controller
{
    public function store(Request $request, Kelas $kelas): RedirectResponse
    {
        $data = $request->validate([
            'topik' => ['required', 'string', 'max:150'],
            'tanggal' => ['required', 'date', 'after_or_equal:today'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => [
                'required',
                'date_format:H:i',
                'after:jam_mulai',
            ],
        ], [
            'topik.required' => 'Topik sesi wajib diisi.',
            'tanggal.after_or_equal' => 'Tanggal sesi tidak boleh sebelum hari ini.',
            'jam_selesai.after' => 'Jam selesai harus setelah jam mulai.',
        ]);

        DB::transaction(function () use ($kelas, $data) {
            $nomorPertemuan = (int) $kelas->sesiKelas()->max('pertemuan_ke') + 1;

            $sesi = $kelas->sesiKelas()->create([
                'pertemuan_ke' => $nomorPertemuan,
                'topik' => $data['topik'],
                'tanggal' => $data['tanggal'],
                'jam_mulai' => $data['jam_mulai'],
                'jam_selesai' => $data['jam_selesai'],
                'status' => 'terjadwal',
            ]);

            $this->umumkanJadwal($kelas, $sesi, 'Jadwal sesi baru');
        });

        return redirect()
            ->route('admin.kelas.edit', $kelas)
            ->with('success', 'Sesi kelas berhasil ditambahkan.');
    }

    public function edit(SesiKelas $sesi): View
    {
        if ($sesi->status !== 'terjadwal') {
            abort(403, 'Hanya sesi terjadwal yang dapat diubah.');
        }

        $sesi->load('kelas.posyandu');

        return view('admin.kelas.sesi-edit', compact('sesi'));
    }

    public function update(Request $request, SesiKelas $sesi): RedirectResponse
    {
        if ($sesi->status !== 'terjadwal') {
            abort(403, 'Hanya sesi terjadwal yang dapat diubah.');
        }

        $data = $request->validate([
            'topik' => ['required', 'string', 'max:150'],
            'tanggal' => ['required', 'date', 'after_or_equal:today'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => [
                'required',
                'date_format:H:i',
                'after:jam_mulai',
            ],
        ], [
            'topik.required' => 'Topik sesi wajib diisi.',
            'tanggal.after_or_equal' => 'Tanggal sesi tidak boleh sebelum hari ini.',
            'jam_selesai.after' => 'Jam selesai harus setelah jam mulai.',
        ]);

        DB::transaction(function () use ($sesi, $data) {
            $sesi->update($data);

            $this->umumkanJadwal(
                $sesi->kelas,
                $sesi,
                'Perubahan jadwal sesi'
            );
        });

        return redirect()
            ->route('admin.kelas.edit', $sesi->kelas)
            ->with('success', 'Jadwal sesi berhasil diperbarui.');
    }
    public function destroy(SesiKelas $sesi): RedirectResponse
    {
        $kelas = $sesi->kelas;

        if ($sesi->status !== 'terjadwal') {
            return redirect()
                ->route('admin.kelas.edit', $kelas)
                ->with('error', 'Hanya sesi terjadwal yang dapat dihapus.');
        }

        $memilikiRiwayat =
            $sesi->kehadiran()->exists()
            || $sesi->nilaiTes()->exists()
            || $sesi->pengukuran()->exists()
            || $sesi->laporanKelas()->exists();

        if ($memilikiRiwayat) {
            return redirect()
                ->route('admin.kelas.edit', $kelas)
                ->with(
                    'error',
                    'Sesi tidak dapat dihapus karena sudah memiliki riwayat kehadiran, nilai tes, pengukuran, atau laporan.'
                );
        }

        $sesi->delete();

        return redirect()
            ->route('admin.kelas.edit', $kelas)
            ->with('success', 'Sesi kelas berhasil dihapus.');
    }

    private function umumkanJadwal(
        Kelas $kelas,
        SesiKelas $sesi,
        string $judul
    ): void {
        $tanggal = $sesi->tanggal->translatedFormat('l, d F Y');

        $isi = sprintf(
            'Jadwal %s untuk kelas %s: %s, pukul %sâ€“%s.',
            strtolower($judul),
            $kelas->nama,
            $tanggal,
            substr((string) $sesi->jam_mulai, 0, 5),
            substr((string) $sesi->jam_selesai, 0, 5)
        );

        Pengumuman::kirim($judul, $isi, $kelas->id);
    }
}
