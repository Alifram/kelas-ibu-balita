<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LaporanKelas;
use App\Models\NilaiTes;
use App\Models\Posyandu;
use App\Models\SesiKelas;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanProgramController extends Controller
{
    public const JENIS = [
        'pelaksanaan' => 'Rekap pelaksanaan sesi',
        'kehadiran' => 'Rekap kehadiran',
        'tumbuh_kembang' => 'Pemantauan tumbuh kembang',
    ];

    /**
     * Mengubah filter bulan menjadi rentang tanggal.
     */
    private function periode(?string $bulan): ?array
    {
        if (! $bulan) {
            return null;
        }

        $awal = Carbon::createFromFormat('!Y-m', $bulan);

        return [
            $awal->copy()->startOfMonth(),
            $awal->copy()->endOfMonth(),
        ];
    }

    /**
     * Mengambil rekap berdasarkan Posyandu.
     */
    private function rekap(string $jenis, ?array $periode)
    {
        return Posyandu::query()
            ->orderBy('nama')
            ->get()
            ->map(function ($posyandu) use ($jenis, $periode) {
                $sesi = SesiKelas::query()
                    ->with([
                        'kehadiran',
                        'nilaiTes',
                        'pengukuran',
                        'laporan',
                    ])
                    ->whereHas('kelas', function ($query) use ($posyandu) {
                        $query->where('posyandu_id', $posyandu->id);
                    })
                    ->when($periode, function ($query) use ($periode) {
                        $query->whereBetween('tanggal', $periode);
                    })
                    ->get();

                $selesai = $sesi->where('status', 'selesai');

                $kehadiran = $selesai->flatMap->kehadiran;
                $pengukuran = $selesai->flatMap->pengukuran;
                $nilai = $selesai->flatMap->nilaiTes;

                $dataDasar = [
                    'Posyandu' => $posyandu->nama,
                    'Desa' => $posyandu->desa,
                ];

                $dataRekap = match ($jenis) {
                    'kehadiran' => [
                        'Sesi selesai' => $selesai->count(),
                        'Hadir' => $kehadiran->where('status', 'hadir')->count(),
                        'Sakit/Izin' => $kehadiran
                            ->whereIn('status', ['sakit', 'izin'])
                            ->count(),
                        'Tidak hadir' => $kehadiran
                            ->where('status', 'tidak_hadir')
                            ->count(),
                        'Persentase hadir' => $kehadiran->count()
                            ? round(
                                $kehadiran->where('status', 'hadir')->count()
                                / $kehadiran->count() * 100
                            ) . '%'
                            : '-',
                    ],

                    'tumbuh_kembang' => [
                        'Pengukuran' => $pengukuran->count(),
                        'Balita diukur' => $pengukuran
                            ->pluck('balita_id')
                            ->unique()
                            ->count(),
                        'Berisiko' => $pengukuran
                            ->where('status_risiko', 'berisiko')
                            ->pluck('balita_id')
                            ->unique()
                            ->count(),
                        'Rata-rata BB (kg)' => $pengukuran->count()
                            ? number_format(
                                $pengukuran->avg('berat_badan'),
                                1,
                                ',',
                                '.'
                            )
                            : '-',
                        'Rata-rata TB (cm)' => $pengukuran->count()
                            ? number_format(
                                $pengukuran->avg('tinggi_badan'),
                                1,
                                ',',
                                '.'
                            )
                            : '-',
                    ],

                    default => [
                        'Sesi direncanakan' => $sesi
                            ->where('status', '!=', 'dibatalkan')
                            ->count(),
                        'Sesi selesai' => $selesai->count(),
                        'Laporan terkirim' => $selesai
                            ->filter(fn ($item) => $item->laporan?->status === 'terkirim')
                            ->count(),
                        'Rata pre-test' => $nilai->avg('pretest') !== null
                            ? round($nilai->avg('pretest'), 1)
                            : '-',
                        'Rata post-test' => $nilai->avg('posttest') !== null
                            ? round($nilai->avg('posttest'), 1)
                            : '-',
                    ],
                };

                return $dataDasar + $dataRekap;
            });
    }

    /**
     * Menampilkan dashboard laporan program.
     */
    public function index(Request $request): View|StreamedResponse
    {
        $filter = $request->validate([
            'jenis' => [
                'nullable',
                'string',
                Rule::in(array_keys(self::JENIS)),
            ],
            'bulan' => [
                'nullable',
                'date_format:Y-m',
            ],
            'format' => [
                'nullable',
                Rule::in(['csv']),
            ],
        ]);

        $jenis = $filter['jenis'] ?? 'pelaksanaan';
        $bulan = $filter['bulan'] ?? null;
        $periode = $this->periode($bulan);

        $rekap = $this->rekap($jenis, $periode);

        if (($filter['format'] ?? null) === 'csv') {
            $nama = 'laporan-' . $jenis . '-'
                . ($bulan ?: 'semua') . '.csv';

            return response()->streamDownload(
                function () use ($rekap) {
                    $out = fopen('php://output', 'w');

                    fwrite($out, "\xEF\xBB\xBF");

                    fputcsv(
                        $out,
                        array_keys($rekap->first() ?? ['Data' => '']),
                        ';'
                    );

                    foreach ($rekap as $baris) {
                        fputcsv($out, $baris, ';');
                    }

                    fclose($out);
                },
                $nama,
                ['Content-Type' => 'text/csv; charset=UTF-8']
            );
        }

        $sesi = SesiKelas::query()
        ->with('kehadiran')
        ->when($periode, function ($query) use ($periode) {
            $query->whereBetween('tanggal', $periode);
        })
        ->get();

        $sesiSelesai = $sesi->where('status', 'selesai');

        $kehadiran = $sesiSelesai->flatMap->kehadiran;

        $nilai = NilaiTes::query()
            ->whereIn('sesi_kelas_id', $sesi->pluck('id'))
            ->get()
            ->filter(fn ($item) => $item->peningkatan() !== null);

        $laporan = LaporanKelas::query()
            ->with(['sesi.kelas.posyandu', 'kader'])
            ->where('status', 'terkirim')
            ->whereHas('sesi', function ($query) use ($periode) {
                $query->when($periode, function ($subQuery) use ($periode) {
                    $subQuery->whereBetween('tanggal', $periode);
                });
            })
            ->latest('dikirim_at')
            ->paginate(10)
            ->withQueryString();

        $statistik = [
            'terlaksana' => $sesiSelesai->count(),
            'direncanakan' => $sesi
                ->where('status', '!=', 'dibatalkan')
                ->count(),
            'kehadiran' => $kehadiran->count()
                ? round(
                    $kehadiran->where('status', 'hadir')->count()
                    / $kehadiran->count() * 100
                )
                : 0,
            'peningkatan' => round(
                $nilai->avg(fn ($item) => $item->peningkatan()) ?? 0,
                1
            ),
        ];

        return view('admin.laporan.index', [
            'jenis' => $jenis,
            'jenisPilihan' => self::JENIS,
            'bulan' => $bulan,
            'rekap' => $rekap,
            'laporan' => $laporan,
            'statistik' => $statistik,
        ]);
    }

    /**
     * Menampilkan detail laporan yang sudah dikirim.
     */
    public function show(LaporanKelas $laporan): View
    {
        abort_unless(
            $laporan->status === 'terkirim',
            404,
            'Laporan tidak ditemukan.'
        );

        $laporan->load([
            'sesi.kelas.posyandu',
            'kader',
        ]);

        return view('admin.laporan.show', compact('laporan'));
    }
}
