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

    public const KELOMPOK_USIA = [
        '0-12' => 'Usia 0–12 bulan',
        '12-24' => 'Usia 12–24 bulan',
        '24-60' => 'Usia 24–60 bulan',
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

    public function peserta(): HasMany
    {
        return $this->hasMany(Balita::class)
            ->where('aktif', true);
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

    public function kelompokUsiaLabel(): string
    {
        return self::KELOMPOK_USIA[$this->kelompok_usia]
            ?? $this->kelompok_usia;
    }
}
