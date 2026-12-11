<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kelas extends Model
{
    protected $table = 'kelas';

    protected $fillable = [
        'nama',
        'kelompok_usia',
        'posyandu_id',
        'kader_id',
        'lokasi',
        'kapasitas',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'kapasitas' => 'integer',
        ];
    }

    public function posyandu(): BelongsTo
    {
        return $this->belongsTo(Posyandu::class);
    }

    public function kader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'kader_id');
    }

    public function balita(): HasMany
    {
        return $this->hasMany(Balita::class);
    }

    public function sesiKelas(): HasMany
    {
        return $this->hasMany(SesiKelas::class);
    }

    public function materi(): BelongsToMany
    {
        return $this->belongsToMany(
            Materi::class,
            'kelas_materi',
            'kelas_id',
            'materi_id'
        );
    }
}
