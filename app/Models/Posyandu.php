<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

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

    public function ibuWali(): HasMany
    {
        return $this->hasMany(IbuWali::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function kelas(): HasMany
    {
        return $this->hasMany(Kelas::class);
    }
}
