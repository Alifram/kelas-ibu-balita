<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'status',
        'phone',
        'address',
        'posyandu_id',
        'ibu_wali_id',
        'must_change_password',
        'hak_akses',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    public function kelasDiampu(): HasMany
    {
        return $this->hasMany(Kelas::class, 'kader_id');
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
            'hak_akses' => 'array',
        ];
    }

    public function posyandu(): BelongsTo
    {
        return $this->belongsTo(Posyandu::class);
    }

    public function ibuWali(): BelongsTo
    {
        return $this->belongsTo(IbuWali::class);
    }
}
