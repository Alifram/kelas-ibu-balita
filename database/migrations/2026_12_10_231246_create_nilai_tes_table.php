<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nilai_tes', function (Blueprint $table) {
            $table->id();

            $table->foreignId('sesi_kelas_id')
                ->constrained('sesi_kelas')
                ->cascadeOnDelete();

            $table->foreignId('ibu_wali_id')
                ->constrained('ibu_wali')
                ->cascadeOnDelete();

            $table->decimal('pretest', 5, 2)->nullable();
            $table->decimal('posttest', 5, 2)->nullable();

            $table->timestamps();

            $table->unique(['sesi_kelas_id', 'ibu_wali_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nilai_tes');
    }
};
