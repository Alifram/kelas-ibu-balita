<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengukuran', function (Blueprint $table) {
            $table->id();

            $table->foreignId('balita_id')
                ->constrained('balita')
                ->cascadeOnDelete();

            $table->foreignId('sesi_kelas_id')
                ->nullable()
                ->constrained('sesi_kelas')
                ->nullOnDelete();

            $table->date('tanggal');
            $table->unsignedInteger('umur_bulan');

            $table->decimal('berat_badan', 5, 2);
            $table->decimal('tinggi_badan', 5, 2);
            $table->decimal('lingkar_kepala', 5, 2)->nullable();

            $table->enum('status_risiko', [
                'normal',
                'berisiko',
            ])->default('normal');

            $table->text('keterangan')->nullable();
            $table->text('catatan')->nullable();

            $table->timestamps();

            $table->unique(['balita_id', 'sesi_kelas_id']);
            $table->index(['balita_id', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengukuran');
    }
};
