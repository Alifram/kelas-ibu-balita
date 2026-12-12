<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SesiKelas extends Model
{
    protected $table = 'sesi_kelas';

    protected $fillable = [
        'kelas_id',
        'pertemuan_ke',
        'topik',
        'tanggal',
        'jam_mulai',
        'jam_selesai',
        'status',
        'mulai_at',
        'selesai_at',
    ];

    public const STATUS_LABEL = [
        'terjadwal' => 'Terjadwal',
        'berlangsung' => 'Berlangsung',
        'selesai' => 'Selesai',
        'dibatalkan' => 'Dibatalkan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'mulai_at' => 'datetime',
            'selesai_at' => 'datetime',
            'pertemuan_ke' => 'integer',
        ];
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    public function kehadiran(): HasMany
    {
        return $this->hasMany(Kehadiran::class);
    }

    public function nilaiTes(): HasMany
    {
        return $this->hasMany(NilaiTes::class);
    }

    public function pengukuran(): HasMany
    {
        return $this->hasMany(Pengukuran::class);
    }

    public function laporanKelas(): HasOne
    {
        return $this->hasOne(LaporanKelas::class);
    }

    public function laporan(): HasOne
    {
        return $this->laporanKelas();
    }

    public function jam(): string
    {
        $mulai = $this->jam_mulai
            ? substr($this->jam_mulai, 0, 5)
            : '--:--';

        $selesai = $this->jam_selesai
            ? substr($this->jam_selesai, 0, 5)
            : '--:--';

        return $mulai . ' - ' . $selesai;
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABEL[$this->status]
            ?? 'Tidak diketahui';
    }

    public function badgeClass(): string
    {
        return match ($this->status) {
            'berlangsung' => 'badge-solid',
            'selesai' => 'badge-muted',
            'dibatalkan' => 'badge-danger',
            default => '',
        };
    }

    public function label(): string
    {
        $tanggal = $this->tanggal
            ? $this->tanggal->format('d-m-Y')
            : '-';

        return 'Sesi ' . $this->pertemuan_ke
            . ' • ' . $tanggal
            . ' • ' . $this->jam();
    }
}
