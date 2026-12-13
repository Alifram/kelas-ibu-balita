<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement("
            ALTER TABLE pengukuran
            MODIFY status_risiko ENUM(
                'belum_dinilai',
                'normal',
                'berisiko'
            ) NOT NULL DEFAULT 'belum_dinilai'
        ");
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        $masihAdaBelumDinilai = DB::table('pengukuran')
            ->where('status_risiko', 'belum_dinilai')
            ->exists();

        if ($masihAdaBelumDinilai) {
            throw new RuntimeException(
                'Rollback dibatalkan: masih terdapat pengukuran dengan status belum_dinilai.'
            );
        }

        DB::statement("
            ALTER TABLE pengukuran
            MODIFY status_risiko ENUM(
                'normal',
                'berisiko'
            ) NOT NULL DEFAULT 'normal'
        ");
    }
};
