<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sesi_kelas', function (Blueprint $table) {
            $table->id();

            $table->foreignId('kelas_id')
                ->constrained('kelas')
                ->cascadeOnDelete();

            $table->unsignedInteger('pertemuan_ke');
            $table->string('topik', 150)->nullable();
            $table->date('tanggal');
            $table->time('jam_mulai')->nullable();
            $table->time('jam_selesai')->nullable();

            $table->enum('status', [
                'terjadwal',
                'berlangsung',
                'selesai',
                'dibatalkan',
            ])->default('terjadwal');

            $table->timestamp('mulai_at')->nullable();
            $table->timestamp('selesai_at')->nullable();

            $table->timestamps();

            $table->index(['kelas_id', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sesi_kelas');
    }
};
