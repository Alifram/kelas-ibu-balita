<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kehadiran', function (Blueprint $table) {
            $table->id();

            $table->foreignId('sesi_kelas_id')
                ->constrained('sesi_kelas')
                ->cascadeOnDelete();

            $table->foreignId('balita_id')
                ->constrained('balita')
                ->cascadeOnDelete();

            $table->enum('status', [
                'hadir',
                'sakit',
                'izin',
                'tidak_hadir',
            ])->default('tidak_hadir');

            $table->text('catatan')->nullable();

            $table->timestamps();

            $table->unique(['sesi_kelas_id', 'balita_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kehadiran');
    }
};
