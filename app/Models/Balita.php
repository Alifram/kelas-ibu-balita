<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Balita extends Model
{
    protected $table = 'balita';

    protected $fillable = [
        'ibu_wali_id',
        'nama',
        'nik',
        'jenis_kelamin',
        'tanggal_lahir',
        'berat_lahir',
        'panjang_lahir',
        'kelas_id',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
            'berat_lahir' => 'decimal:2',
            'panjang_lahir' => 'decimal:2',
            'aktif' => 'boolean',
        ];
    }

    public function ibuWali(): BelongsTo
    {
        return $this->belongsTo(IbuWali::class);
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    public function pengukuran(): HasMany
    {
        return $this->hasMany(Pengukuran::class);
    }

    public function pengukuranTerakhir(): HasOne
    {
        return $this->hasOne(Pengukuran::class)->latestOfMany('tanggal');
    }

    public function umurBulan(): int
    {
        return $this->tanggal_lahir
            ? (int) $this->tanggal_lahir->diffInMonths(now())
            : 0;
    }

    public function jenisKelaminLabel(): string
    {
        return match ($this->jenis_kelamin) {
            'L' => 'Laki-laki',
            'P' => 'Perempuan',
            default => 'Tidak diketahui',
        };
    }
}
