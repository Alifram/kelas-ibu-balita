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

    public function kehadiran(): HasMany
    {
        return $this->hasMany(Kehadiran::class);
    }

    public function pengukuran(): HasMany
    {
        return $this->hasMany(Pengukuran::class);
    }

    public function pengukuranTerakhir(): HasOne
    {
        return $this->hasOne(Pengukuran::class)
            ->latestOfMany('tanggal');
    }

    public function umurBulan(): int
    {
        return $this->tanggal_lahir
            ? (int) $this->tanggal_lahir->diffInMonths(now())
            : 0;
    }

    public function jenisKelaminLabel(): string
    {
        return $this->jenis_kelamin === 'L'
            ? 'Laki-laki'
            : 'Perempuan';
    }

    public static function kelompokUsiaDari(int $umurBulan): ?string
    {
        return match (true) {
            $umurBulan < 12 => '0-12',
            $umurBulan < 24 => '12-24',
            $umurBulan <= 60 => '24-60',
            default => null,
        };
    }

    public function kelompokUsia(): ?string
    {
        return self::kelompokUsiaDari($this->umurBulan());
    }

    public function cariKelasOtomatis(int $posyanduId): ?Kelas
    {
        $kelompokUsia = $this->kelompokUsia();

        if ($kelompokUsia === null) {
            return null;
        }

        return Kelas::query()
            ->where('posyandu_id', $posyanduId)
            ->where('status', 'aktif')
            ->where('kelompok_usia', $kelompokUsia)
            ->withCount('peserta')
            ->get()
            ->first(
                fn (Kelas $kelas) =>
                    $kelas->peserta_count < $kelas->kapasitas
            );
    }
}
