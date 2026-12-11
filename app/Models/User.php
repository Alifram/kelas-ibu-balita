<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLE_LABEL = [
        'admin' => 'Admin Puskesmas',
        'kader' => 'Kader Posyandu',
        'ibu' => 'Ibu / Wali',
    ];

    public const STATUS_LABEL = [
        'aktif' => 'Aktif',
        'menunggu' => 'Menunggu Aktivasi',
        'nonaktif' => 'Tidak Aktif',
    ];

    public const HAK_AKSES = [
        'data_peserta' => 'Data Ibu/Wali & Balita',
        'kehadiran' => 'Kehadiran Peserta',
        'nilai' => 'Input Pre-test & Post-test',
        'tumbuh_kembang' => 'Input Tumbuh Kembang',
        'laporan' => 'Laporan Kelas',
    ];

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

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
            'hak_akses' => 'array',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isKader(): bool
    {
        return $this->role === 'kader';
    }

    public function isIbu(): bool
    {
        return $this->role === 'ibu';
    }

    public function roleLabel(): string
    {
        return self::ROLE_LABEL[$this->role] ?? $this->role;
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABEL[$this->status] ?? $this->status;
    }

    public function inisial(): string
    {
        return Str::of($this->name)
            ->explode(' ')
            ->take(2)
            ->map(fn ($kata) => Str::upper(Str::substr($kata, 0, 1)))
            ->implode('');
    }

    public function punyaAkses(?string $modul): bool
    {
        if ($modul === null || !$this->isKader()) {
            return true;
        }

        return $this->hak_akses === null
            || in_array($modul, $this->hak_akses, true);
    }

    public function posyandu(): BelongsTo
    {
        return $this->belongsTo(Posyandu::class);
    }

    public function ibuWali(): BelongsTo
    {
        return $this->belongsTo(IbuWali::class);
    }

    public function kelasDiampu(): HasMany
    {
        return $this->hasMany(Kelas::class, 'kader_id');
    }

    public function kelasIds()
    {
        if (!$this->isIbu() || !$this->ibuWali) {
            return collect();
        }

        return $this->ibuWali
            ->balita()
            ->where('aktif', true)
            ->whereNotNull('kelas_id')
            ->pluck('kelas_id')
            ->unique()
            ->values();
    }
}