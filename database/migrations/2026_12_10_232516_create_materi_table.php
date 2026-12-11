<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('materi', function (Blueprint $table) {
            $table->id();
            $table->string('judul');
            $table->string('kategori');
            $table->string('kelompok_usia')->nullable();
            $table->enum('tipe', [
                'artikel',
                'pdf',
                'video',
                'gambar',
                'dokumen',
            ])->default('artikel');
            $table->text('deskripsi')->nullable();
            $table->longText('konten')->nullable();
            $table->string('file_path')->nullable();
            $table->string('file_nama')->nullable();
            $table->unsignedBigInteger('file_ukuran')->nullable();
            $table->timestamps();

            $table->index(['kategori', 'kelompok_usia']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('materi');
    }
};
