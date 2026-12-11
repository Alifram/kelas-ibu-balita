<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NilaiTes extends Model
{
    protected $table = 'nilai_tes';

    protected $fillable = [
        'sesi_kelas_id',
        'ibu_wali_id',
        'pretest',
        'posttest',
    ];

    protected function casts(): array
    {
        return [
            'pretest' => 'decimal:2',
            'posttest' => 'decimal:2',
        ];
    }

    public function sesiKelas(): BelongsTo
    {
        return $this->belongsTo(SesiKelas::class);
    }

    public function ibuWali(): BelongsTo
    {
        return $this->belongsTo(IbuWali::class);
    }

    public function sesi(): BelongsTo
    {
        return $this->sesiKelas();
    }

    public function peningkatan(): ?float
    {
        if ($this->pretest === null || $this->posttest === null) {
            return null;
        }

        return (float) $this->posttest - (float) $this->pretest;
    }
}
