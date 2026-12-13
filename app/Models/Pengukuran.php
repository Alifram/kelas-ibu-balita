<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pengukuran extends Model
{
    public const STATUS_BELUM_DINILAI = 'belum_dinilai';

    public const STATUS_NORMAL = 'normal';

    public const STATUS_BERISIKO = 'berisiko';

    protected $table = 'pengukuran';

    protected $fillable = [
        'balita_id',
        'sesi_kelas_id',
        'tanggal',
        'umur_bulan',
        'berat_badan',
        'tinggi_badan',
        'lingkar_kepala',
        'status_risiko',
        'keterangan',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'umur_bulan' => 'integer',
            'berat_badan' => 'decimal:2',
            'tinggi_badan' => 'decimal:2',
            'lingkar_kepala' => 'decimal:2',
        ];
    }

    public function balita(): BelongsTo
    {
        return $this->belongsTo(Balita::class);
    }

    public function sesiKelas(): BelongsTo
    {
        return $this->belongsTo(SesiKelas::class);
    }

    public function statusRisikoLabel(): string
    {
        return match ($this->status_risiko) {
            self::STATUS_NORMAL => 'Normal',
            self::STATUS_BERISIKO => 'Berisiko',
            default => 'Belum Dinilai',
        };
    }
}
