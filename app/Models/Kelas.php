<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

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
        return $this->hasMany(SesiKelas::class)
            ->orderBy('tanggal')
            ->orderBy('jam_mulai');
    }

    /**
     * Alias relasi sesi untuk kompatibilitas
     * dengan pola pemanggilan project lama.
     */
    public function sesi(): HasMany
    {
        return $this->sesiKelas();
    }

    public function sesiBerikutnya(): HasOne
    {
        return $this->hasOne(SesiKelas::class)
            ->where('status', 'terjadwal')
            ->orderBy('tanggal')
            ->orderBy('jam_mulai');
    }

    public function pengumuman(): HasMany
    {
        return $this->hasMany(Pengumuman::class);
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

    /**
     * Kelas hanya boleh dihapus jika belum mempunyai
     * sesi, data Balita, dan pengumuman.
     */
    public function bolehDihapus(): bool
    {
        return !$this->sesiKelas()->exists()
            && !$this->balita()->exists()
            && !$this->pengumuman()->exists();
    }
}
