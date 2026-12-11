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
        return $this->belongsTo(SesiKelas::class);
    }

    public function kader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'kader_id');
    }
}
