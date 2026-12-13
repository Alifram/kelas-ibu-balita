<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LaporanKelas extends Model
{
    protected $table = 'laporan_kelas';

    protected $fillable = [
        'sesi_kelas_id',
        'kader_id',
        'jumlah_hadir',
        'jumlah_tidak_hadir',
        'rata_pretest',
        'rata_posttest',
        'jumlah_diukur',
        'jumlah_berisiko',
        'catatan',
        'kendala',
        'status',
        'dikirim_at',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_hadir' => 'integer',
            'jumlah_tidak_hadir' => 'integer',
            'rata_pretest' => 'decimal:2',
            'rata_posttest' => 'decimal:2',
            'jumlah_diukur' => 'integer',
            'jumlah_berisiko' => 'integer',
            'dikirim_at' => 'datetime',
        ];
    }

    public function sesiKelas(): BelongsTo
    {
        return $this->belongsTo(SesiKelas::class, 'sesi_kelas_id');
    }

    // Alias agar kompatibel dengan pemanggilan relasi sesi.
    public function sesi(): BelongsTo
    {
        return $this->sesiKelas();
    }

    public function kader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'kader_id');
    }

    /**
     * Menghitung ringkasan data dari satu sesi kelas.
     */
    public static function ringkasanDari(SesiKelas $sesi): array
    {
        $kehadiran = $sesi->kehadiran()->get();
        $nilai = $sesi->nilaiTes()->get();
        $pengukuran = $sesi->pengukuran()->get();

        return [
            'jumlah_hadir' => $kehadiran
                ->where('status', 'hadir')
                ->count(),

            'jumlah_tidak_hadir' => $kehadiran
                ->where('status', '!=', 'hadir')
                ->count(),

            'rata_pretest' => $nilai->avg('pretest') !== null
                ? round((float) $nilai->avg('pretest'), 1)
                : null,

            'rata_posttest' => $nilai->avg('posttest') !== null
                ? round((float) $nilai->avg('posttest'), 1)
                : null,

            'jumlah_diukur' => $pengukuran->count(),

            'jumlah_berisiko' => $pengukuran
                ->where('status_risiko', 'berisiko')
                ->count(),
        ];
    }
}
