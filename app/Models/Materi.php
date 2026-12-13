<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Materi extends Model
{
    protected $table = 'materi';

    public const KATEGORI = [
        'Gizi',
        'Stimulasi',
        'Pola Asuh',
        'Kesehatan',
        'Perawatan',
    ];

    public const TIPE_LABEL = [
        'artikel' => 'Artikel',
        'pdf' => 'PDF',
        'video' => 'Video',
        'gambar' => 'Gambar',
        'dokumen' => 'Dokumen',
    ];

    protected $fillable = [
        'judul',
        'kategori',
        'kelompok_usia',
        'tipe',
        'deskripsi',
        'konten',
        'file_path',
        'file_nama',
        'file_ukuran',
    ];

    protected function casts(): array
    {
        return [
            'file_ukuran' => 'integer',
        ];
    }

    public function kelas(): BelongsToMany
    {
        return $this->belongsToMany(
            Kelas::class,
            'kelas_materi',
            'materi_id',
            'kelas_id'
        );
    }

    /**
     * Mengambil materi yang boleh diakses oleh pengguna.
     */
    public static function untuk(User $user): Builder
    {
        $query = static::query();

        if ($user->isAdmin()) {
            return $query;
        }

        if ($user->isKader()) {
            $kelasIds = $user->kelasDiampu()->pluck('id');
        } elseif ($user->isIbu()) {
            $kelasIds = $user->kelasIds();
        } else {
            return $query->whereRaw('1 = 0');
        }

        if ($kelasIds->isEmpty()) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereHas('kelas', function (Builder $kelasQuery) use ($kelasIds) {
            $kelasQuery->whereIn('kelas.id', $kelasIds);
        });
    }

    public function tipeLabel(): string
    {
        return self::TIPE_LABEL[$this->tipe] ?? ucfirst($this->tipe);
    }

    public function ukuranLabel(): string
    {
        if (!$this->file_ukuran) {
            return '-';
        }

        if ($this->file_ukuran >= 1048576) {
            return number_format($this->file_ukuran / 1048576, 2).' MB';
        }

        return number_format($this->file_ukuran / 1024, 2).' KB';
    }

    public static function tipeDariEkstensi(?string $ekstensi): string
    {
        $ekstensi = strtolower((string) $ekstensi);

        if ($ekstensi === '') {
            return 'artikel';
        }

        return match ($ekstensi) {
            'pdf' => 'pdf',
            'mp4', 'webm' => 'video',
            'jpg', 'jpeg', 'png' => 'gambar',
            default => 'dokumen',
        };
    }
}
