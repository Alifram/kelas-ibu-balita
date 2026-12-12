<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pengumuman extends Model
{
    protected $table = 'pengumuman';

    protected $fillable = [
        'judul',
        'isi',
        'kelas_id',
    ];

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    public static function kirim(
        string $judul,
        string $isi,
        ?int $kelasId = null
    ): self {
        return static::create([
            'judul' => $judul,
            'isi' => $isi,
            'kelas_id' => $kelasId,
        ]);
    }
}
