<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Posyandu extends Model
{
    protected $table = 'posyandu';

    protected $fillable = [
        'nama',
        'desa',
        'alamat',
        'ketua',
        'no_hp',
        'jadwal_pelayanan',
    ];

    public const DESA = [
        'Silado',
        'Karangturi',
        'Karangcegak',
        'Sumbang',
        'Tambaksogra',
        'Kebanggan',
        'Kawungcarang',
        'Karanggintung',
        'Datar',
        'Banteran',
        'Kedungmalang',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function kader(): HasMany
    {
        return $this->hasMany(User::class)
            ->where('role', 'kader');
    }

    public function ibuWali(): HasMany
    {
        return $this->hasMany(IbuWali::class);
    }

    public function kelas(): HasMany
    {
        return $this->hasMany(Kelas::class);
    }

    public function balita(): HasManyThrough
    {
        return $this->hasManyThrough(
            Balita::class,
            IbuWali::class,
            'posyandu_id',
            'ibu_wali_id',
            'id',
            'id'
        );
    }

    public function persenKehadiran(): ?int
    {
        $kehadiran = Kehadiran::query()
            ->whereHas('sesiKelas.kelas', function ($query) {
                $query->where('posyandu_id', $this->id);
            });

        $total = (clone $kehadiran)->count();

        if ($total === 0) {
            return null;
        }

        $hadir = (clone $kehadiran)
            ->where('status', 'hadir')
            ->count();

        return (int) round(($hadir / $total) * 100);
    }
}