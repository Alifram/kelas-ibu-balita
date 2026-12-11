<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('balita', function (Blueprint $table) {
            $table->id();

            $table->foreignId('ibu_wali_id')
                ->constrained('ibu_wali')
                ->restrictOnDelete();

            $table->string('nama', 100);
            $table->char('nik', 16)->nullable()->unique();
            $table->enum('jenis_kelamin', ['L', 'P']);
            $table->date('tanggal_lahir');

            $table->decimal('berat_lahir', 4, 2)->nullable();
            $table->decimal('panjang_lahir', 4, 2)->nullable();

            $table->foreignId('kelas_id')
                ->nullable()
                ->constrained('kelas')
                ->nullOnDelete();

            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->index(['ibu_wali_id', 'aktif']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('balita');
    }
};
