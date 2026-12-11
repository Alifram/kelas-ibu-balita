<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Kehadiran extends Model
{
    protected $table = 'kehadiran';

    protected $fillable = [
        'sesi_kelas_id',
        'balita_id',
        'status',
        'catatan',
    ];

    public function sesiKelas(): BelongsTo
    {
        return $this->belongsTo(SesiKelas::class);
    }

    public function balita(): BelongsTo
    {
        return $this->belongsTo(Balita::class);
    }
}
