<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kelas', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->string('kelompok_usia', 30);
            $table->foreignId('posyandu_id')
                ->constrained('posyandu')
                ->restrictOnDelete();

            $table->foreignId('kader_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('lokasi', 150)->nullable();
            $table->unsignedInteger('kapasitas')->default(20);
            $table->enum('status', ['aktif', 'nonaktif'])->default('aktif');
            $table->timestamps();

            $table->index(['posyandu_id', 'status']);
            $table->index('kader_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kelas');
    }
};
