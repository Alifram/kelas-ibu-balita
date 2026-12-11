<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laporan_kelas', function (Blueprint $table) {
            $table->id();

            $table->foreignId('sesi_kelas_id')
                ->unique()
                ->constrained('sesi_kelas')
                ->cascadeOnDelete();

            $table->foreignId('kader_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->unsignedInteger('jumlah_hadir')->default(0);
            $table->unsignedInteger('jumlah_tidak_hadir')->default(0);

            $table->decimal('rata_pretest', 5, 2)->nullable();
            $table->decimal('rata_posttest', 5, 2)->nullable();

            $table->unsignedInteger('jumlah_diukur')->default(0);
            $table->unsignedInteger('jumlah_berisiko')->default(0);

            $table->text('catatan')->nullable();
            $table->text('kendala')->nullable();

            $table->enum('status', ['draf', 'terkirim'])
                ->default('draf');

            $table->timestamp('dikirim_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laporan_kelas');
    }
};
