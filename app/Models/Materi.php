<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Materi extends Model
{
    protected $table = 'materi';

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
}
