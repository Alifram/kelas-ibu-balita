<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use App\Models\NilaiTes;

class IbuWali extends Model
{
    protected $table = 'ibu_wali';

    protected $fillable = [
        'nik',
        'nama',
        'email',
        'tempat_lahir',
        'tanggal_lahir',
        'hubungan',
        'no_hp',
        'alamat',
        'posyandu_id',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
            'aktif' => 'boolean',
        ];
    }

    public function posyandu(): BelongsTo
    {
        return $this->belongsTo(Posyandu::class);
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class, 'ibu_wali_id');
    }

    public function balita(): HasMany
    {
        return $this->hasMany(Balita::class);
    }

    public function nikSamar(): string
    {
        $nik = (string) $this->nik;

        if (strlen($nik) !== 16) {
            return 'NIK tidak valid';
        }

        return substr($nik, 0, 4)
            .' •••• •••• '
            .substr($nik, -4);
    }
    public function nilaiTes(): HasMany
    {
        return $this->hasMany(NilaiTes::class);
    }
}
