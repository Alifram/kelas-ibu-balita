<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('posyandu', function (Blueprint $table) {
            $table->id();

            $table->string('nama', 100);
            $table->string('desa', 100);
            $table->text('alamat')->nullable();

            $table->string('ketua', 100)->nullable();
            $table->string('no_hp', 20)->nullable();

            $table->string('jadwal_pelayanan', 150)->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('posyandu');
    }
};
